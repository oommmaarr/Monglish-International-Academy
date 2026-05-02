<?php

namespace App\Services;

use App\Models\WorkflowRequest;
use App\Models\RequestStepInstance;
use App\Models\StepApproval;
use App\Models\AuditEvent;
use Illuminate\Support\Facades\DB;

class PipelineOrchestratorService
{
    public function __construct(protected FirebaseService $firebase) {}

    /**
     * Record an approval/rejection with optimistic locking.
     * Returns ['success' => bool, 'reason' => string]
     */
    public function recordApproval(
        int    $requestId,
        int    $stepInstanceId,
        int    $approverId,
        string $decision,
        string $comment = ''
    ): array {
        $idempotencyKey = "approval:{$requestId}:{$stepInstanceId}:{$approverId}";

        // Prevent duplicate approvals (idempotency)
        if (StepApproval::where('idempotency_key', $idempotencyKey)->exists()) {
            return ['success' => false, 'reason' => 'Duplicate approval — already recorded.'];
        }

        return DB::transaction(function () use ($requestId, $stepInstanceId, $approverId, $decision, $comment, $idempotencyKey) {
            // Lock the step instance row
            $step = RequestStepInstance::lockForUpdate()->find($stepInstanceId);

            if (!$step || $step->request_id !== $requestId) {
                return ['success' => false, 'reason' => 'Step instance not found.'];
            }

            if (!$step->isPending()) {
                return ['success' => false, 'reason' => "Step is already {$step->status}."];
            }

            // Optimistic lock check
            $currentVersion = $step->version;

            // Record the approval audit entry
            StepApproval::create([
                'step_instance_id' => $stepInstanceId,
                'request_id'       => $requestId,
                'approver_id'      => $approverId,
                'decision'         => $decision,
                'comment'          => $comment,
                'idempotency_key'  => $idempotencyKey,
            ]);

            if ($decision === 'rejected') {
                $this->handleRejection($step, $requestId);
            } else {
                $this->handleApproval($step, $requestId);
            }

            // Audit log
            $approver = \App\Models\User::find($approverId);
            AuditEvent::log(
                "step.{$decision}",
                "Step: {$step->name} (Request #{$requestId})",
                ['comment' => $comment, 'step_id' => $stepInstanceId],
                $approverId,
                $approver?->name ?? 'Unknown'
            );

            return ['success' => true, 'reason' => 'OK'];
        });
    }

    protected function handleRejection(RequestStepInstance $step, int $requestId): void
    {
        // Mark this step rejected
        $step->update(['status' => 'rejected', 'version' => $step->version + 1]);

        // Skip all remaining waiting/pending steps
        RequestStepInstance::where('request_id', $requestId)
            ->whereIn('status', ['waiting', 'pending'])
            ->where('id', '!=', $step->id)
            ->update(['status' => 'skipped']);

        // Mark request rejected
        $request = WorkflowRequest::find($requestId);
        $request?->update(['status' => 'rejected']);

        // Push Firebase update
        $this->pushRequestToFirebase($requestId);
    }

    protected function handleApproval(RequestStepInstance $step, int $requestId): void
    {
        if ($step->approval_mode === 'any') {
            // First approval wins — mark step approved, skip parallel siblings
            $this->approveStep($step, $requestId, skipSiblings: true);
        } else {
            // ALL mode — increment counter, check if threshold reached
            $updated = RequestStepInstance::where('id', $step->id)
                ->where('version', $step->version)
                ->update([
                    'approved_count' => DB::raw('approved_count + 1'),
                    'version'        => $step->version + 1,
                ]);

            if ($updated === 0) {
                // Concurrent update — re-read and check
                $step->refresh();
            } else {
                $step->refresh();
            }

            $requiredCount = count($step->snapshot_members);
            if ($step->approved_count >= $requiredCount) {
                $this->approveStep($step, $requestId, skipSiblings: false);
            }
            // else: still waiting for more approvals
        }
    }

    protected function approveStep(RequestStepInstance $step, int $requestId, bool $skipSiblings): void
    {
        $step->update(['status' => 'approved', 'version' => $step->version + 1]);

        if ($skipSiblings && $step->group) {
            // Skip other parallel pending siblings in same group
            RequestStepInstance::where('request_id', $requestId)
                ->where('group', $step->group)
                ->where('id', '!=', $step->id)
                ->where('status', 'pending')
                ->update(['status' => 'skipped']);
        }

        $this->advancePipeline($requestId);
    }

    protected function advancePipeline(int $requestId): void
    {
        $request = WorkflowRequest::with('stepInstances')->find($requestId);
        if (!$request) return;

        $steps = $request->stepInstances;

        // Check if all steps are done
        $allDone = $steps->every(fn($s) => in_array($s->status, ['approved', 'skipped', 'rejected']));
        if ($allDone) {
            $hasRejected = $steps->some(fn($s) => $s->status === 'rejected');
            $request->update(['status' => $hasRejected ? 'rejected' : 'approved']);
            $this->pushRequestToFirebase($requestId);
            return;
        }

        // Find next waiting step(s)
        $nextStep = $steps->first(fn($s) => $s->status === 'waiting');
        if (!$nextStep) {
            $this->pushRequestToFirebase($requestId);
            return;
        }

        // Activate the next step (or group)
        if ($nextStep->group) {
            // Activate ALL steps in this parallel group
            $steps->where('group', $nextStep->group)
                  ->where('status', 'waiting')
                  ->each(fn($s) => $s->update(['status' => 'pending']));
        } else {
            $nextStep->update(['status' => 'pending']);
        }

        // Update request current_step
        $currentStep = $steps->filter(fn($s) => in_array($s->status, ['approved', 'skipped']))->count() + 1;
        $request->update(['current_step' => min($currentStep, $request->total_steps)]);

        $this->pushRequestToFirebase($requestId);
    }

    protected function pushRequestToFirebase(int $requestId): void
    {
        $request = WorkflowRequest::with(['stepInstances', 'employee'])->find($requestId);
        if (!$request) return;

        $this->firebase->pushRequestUpdate($requestId, [
            'id'           => $request->id,
            'title'        => $request->title,
            'status'       => $request->status,
            'current_step' => $request->current_step,
            'total_steps'  => $request->total_steps,
            'updated_at'   => $request->updated_at->toISOString(),
            'steps'        => $request->stepInstances->map(fn($s) => [
                'id'            => $s->id,
                'step_id'       => $s->step_id,
                'name'          => $s->name,
                'role'          => $s->role,
                'status'        => $s->status,
                'approval_mode' => $s->approval_mode,
                'group'         => $s->group,
            ])->values()->toArray(),
        ]);
    }
}
