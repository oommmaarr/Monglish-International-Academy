<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tymon\JWTAuth\Facades\JWTAuth;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected string $adminToken;

    protected function setUp(): void
    {
        parent::setUp();

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin',    'guard_name' => 'api']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'api']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'approver', 'guard_name' => 'api']);

        $this->admin = User::factory()->create(['status' => 'active', 'password' => bcrypt('password')]);
        $this->admin->assignRole('admin');
        $this->adminToken = JWTAuth::fromUser($this->admin);
    }

    /** @test */
    public function admin_can_create_a_new_role(): void
    {
        $response = $this->withToken($this->adminToken)
            ->postJson('/api/roles', ['name' => 'procurement_manager']);

        $response->assertStatus(201);
        $this->assertDatabaseHas('roles', ['name' => 'procurement_manager']);
    }

    /** @test */
    public function cannot_create_duplicate_role_name(): void
    {
        $response = $this->withToken($this->adminToken)
            ->postJson('/api/roles', ['name' => 'admin']);

        $response->assertStatus(422);
    }

    /** @test */
    public function admin_can_delete_role_with_no_members(): void
    {
        $role = \Spatie\Permission\Models\Role::create(['name' => 'empty_role', 'guard_name' => 'api']);

        $response = $this->withToken($this->adminToken)
            ->deleteJson("/api/roles/{$role->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
    }

    /** @test */
    public function cannot_delete_role_that_has_members(): void
    {
        $role = \Spatie\Permission\Models\Role::create(['name' => 'busy_role', 'guard_name' => 'api']);
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole($role);

        $response = $this->withToken($this->adminToken)
            ->deleteJson("/api/roles/{$role->id}");

        $response->assertStatus(409);
        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    /** @test */
    public function admin_can_list_all_roles(): void
    {
        $response = $this->withToken($this->adminToken)->getJson('/api/roles');

        $response->assertStatus(200)->assertJsonIsArray();
    }
}
