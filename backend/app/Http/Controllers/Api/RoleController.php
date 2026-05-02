<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Spatie\Permission\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RoleController extends Controller
{
    public function index()
    {
        return response()->json(
            Role::withCount('users')->get()->map(fn($r) => [
                'id'            => $r->id,
                'name'          => $r->name,
                'slug'          => $r->name,
                'members'       => $r->users->pluck('id')->toArray(),
                'pipeline_refs' => 0, // TODO: count from workflow steps JSON
                'created_at'    => $r->created_at?->toDateString(),
            ])
        );
    }

    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'name' => 'required|string|unique:roles,name',
        ]);
        if ($v->fails()) return response()->json(['errors' => $v->errors()], 422);

        $role = Role::create(['name' => $request->name, 'guard_name' => 'api']);
        return response()->json($role, 201);
    }

    public function update(Request $request, Role $role)
    {
        $role->update(['name' => $request->name]);
        return response()->json($role);
    }

    public function destroy(Role $role)
    {
        // Guard: cannot delete if users are assigned
        if ($role->users()->count() > 0) {
            return response()->json(['message' => 'Role has members — cannot delete.'], 409);
        }
        $role->delete();
        return response()->json(['message' => 'Role deleted.']);
    }
}
