<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Run the RoleAndPermissionSeeder to set up roles and permissions
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $roleName = 'member';
        $user = User::create([
            'name' => 'John Member',
            'email' => 'john@fitx.vn',
            'phone' => '0999888777',
            'password' => Hash::make('password123'),
            'role' => $roleName,
            'status' => 'active',
        ]);

        $role = Role::where('name', $roleName)->first();
        if ($role) {
            $user->roles()->sync([$role->id]);
        }

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'john@fitx.vn',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'access_token',
                    'token_type',
                    'expires_in',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'phone',
                        'role',
                        'status',
                    ]
                ],
                'message'
            ]);
    }

    public function test_user_cannot_login_with_invalid_password(): void
    {
        User::create([
            'name' => 'John Member',
            'email' => 'john@fitx.vn',
            'phone' => '0999888777',
            'password' => Hash::make('password123'),
            'role' => 'member',
            'status' => 'active',
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'john@fitx.vn',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(422)
            ->assertJsonStructure([
                'status',
                'message',
                'errors' => [
                    'email'
                ]
            ]);
    }

    public function test_authenticated_user_can_access_profile(): void
    {
        $roleName = 'member';
        $user = User::create([
            'name' => 'John Member',
            'email' => 'john@fitx.vn',
            'phone' => '0999888777',
            'password' => Hash::make('password123'),
            'role' => $roleName,
            'status' => 'active',
        ]);

        $role = Role::where('name', $roleName)->first();
        if ($role) {
            $user->roles()->sync([$role->id]);
        }

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'john@fitx.vn',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.access_token');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');

        $response->assertStatus(200)
            ->assertJsonPath('data.email', 'john@fitx.vn');
    }

    public function test_user_can_logout(): void
    {
        $roleName = 'member';
        $user = User::create([
            'name' => 'John Member',
            'email' => 'john@fitx.vn',
            'phone' => '0999888777',
            'password' => Hash::make('password123'),
            'role' => $roleName,
            'status' => 'active',
        ]);

        $role = Role::where('name', $roleName)->first();
        if ($role) {
            $user->roles()->sync([$role->id]);
        }

        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'email' => 'john@fitx.vn',
            'password' => 'password123',
        ]);

        $token = $loginResponse->json('data.access_token');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Successfully logged out.');

        // Verify that profile is no longer accessible with the logged out token
        $meResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');

        $meResponse->assertStatus(401);
    }
}
