<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\WorkflowRequest;
use App\Models\AuditEvent;
use App\Models\User;
use App\Models\Workflow;

class ReportController extends Controller
{
    public function summary()
    {
        $requests = WorkflowRequest::all();

        return response()->json([
            'total_requests'  => $requests->count(),
            'approved'        => $requests->where('status', 'approved')->count(),
            'rejected'        => $requests->where('status', 'rejected')->count(),
            'in_progress'     => $requests->where('status', 'in_progress')->count(),
            'total_users'     => User::whereNotIn('status', ['deleted'])->count(),
            'total_workflows' => Workflow::count(),
            'status_breakdown' => [
                'approved'    => $requests->where('status', 'approved')->count(),
                'rejected'    => $requests->where('status', 'rejected')->count(),
                'in_progress' => $requests->where('status', 'in_progress')->count(),
            ],
            'workflow_usage' => $requests->groupBy('workflow_id')->map(fn($group) => [
                'workflow_id'   => $group->first()->workflow_id,
                'workflow_name' => $group->first()->workflow?->name ?? 'Unknown',
                'count'         => $group->count(),
                'approved'      => $group->where('status', 'approved')->count(),
            ])->values(),
        ]);
    }

    public function auditLog()
    {
        return response()->json(
            AuditEvent::latest('created_at')->limit(100)->get()
        );
    }

    public function allRequests()
    {
        return response()->json(
            WorkflowRequest::with(['workflow', 'employee', 'stepInstances'])
                ->latest()->get()
                ->map(fn($r) => [
                    'id'            => $r->id,
                    'title'         => $r->title,
                    'workflow_name' => $r->workflow?->name,
                    'employee_name' => $r->employee?->name,
                    'status'        => $r->status,
                    'current_step'  => $r->current_step,
                    'total_steps'   => $r->total_steps,
                    'created_at'    => $r->created_at?->toISOString(),
                ])
        );
    }
}
