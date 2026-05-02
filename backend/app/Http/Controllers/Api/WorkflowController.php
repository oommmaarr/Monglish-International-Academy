<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Workflow;
use App\Models\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WorkflowController extends Controller
{
    public function index()
    {
        return response()->json(Workflow::latest()->get());
    }

    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'steps'       => 'required|array|min:1',
            'steps.*.id'            => 'required|string',
            'steps.*.name'          => 'required|string',
            'steps.*.role_id'       => 'required',
            'steps.*.type'          => 'required|in:sequential,parallel',
            'steps.*.approval_mode' => 'required|in:any,all',
            'status'      => 'sometimes|in:active,draft',
        ]);
        if ($v->fails()) return response()->json(['errors' => $v->errors()], 422);

        $workflow = Workflow::create($request->only('name','description','steps','status'));
        $user = auth('api')->user();
        AuditEvent::log('workflow.created', "Workflow: {$workflow->name}", [], $user->id, $user->name);

        return response()->json($workflow, 201);
    }

    public function show(Workflow $workflow)
    {
        return response()->json($workflow);
    }

    public function update(Request $request, Workflow $workflow)
    {
        $workflow->update($request->only('name','description','steps','status'));
        $user = auth('api')->user();
        AuditEvent::log('workflow.updated', "Workflow: {$workflow->name}", [], $user->id, $user->name);
        return response()->json($workflow);
    }

    public function destroy(Workflow $workflow)
    {
        if ($workflow->requests()->exists()) {
            return response()->json(['message' => 'Cannot delete workflow with existing requests.'], 409);
        }
        $workflow->delete();
        return response()->json(['message' => 'Workflow deleted.']);
    }
}
