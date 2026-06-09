<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Branch;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminUser;
    protected User $memberUser;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles & permissions
        $this->seed(RoleAndPermissionSeeder::class);

        // Create Super Admin User
        $this->adminUser = User::create([
            'name' => 'Admin User',
            'email' => 'admin@fitx.vn',
            'phone' => '0901234567',
            'password' => 'password123',
            'role' => 'super_admin',
            'status' => 'active',
        ]);
        $adminRole = Role::where('name', 'super_admin')->first();
        if ($adminRole) {
            $this->adminUser->roles()->sync([$adminRole->id]);
        }

        // Create Member User
        $this->memberUser = User::create([
            'name' => 'Member User',
            'email' => 'member@fitx.vn',
            'phone' => '0907654321',
            'password' => 'password123',
            'role' => 'member',
            'status' => 'active',
        ]);
        $memberRole = Role::where('name', 'member')->first();
        if ($memberRole) {
            $this->memberUser->roles()->sync([$memberRole->id]);
        }
    }

    public function test_super_admin_can_create_branch(): void
    {
        $token = auth('api')->login($this->adminUser);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/branches', [
                'code' => 'CN01',
                'name' => 'Branch Q1',
                'phone' => '028111222',
                'email' => 'cn01@fitx.vn',
                'address' => '123 Nguyen Hue, District 1',
                'status' => 'active',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.code', 'CN01')
            ->assertJsonPath('data.name', 'Branch Q1');

        $this->assertDatabaseHas('branches', [
            'code' => 'CN01',
            'name' => 'Branch Q1',
        ]);
    }

    public function test_member_cannot_create_branch(): void
    {
        $token = auth('api')->login($this->memberUser);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/branches', [
                'code' => 'CN01',
                'name' => 'Branch Q1',
                'phone' => '028111222',
                'email' => 'cn01@fitx.vn',
                'address' => '123 Nguyen Hue, District 1',
                'status' => 'active',
            ]);

        $response->assertStatus(403);
    }

    public function test_super_admin_can_list_branches_with_search_and_filters(): void
    {
        Branch::create([
            'code' => 'CN01',
            'name' => 'Branch Q1',
            'phone' => '028111222',
            'address' => 'Address Q1',
            'status' => 'active',
        ]);

        Branch::create([
            'code' => 'CN02',
            'name' => 'Gym District 7',
            'phone' => '028222333',
            'address' => 'Address Q7',
            'status' => 'inactive',
        ]);

        $token = auth('api')->login($this->adminUser);

        // Test search
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/branches?search=Gym');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'CN02');

        // Test filter status
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/branches?status=inactive');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'CN02');
    }

    public function test_super_admin_can_update_branch(): void
    {
        $branch = Branch::create([
            'code' => 'CN01',
            'name' => 'Branch Q1',
            'phone' => '028111222',
            'address' => 'Address Q1',
            'status' => 'active',
        ]);

        $token = auth('api')->login($this->adminUser);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/v1/branches/' . $branch->id, [
                'code' => 'CN01-UPDATED',
                'name' => 'Branch Q1 Premium',
                'phone' => '028111999',
                'address' => 'New Address Q1',
                'status' => 'inactive',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.code', 'CN01-UPDATED')
            ->assertJsonPath('data.status', 'inactive');
    }

    public function test_super_admin_can_soft_delete_branch(): void
    {
        $branch = Branch::create([
            'code' => 'CN01',
            'name' => 'Branch Q1',
            'phone' => '028111222',
            'address' => 'Address Q1',
            'status' => 'active',
        ]);

        $token = auth('api')->login($this->adminUser);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson('/api/v1/branches/' . $branch->id);

        $response->assertStatus(200);

        $this->assertSoftDeleted('branches', [
            'id' => $branch->id,
        ]);
    }
}
