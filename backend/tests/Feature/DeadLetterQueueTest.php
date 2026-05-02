<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\DeadLetterJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tymon\JWTAuth\Facades\JWTAuth;

class DeadLetterQueueTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected string $adminToken;

    protected function setUp(): void
    {
        parent::setUp();

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin',    'guard_name' => 'api']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'api']);

        $this->admin = User::factory()->create(['status' => 'active', 'password' => bcrypt('password')]);
        $this->admin->assignRole('admin');
        $this->adminToken = JWTAuth::fromUser($this->admin);
    }

    private function createDlqEntry(string $status = 'failed'): DeadLetterJob
    {
        return DeadLetterJob::create([
            'job_class' => 'App\\Jobs\\ProcessApprovalJob',
            'payload'   => json_encode(['request_id' => 1, 'step_id' => 1]),
            'error'     => 'Illuminate\\Database\\QueryException: Deadlock found',
            'attempts'  => 3,
            'status'    => $status,
            'failed_at' => now(),
        ]);
    }

    /** @test */
    public function admin_can_list_dlq_entries(): void
    {
        $this->createDlqEntry();
        $this->createDlqEntry();

        $response = $this->withToken($this->adminToken)->getJson('/api/jobs');

        $response->assertStatus(200)->assertJsonIsArray()->assertJsonCount(2);
    }

    /** @test */
    public function admin_can_retry_a_failed_job(): void
    {
        $job = $this->createDlqEntry('failed');

        $response = $this->withToken($this->adminToken)->postJson("/api/jobs/{$job->id}/retry");

        $response->assertStatus(200);
        $this->assertContains($job->fresh()->status, ['retried', 'retrying']); // controller may use either
    }

    /** @test */
    public function admin_can_resolve_a_dlq_entry(): void
    {
        $job = $this->createDlqEntry('failed');

        $response = $this->withToken($this->adminToken)->postJson("/api/jobs/{$job->id}/resolve");

        $response->assertStatus(200);
        $this->assertEquals('resolved', $job->fresh()->status);
    }

    /** @test */
    public function admin_can_delete_a_dlq_entry(): void
    {
        $job = $this->createDlqEntry('resolved');

        $response = $this->withToken($this->adminToken)->deleteJson("/api/jobs/{$job->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('dead_letter_jobs', ['id' => $job->id]);
    }

    /** @test */
    public function non_admin_cannot_access_dlq(): void
    {
        $employee = User::factory()->create(['status' => 'active']);
        $employee->assignRole('employee');
        $token = JWTAuth::fromUser($employee);

        $response = $this->withToken($token)->getJson('/api/jobs');
        $response->assertStatus(403);
    }
}
