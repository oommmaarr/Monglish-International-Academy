<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'employee', 'guard_name' => 'api']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin',    'guard_name' => 'api']);
    }

    /** @test */
    public function user_can_register_and_receive_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name'                  => 'Test User',
            'email'                 => 'test@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role'                  => 'employee',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['access_token', 'user' => ['id', 'name', 'email', 'role']]);
    }

    /** @test */
    public function registered_user_can_login(): void
    {
        $user = User::factory()->create([
            'email'    => 'login@test.com',
            'password' => bcrypt('password123'),
            'status'   => 'active',
        ]);
        $user->assignRole('employee');

        $response = $this->postJson('/api/auth/login', [
            'email'    => 'login@test.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)->assertJsonStructure(['access_token', 'user']);
    }

    /** @test */
    public function invalid_credentials_return_401(): void
    {
        $response = $this->postJson('/api/auth/login', [
            'email'    => 'nobody@test.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function unauthenticated_request_is_rejected(): void
    {
        $response = $this->getJson('/api/requests');
        $response->assertStatus(401);
    }
}
