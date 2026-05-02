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
use Mockery;

/**
 * Sequential Happy Path Tests
 *
 * Tests the most common workflow scenario:
 * Employee submits → Approver 1 approves step 1 → Approver 2 approves step 2 → Request fully approved.
 */
class WorkflowSequentialTest extends TestCase
{
    use RefreshDatabase;

    protected User $employee;
    protected User $approver;
    protected Workflow $workflow;
    protected PipelineOrchestratorService $orchestrator;

    protected function setUp(): void
    {
        parent::setUp();

        // Mock Firebase so tests don't require a real Firebase connection
        $mockFirebase = Mockery::mock(FirebaseService::class);
        $mockFirebase->shouldReceive('pushRequestUpdate')->andReturn(true);
        $this->app->instance(FirebaseService::class, $mockFirebase);
        $this->orchestrator = $this->app->make(PipelineOrchestratorService::class);

        // Create Spatie roles
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'api']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'approver', 'guard_name' => 'api']);

        // Create users
        $this->employee = User::factory()->create(['status' => 'active']);
        $this->employee->assignRole('employee');

        $this->approver = User::factory()->create(['status' => 'active']);
        $this->approver->assignRole('approver');

        // Create a 2-step sequential workflow
        $this->workflow = Workflow::create([
            'name'        => 'Test Sequential Workflow',
            'description' => 'Two sequential approval steps',
            'status'      => 'active',
            'steps'       => [
                ['id' => 's1', 'name' => 'Step One', 'role' => 'approver', 'order' => 1, 'type' => 'sequential', 'approval_mode' => 'any', 'group' => null, 'sla_hours' => 24],
                ['id' => 's2', 'name' => 'Step Two', 'role' => 'approver', 'order' => 2, 'type' => 'sequential', 'approval_mode' => 'any', 'group' => null, 'sla_hours' => 24],
            ],
        ]);
    }

    private function createRequest(): WorkflowRequest
    {
        $request = WorkflowRequest::create([
            'workflow_id'  => $this->workflow->id,
            'employee_id'  => $this->employee->id,
            'title'        => 'Test Purchase Request',
            'payload'      => ['item' => 'Laptop', 'quantity' => 1],
            'status'       => 'in_progress',
            'current_step' => 1,
            'total_steps'  => 2,
        ]);

        // Step 1: pending, Step 2: waiting
        RequestStepInstance::create([
            'request_id'       => $request->id,
            'step_id'          => 's1',
            'name'             => 'Step One',
            'role'             => 'approver',
            'snapshot_members' => [$this->approver->id],
            'type'             => 'sequential',
            'approval_mode'    => 'any',
            'group'            => null,
            'order'            => 1,
            'sla_hours'        => 24,
            'status'           => 'pending',
            'approved_count'   => 0,
            'version'          => 0,
        ]);

        RequestStepInstance::create([
            'request_id'       => $request->id,
            'step_id'          => 's2',
            'name'             => 'Step Two',
            'role'             => 'approver',
            'snapshot_members' => [$this->approver->id],
            'type'             => 'sequential',
            'approval_mode'    => 'any',
            'group'            => null,
            'order'            => 2,
            'sla_hours'        => 24,
            'status'           => 'waiting',
            'approved_count'   => 0,
            'version'          => 0,
        ]);

        return $request;
    }

    /** @test */
    public function sequential_step_one_approval_activates_step_two(): void
    {
        $request = $this->createRequest();
        $step1   = $request->stepInstances()->where('order', 1)->first();
        $step2   = $request->stepInstances()->where('order', 2)->first();

        $result = $this->orchestrator->recordApproval(
            $request->id,
            $step1->id,
            $this->approver->id,
            'approved',
            'Looks good'
        );

        $this->assertTrue($result['success']);
        $this->assertEquals('OK', $result['reason']);

        // Step 1 should now be approved
        $this->assertEquals('approved', $step1->fresh()->status);

        // Step 2 should have been activated (pending)
        $this->assertEquals('pending', $step2->fresh()->status);

        // Request should still be in_progress
        $this->assertEquals('in_progress', $request->fresh()->status);
    }

    /** @test */
    public function sequential_full_approval_marks_request_approved(): void
    {
        $request = $this->createRequest();
        $step1   = $request->stepInstances()->where('order', 1)->first();
        $step2   = $request->stepInstances()->where('order', 2)->first();

        // Approve step 1
        $this->orchestrator->recordApproval($request->id, $step1->id, $this->approver->id, 'approved');

        // Approve step 2
        $result = $this->orchestrator->recordApproval($request->id, $step2->id, $this->approver->id, 'approved');

        $this->assertTrue($result['success']);

        // Both steps approved
        $this->assertEquals('approved', $step1->fresh()->status);
        $this->assertEquals('approved', $step2->fresh()->status);

        // Request fully approved
        $this->assertEquals('approved', $request->fresh()->status);
    }

    /** @test */
    public function rejection_cascades_and_skips_all_remaining_steps(): void
    {
        $request = $this->createRequest();
        $step1   = $request->stepInstances()->where('order', 1)->first();
        $step2   = $request->stepInstances()->where('order', 2)->first();

        // Reject step 1
        $result = $this->orchestrator->recordApproval(
            $request->id,
            $step1->id,
            $this->approver->id,
            'rejected',
            'Not justified'
        );

        $this->assertTrue($result['success']);
        $this->assertEquals('rejected', $step1->fresh()->status);
        $this->assertEquals('skipped',  $step2->fresh()->status);
        $this->assertEquals('rejected', $request->fresh()->status);
    }

    /** @test */
    public function cannot_approve_a_step_that_is_not_pending(): void
    {
        $request = $this->createRequest();
        // Step 2 is in 'waiting' status — should fail
        $step2 = $request->stepInstances()->where('order', 2)->first();

        $result = $this->orchestrator->recordApproval(
            $request->id,
            $step2->id,
            $this->approver->id,
            'approved'
        );

        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Step is already', $result['reason']);
    }

    /** @test */
    public function approval_creates_audit_event(): void
    {
        $request = $this->createRequest();
        $step1   = $request->stepInstances()->where('order', 1)->first();

        $this->orchestrator->recordApproval($request->id, $step1->id, $this->approver->id, 'approved', 'Great work');

        $this->assertDatabaseHas('audit_events', [
            'action'   => 'step.approved',
            'actor_id' => $this->approver->id,
        ]);
    }
}
