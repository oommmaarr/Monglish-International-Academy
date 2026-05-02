<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RequestStepInstance;
use App\Models\WorkflowRequest;
use App\Services\PipelineOrchestratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApprovalController extends Controller
{
    public function __construct(protected PipelineOrchestratorService $orchestrator) {}

    /** GET /api/approvals/pending — list pending steps for the authenticated approver */
    public function pending()
    {
        $user = auth('api')->user();

        $steps = RequestStepInstance::with(['request.employee', 'request.workflow'])
            ->where('status', 'pending')
            ->get()
            ->filter(fn($s) => in_array($user->id, $s->snapshot_members))
            ->map(fn($s) => [
                'id'            => 'pa'.$s->id,
                'request_id'    => $s->request_id,
                'request_title' => $s->request?->title ?? '',
                'step_id'       => (string) $s->id,
                'step_name'     => $s->name,
                'role'          => $s->role,
                'employee'      => $s->request?->employee?->name ?? '',
                'sla_hours'     => $s->sla_hours,
                'approval_mode' => $s->approval_mode,
                'payload'       => $s->request?->payload ?? [],
                'created_at'    => $s->created_at?->toISOString(),
            ])
            ->values();

        return response()->json($steps);
    }

    /** GET /api/approvals/history — all decisions made by the authenticated approver */
    public function history()
    {
        $user = auth('api')->user();

        $approvals = \App\Models\StepApproval::with(['stepInstance', 'request'])
            ->where('approver_id', $user->id)
            ->latest()
            ->get()
            ->map(fn($a) => [
                'id'            => $a->id,
                'request_id'    => $a->request_id,
                'request_title' => $a->request?->title ?? '',
                'name'          => $a->stepInstance?->name ?? '',
                'role'          => $a->stepInstance?->role ?? '',
                'status'        => $a->decision,
                'comment'       => $a->comment,
                'employee'      => $a->request?->employee?->name ?? '',
                'approved_at'   => $a->created_at?->toISOString(),
            ]);

        return response()->json($approvals);
    }

    /** POST /api/approvals/{requestId}/steps/{stepInstanceId} */
    public function submitAction(Request $request, int $requestId, int $stepInstanceId)
    {
        $v = Validator::make($request->all(), [
            'action'  => 'required|in:approved,rejected',
            'comment' => 'nullable|string|max:1000',
        ]);
        if ($v->fails()) return response()->json(['errors' => $v->errors()], 422);

        $user   = auth('api')->user();
        $result = $this->orchestrator->recordApproval(
            $requestId,
            $stepInstanceId,
            $user->id,
            $request->action,
            $request->comment ?? ''
        );

        if (!$result['success']) {
            return response()->json(['message' => $result['reason']], 409);
        }

        return response()->json(['message' => "Step {$request->action} successfully."]);
    }
}
