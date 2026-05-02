<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WorkflowRequest;
use App\Models\Workflow;
use App\Models\RequestStepInstance;
use App\Models\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class RequestController extends Controller
{
    public function index(Request $request)
    {
        $user  = auth('api')->user();
        $query = WorkflowRequest::with(['workflow', 'employee', 'stepInstances.approvals.approver'])->latest();

        // Employees only see their own requests
        if ($user->hasRole('employee')) {
            $query->where('employee_id', $user->id);
        }

        return response()->json($query->get()->map(fn($r) => $this->formatRequest($r)));
    }

    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'workflow_id' => 'required|exists:workflows,id',
            'title'       => 'required|string|max:255',
            'payload'     => 'required|array',
        ]);
        if ($v->fails()) return response()->json(['errors' => $v->errors()], 422);

        $workflow = Workflow::find($request->workflow_id);
        if (!$workflow->isActive()) {
            return response()->json(['message' => 'Workflow is not active.'], 422);
        }

        $user = auth('api')->user();

        $req = DB::transaction(function () use ($request, $workflow, $user) {
            $r = WorkflowRequest::create([
                'workflow_id' => $workflow->id,
                'employee_id' => $user->id,
                'title'       => $request->title,
                'payload'     => $request->payload,
                'status'      => 'in_progress',
                'current_step'=> 1,
                'total_steps' => count($workflow->steps),
            ]);

            foreach ($workflow->steps as $i => $step) {
                // Snapshot role members (users with this role)
                $roleMembers = \Spatie\Permission\Models\Role::where('name', $step['role'] ?? '')->first()
                    ?->users->pluck('id')->toArray() ?? [];

                RequestStepInstance::create([
                    'request_id'       => $r->id,
                    'step_id'          => $step['id'],
                    'name'             => $step['name'],
                    'role'             => $step['role'] ?? '',
                    'snapshot_members' => $roleMembers,
                    'type'             => $step['type'] ?? 'sequential',
                    'approval_mode'    => $step['approval_mode'] ?? 'any',
                    'group'            => $step['group'] ?? null,
                    'order'            => $i + 1,
                    'sla_hours'        => $step['sla_hours'] ?? 24,
                    'status'           => $i === 0 ? 'pending' : 'waiting',
                ]);

                // If first step is parallel group, activate all in same group
                if ($i === 0 && !empty($step['group'])) {
                    // will be handled after all steps created
                }
            }

            // Activate parallel siblings of step 1 if applicable
            $firstStep = $r->stepInstances()->orderBy('order')->first();
            if ($firstStep && $firstStep->group) {
                RequestStepInstance::where('request_id', $r->id)
                    ->where('group', $firstStep->group)
                    ->where('status', 'waiting')
                    ->update(['status' => 'pending']);
            }

            return $r;
        });

        $req->load(['workflow', 'employee', 'stepInstances']);

        AuditEvent::log('request.created', "Request #{$req->id}: {$req->title}", [], $user->id, $user->name);

        return response()->json($this->formatRequest($req), 201);
    }

    public function show($id)
    {
        $req = WorkflowRequest::with(['workflow', 'employee', 'stepInstances.approvals.approver'])->findOrFail($id);
        return response()->json($this->formatRequest($req));
    }

    protected function formatRequest(WorkflowRequest $r): array
    {
        return [
            'id'            => $r->id,
            'title'         => $r->title,
            'workflow_id'   => $r->workflow_id,
            'workflow_name' => $r->workflow?->name ?? '',
            'employee_id'   => $r->employee_id,
            'employee_name' => $r->employee?->name ?? '',
            'status'        => $r->status,
            'current_step'  => $r->current_step,
            'total_steps'   => $r->total_steps,
            'payload'       => $r->payload,
            'created_at'    => $r->created_at?->toISOString(),
            'updated_at'    => $r->updated_at?->toISOString(),
            'steps'         => $r->stepInstances->map(fn($s) => [
                'id'            => (string) $s->id,
                'step_id'       => $s->step_id,
                'name'          => $s->name,
                'role'          => $s->role,
                'status'        => $s->status,
                'approval_mode' => $s->approval_mode,
                'group'         => $s->group,
                'approved_by'   => $s->approvals->last()?->approver?->name,
                'approved_at'   => $s->approvals->last()?->created_at?->toISOString(),
                'comment'       => $s->approvals->last()?->comment,
            ])->values()->toArray(),
        ];
    }
}
