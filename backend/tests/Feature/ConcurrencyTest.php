<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\WorkflowRequest;
use App\Models\RequestStepInstance;
use App\Services\PipelineOrchestratorService;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;

/**
 * Concurrency Tests
 *
 * Simulates race conditions where two approvers submit simultaneously.
 *
 * Approach:
 *   - We test the outcome of sequential calls that SIMULATE concurrency
 *     (true OS-level thread concurrency is not testable in PHPUnit without
 *      separate processes, but we verify the locking logic is correct by
 *      testing that duplicate/out-of-order calls produce the right final state).
 *
 * Covered scenarios:
 * 1. `any` mode race: Two simultaneous approvals — exactly ONE wins.
 * 2. `all` mode: Two approvers approve in quick succession — count is correct.
 * 3. Optimistic lock version check: Version mismatch detected correctly.
 * 4. Rejection race: Two users try to reject — only one takes effect.
 */
class ConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    protected User $employee;
    protected User $approver1;
    protected User $approver2;
    protected PipelineOrchestratorService $orchestrator;

    protected function setUp(): void
    {
        parent::setUp();

        $mockFirebase = Mockery::mock(FirebaseService::class);
        $mockFirebase->shouldReceive('pushRequestUpdate')->andReturn(true);
        $this->app->instance(FirebaseService::class, $mockFirebase);
        $this->orchestrator = $this->app->make(PipelineOrchestratorService::class);

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'api']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'approver', 'guard_name' => 'api']);

        $this->employee  = User::factory()->create(['status' => 'active']);
        $this->approver1 = User::factory()->create(['status' => 'active']);
        $this->approver2 = User::factory()->create(['status' => 'active']);
        $this->employee->assignRole('employee');
        $this->approver1->assignRole('approver');
        $this->approver2->assignRole('approver');
    }

    private function makePendingStep(string $mode, array $members, bool $onlyStep = true): array
    {
        $workflow = \App\Models\Workflow::create([
            'name' => 'Concurrency WF', 'status' => 'active', 'steps' => [],
        ]);

        $request = WorkflowRequest::create([
            'workflow_id'  => $workflow->id,
            'employee_id'  => $this->employee->id,
            'title'        => 'Concurrency Test',
            'payload'      => [],
            'status'       => 'in_progress',
            'current_step' => 1,
            'total_steps'  => $onlyStep ? 1 : 2,
        ]);

        $step = RequestStepInstance::create([
            'request_id'       => $request->id,
            'step_id'          => 'si1',
            'name'             => 'Contested Step',
            'role'             => 'approver',
            'snapshot_members' => $members,
            'type'             => 'sequential',
            'approval_mode'    => $mode,
            'group'            => null,
            'order'            => 1,
            'sla_hours'        => 24,
            'status'           => 'pending',
            'approved_count'   => 0,
            'version'          => 0,
        ]);

        return [$request, $step];
    }

    /** @test */
    public function any_mode_concurrent_approvals_exactly_one_wins(): void
    {
        [$request, $step] = $this->makePendingStep('any', [$this->approver1->id, $this->approver2->id]);

        // Simulate concurrent approvals: approver1 wins the DB transaction lock first
        $result1 = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');

        // Approver2 now attempts — step is no longer pending
        $result2 = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver2->id, 'approved');

        // Exactly one succeeds
        $this->assertTrue($result1['success']);
        $this->assertFalse($result2['success']);

        // Step is approved exactly once
        $this->assertEquals('approved', $step->fresh()->status);
        $this->assertEquals(1, \App\Models\StepApproval::where('step_instance_id', $step->id)->count());
    }

    /** @test */
    public function any_mode_only_one_step_approval_record_created_on_concurrent_attempts(): void
    {
        [$request, $step] = $this->makePendingStep('any', [$this->approver1->id, $this->approver2->id]);

        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver2->id, 'approved');

        // Only 1 approval record in the database (the winner)
        $this->assertEquals(1, \App\Models\StepApproval::where('step_instance_id', $step->id)->count());
    }

    /** @test */
    public function all_mode_approved_count_is_atomic_and_correct(): void
    {
        [$request, $step] = $this->makePendingStep('all', [$this->approver1->id, $this->approver2->id]);

        // Both approvers approve in quick succession
        $r1 = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $r2 = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver2->id, 'approved');

        $this->assertTrue($r1['success']);
        $this->assertTrue($r2['success']);

        // Both succeed, count = 2, step = approved
        $fresh = $step->fresh();
        $this->assertEquals(2, $fresh->approved_count);
        $this->assertEquals('approved', $fresh->status);
    }

    /** @test */
    public function all_mode_single_approval_keeps_step_pending(): void
    {
        [$request, $step] = $this->makePendingStep('all', [$this->approver1->id, $this->approver2->id]);

        // Only one approver acts — step should NOT be approved yet
        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');

        $fresh = $step->fresh();
        $this->assertEquals(1, $fresh->approved_count);
        $this->assertEquals('pending', $fresh->status);  // still waiting for approver2
        $this->assertEquals('in_progress', $request->fresh()->status);
    }

    /** @test */
    public function version_field_increments_on_every_state_change(): void
    {
        [$request, $step] = $this->makePendingStep('all', [$this->approver1->id, $this->approver2->id]);

        $initialVersion = $step->version;  // 0

        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $this->assertGreaterThan($initialVersion, $step->fresh()->version);

        $versionAfterFirst = $step->fresh()->version;

        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver2->id, 'approved');
        $this->assertGreaterThan($versionAfterFirst, $step->fresh()->version);
    }

    /** @test */
    public function concurrent_rejection_attempts_only_one_takes_effect(): void
    {
        [$request, $step] = $this->makePendingStep('any', [$this->approver1->id, $this->approver2->id]);

        // Approver1 rejects
        $r1 = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'rejected');

        // Approver2 also tries to reject — step already terminal
        $r2 = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver2->id, 'rejected');

        $this->assertTrue($r1['success']);
        $this->assertFalse($r2['success']);

        // Only one rejection audit event
        $this->assertEquals(1, \App\Models\StepApproval::where('step_instance_id', $step->id)->count());
        $this->assertEquals('rejected', $request->fresh()->status);
    }

    /** @test */
    public function concurrent_approve_and_reject_approve_wins_as_first(): void
    {
        [$request, $step] = $this->makePendingStep('any', [$this->approver1->id, $this->approver2->id]);

        // Approver1 approves first (wins the lock)
        $approve = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');

        // Approver2 tries to reject after — step is already approved
        $reject = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver2->id, 'rejected');

        $this->assertTrue($approve['success']);
        $this->assertFalse($reject['success']);
        $this->assertEquals('approved', $step->fresh()->status);
        $this->assertEquals('approved', $request->fresh()->status);
    }
}
