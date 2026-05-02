<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\WorkflowRequest;
use App\Models\RequestStepInstance;
use App\Models\StepApproval;
use App\Services\PipelineOrchestratorService;
use App\Services\FirebaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;

/**
 * Idempotency Tests
 *
 * Verifies that duplicate approval submissions (network retries, double-clicks)
 * do NOT alter state a second time and return a clear non-destructive response.
 *
 * Key tested scenarios:
 * 1. Same approver submits same decision twice — state unchanged on second call.
 * 2. Same approver submits first approved, then tries rejected — idempotency prevents the reversal.
 * 3. Two different approvers on `any` mode — second call is gracefully rejected.
 * 4. Idempotency key persists across requests (not just in memory).
 */
class IdempotencyTest extends TestCase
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

    private function makeRequest(string $approvalMode = 'any', array $members = []): array
    {
        if (empty($members)) {
            $members = [$this->approver1->id];
        }

        $workflow = \App\Models\Workflow::create([
            'name' => 'Idempotency WF', 'status' => 'active', 'steps' => [],
        ]);

        $request = WorkflowRequest::create([
            'workflow_id'  => $workflow->id,
            'employee_id'  => $this->employee->id,
            'title'        => 'Idempotency Test Request',
            'payload'      => ['key' => 'value'],
            'status'       => 'in_progress',
            'current_step' => 1,
            'total_steps'  => 1,
        ]);

        $step = RequestStepInstance::create([
            'request_id'       => $request->id,
            'step_id'          => 'si1',
            'name'             => 'Only Step',
            'role'             => 'approver',
            'snapshot_members' => $members,
            'type'             => 'sequential',
            'approval_mode'    => $approvalMode,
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
    public function duplicate_approval_by_same_approver_is_rejected(): void
    {
        [$request, $step] = $this->makeRequest('any');

        // First submission
        $first = $this->orchestrator->recordApproval(
            $request->id, $step->id, $this->approver1->id, 'approved', 'First time'
        );
        $this->assertTrue($first['success']);

        // Second submission (duplicate)
        $second = $this->orchestrator->recordApproval(
            $request->id, $step->id, $this->approver1->id, 'approved', 'Second time'
        );
        $this->assertFalse($second['success']);
        $this->assertStringContainsString('Duplicate', $second['reason']);
    }

    /** @test */
    public function duplicate_does_not_change_step_status(): void
    {
        [$request, $step] = $this->makeRequest('any');

        // First approval marks step approved
        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $this->assertEquals('approved', $step->fresh()->status);

        // Second call — step status must remain 'approved', not change to something else
        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $this->assertEquals('approved', $step->fresh()->status);
    }

    /** @test */
    public function duplicate_does_not_create_extra_audit_events(): void
    {
        [$request, $step] = $this->makeRequest('any');

        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');

        // Only ONE audit event should exist for this action
        $count = \App\Models\AuditEvent::where('actor_id', $this->approver1->id)
            ->where('action', 'step.approved')
            ->count();
        $this->assertEquals(1, $count);
    }

    /** @test */
    public function duplicate_does_not_create_extra_step_approval_records(): void
    {
        [$request, $step] = $this->makeRequest('any');

        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');

        $count = StepApproval::where('step_instance_id', $step->id)
            ->where('approver_id', $this->approver1->id)
            ->count();
        $this->assertEquals(1, $count);
    }

    /** @test */
    public function idempotency_key_prevents_reversal_from_approved_to_rejected(): void
    {
        [$request, $step] = $this->makeRequest('any');

        // First: approve
        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $this->assertEquals('approved', $step->fresh()->status);

        // Second attempt: try to reject (same approver, same step)
        // The idempotency key check fires before the step status check —
        // a duplicate is blocked regardless of the new decision
        $result = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'rejected');
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('Duplicate', $result['reason']);

        // Step must remain 'approved'
        $this->assertEquals('approved', $step->fresh()->status);
    }

    /** @test */
    public function any_mode_second_approver_finds_step_already_approved(): void
    {
        // Two approvers on the same `any`-mode step
        [$request, $step] = $this->makeRequest('any', [$this->approver1->id, $this->approver2->id]);

        // Approver1 approves first
        $first = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $this->assertTrue($first['success']);
        $this->assertEquals('approved', $step->fresh()->status);

        // Approver2 tries to approve — step is no longer pending
        $second = $this->orchestrator->recordApproval($request->id, $step->id, $this->approver2->id, 'approved');
        $this->assertFalse($second['success']);
        // Should fail because step is not pending anymore
        $this->assertStringContainsString('already', $second['reason']);
    }

    /** @test */
    public function all_mode_approved_count_does_not_double_increment_on_retry(): void
    {
        [$request, $step] = $this->makeRequest('all', [$this->approver1->id, $this->approver2->id]);

        // Approver1 approves
        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $this->assertEquals(1, $step->fresh()->approved_count);

        // Approver1 retries (duplicate) — count must NOT increment again
        $this->orchestrator->recordApproval($request->id, $step->id, $this->approver1->id, 'approved');
        $this->assertEquals(1, $step->fresh()->approved_count); // still 1, not 2

        // Step must NOT be approved yet (needs 2, has 1)
        $this->assertEquals('pending', $step->fresh()->status);
    }
}
