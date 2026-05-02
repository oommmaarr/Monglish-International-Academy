<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\AuditEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function index()
    {
        return response()->json(
            User::with('roles')->where('status', '!=', 'deleted')->get()->map(fn($u) => $this->format($u))
        );
    }

    public function store(Request $request)
    {
        $v = Validator::make($request->all(), [
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|unique:users',
            'password' => 'required|string|min:8',
            'role'     => 'required|in:admin,employee,approver',
            'status'   => 'sometimes|in:active,inactive',
        ]);
        if ($v->fails()) return response()->json(['errors' => $v->errors()], 422);

        $user = User::create([
            'name'     => $request->name,
            'email'    => $request->email,
            'password' => Hash::make($request->password),
            'status'   => $request->input('status', 'active'),
        ]);
        $user->assignRole($request->role);

        $actor = auth('api')->user();
        AuditEvent::log('user.created', "User: {$user->name}", [], $actor->id, $actor->name);

        return response()->json($this->format($user->load('roles')), 201);
    }

    public function toggleStatus(User $user)
    {
        $user->update(['status' => $user->status === 'active' ? 'inactive' : 'active']);
        return response()->json($this->format($user->load('roles')));
    }

    public function destroy(User $user)
    {
        // Soft delete — set status to deleted to preserve history
        $user->update(['status' => 'deleted']);
        $actor = auth('api')->user();
        AuditEvent::log('user.deleted', "User: {$user->name} (soft)", [], $actor->id, $actor->name);
        return response()->json(['message' => 'User deactivated (soft delete).']);
    }

    protected function format(User $u): array
    {
        return [
            'id'         => $u->id,
            'name'       => $u->name,
            'email'      => $u->email,
            'role'       => $u->getRoleNames()->first() ?? 'employee',
            'status'     => $u->status ?? 'active',
            'created_at' => $u->created_at?->toDateString(),
        ];
    }
}
