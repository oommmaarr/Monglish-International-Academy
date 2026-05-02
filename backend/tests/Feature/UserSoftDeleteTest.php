<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Workflow;
use App\Models\WorkflowRequest;
use App\Models\RequestStepInstance;
use App\Services\PipelineOrchestratorService;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tymon\JWTAuth\Facades\JWTAuth;
use Mockery;

class UserSoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected string $adminToken;
    protected User $targetUser;

    protected function setUp(): void
    {
        parent::setUp();

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin',    'guard_name' => 'api']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'api']);

        $this->admin = User::factory()->create(['status' => 'active', 'password' => bcrypt('password')]);
        $this->admin->assignRole('admin');
        $this->adminToken = JWTAuth::fromUser($this->admin);

        $this->targetUser = User::factory()->create([
            'status'   => 'active',
            'password' => bcrypt('password'),
            'email'    => 'tobedeleted@test.com',
        ]);
        $this->targetUser->assignRole('employee');
    }

    /** @test */
    public function deleting_user_sets_status_to_deleted(): void
    {
        $response = $this->withToken($this->adminToken)
            ->deleteJson("/api/users/{$this->targetUser->id}");

        $response->assertStatus(200);
        $this->assertEquals('deleted', $this->targetUser->fresh()->status);
        $this->assertNotNull($this->targetUser->fresh());
    }

    /** @test */
    public function deleted_user_does_not_appear_in_user_listing(): void
    {
        $this->withToken($this->adminToken)->deleteJson("/api/users/{$this->targetUser->id}");

        $response = $this->withToken($this->adminToken)->getJson('/api/users');
        $response->assertStatus(200);

        $ids = collect($response->json())->pluck('id')->toArray();
        $this->assertNotContains($this->targetUser->id, $ids);
    }

    /** @test */
    public function deleted_user_cannot_login(): void
    {
        $this->targetUser->update(['status' => 'inactive']);

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'tobedeleted@test.com',
            'password' => 'password',
        ]);

        $response->assertStatus(403);
    }

    /** @test */
    public function historical_records_preserved_after_user_deletion(): void
    {
        $mockFirebase = Mockery::mock(FirebaseService::class);
        $mockFirebase->shouldReceive('pushRequestUpdate')->andReturn(true);
        $this->app->instance(FirebaseService::class, $mockFirebase);

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'approver', 'guard_name' => 'api']);
        $approver = User::factory()->create(['status' => 'active']);
        $approver->assignRole('approver');

        $workflow = Workflow::create(['name' => 'WF', 'status' => 'active', 'steps' => []]);
        $request  = WorkflowRequest::create([
            'workflow_id' => $workflow->id, 'employee_id' => $this->targetUser->id,
            'title' => 'Old Request', 'payload' => [], 'status' => 'in_progress',
            'current_step' => 1, 'total_steps' => 1,
        ]);

        $step = RequestStepInstance::create([
            'request_id' => $request->id, 'step_id' => 'si1', 'name' => 'Step',
            'role' => 'approver', 'snapshot_members' => [$approver->id],
            'type' => 'sequential', 'approval_mode' => 'any', 'group' => null,
            'order' => 1, 'sla_hours' => 24, 'status' => 'pending',
            'approved_count' => 0, 'version' => 0,
        ]);

        $orchestrator = $this->app->make(PipelineOrchestratorService::class);
        $orchestrator->recordApproval($request->id, $step->id, $approver->id, 'approved');

        // Soft-delete the approver
        $this->withToken($this->adminToken)->deleteJson("/api/users/{$approver->id}");

        // Historical records must still exist
        $this->assertDatabaseHas('step_approvals', [
            'step_instance_id' => $step->id,
            'approver_id'      => $approver->id,
            'decision'         => 'approved',
        ]);
        $this->assertDatabaseHas('audit_events', ['actor_id' => $approver->id]);
    }
}
