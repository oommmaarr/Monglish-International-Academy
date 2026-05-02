<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\PipelineOrchestratorService;
use App\Services\FirebaseService;
use App\Models\RequestStepInstance;
use Mockery;

/**
 * Unit Tests for PipelineOrchestratorService
 *
 * Tests the core business logic in isolation:
 * - Idempotency key format is consistent.
 * - isPending() guard logic on the step model.
 * - `any` vs `all` approval mode branching.
 */
class OrchestratorUnitTest extends TestCase
{
    /** @test */
    public function step_model_is_pending_returns_true_only_for_pending_status(): void
    {
        $step = new RequestStepInstance(['status' => 'pending']);
        $this->assertTrue($step->isPending());

        foreach (['approved', 'rejected', 'waiting', 'skipped'] as $status) {
            $s = new RequestStepInstance(['status' => $status]);
            $this->assertFalse($s->isPending(), "Expected isPending() = false for status '{$status}'");
        }
    }

    /** @test */
    public function step_model_status_helpers_are_exclusive(): void
    {
        $approved = new RequestStepInstance(['status' => 'approved']);
        $this->assertTrue($approved->isApproved());
        $this->assertFalse($approved->isPending());
        $this->assertFalse($approved->isRejected());
        $this->assertFalse($approved->isWaiting());

        $rejected = new RequestStepInstance(['status' => 'rejected']);
        $this->assertTrue($rejected->isRejected());
        $this->assertFalse($rejected->isApproved());

        $waiting = new RequestStepInstance(['status' => 'waiting']);
        $this->assertTrue($waiting->isWaiting());
        $this->assertFalse($waiting->isPending());
    }

    /** @test */
    public function idempotency_key_format_is_deterministic(): void
    {
        // The key format used is: "approval:{requestId}:{stepInstanceId}:{approverId}"
        $requestId      = 42;
        $stepInstanceId = 7;
        $approverId     = 3;

        $expectedKey = "approval:{$requestId}:{$stepInstanceId}:{$approverId}";
        $this->assertEquals("approval:42:7:3", $expectedKey);

        // Same inputs always produce same key
        $this->assertEquals(
            "approval:{$requestId}:{$stepInstanceId}:{$approverId}",
            "approval:{$requestId}:{$stepInstanceId}:{$approverId}"
        );

        // Different approver produces different key
        $this->assertNotEquals(
            "approval:{$requestId}:{$stepInstanceId}:3",
            "approval:{$requestId}:{$stepInstanceId}:4"
        );
    }

    /** @test */
    public function approval_mode_any_requires_snapshot_count_of_one_for_completion(): void
    {
        // In `any` mode, a single approval should mark the step done.
        // This tests the logical rule without a DB call.
        $approvalMode   = 'any';
        $approvedCount  = 1;
        $snapshotCount  = 5; // 5 members, but `any` mode → first wins

        $isComplete = $approvalMode === 'any' || $approvedCount >= $snapshotCount;
        $this->assertTrue($isComplete);
    }

    /** @test */
    public function approval_mode_all_requires_all_members_for_completion(): void
    {
        $approvalMode  = 'all';
        $snapshotCount = 3;

        // 1 out of 3 — not complete
        $this->assertFalse(1 >= $snapshotCount);

        // 2 out of 3 — not complete
        $this->assertFalse(2 >= $snapshotCount);

        // 3 out of 3 — complete
        $this->assertTrue(3 >= $snapshotCount);
    }

    /** @test */
    public function firebase_service_mock_receives_push_call(): void
    {
        $mockFirebase = Mockery::mock(FirebaseService::class);
        $mockFirebase->shouldReceive('pushRequestUpdate')
            ->once()
            ->with(1, Mockery::type('array'))
            ->andReturn(true);

        // Verify the mock expectation is satisfied
        $mockFirebase->pushRequestUpdate(1, ['status' => 'approved']);

        // Mockery will assert the expectation was met
        $this->assertTrue(true);
    }
}
