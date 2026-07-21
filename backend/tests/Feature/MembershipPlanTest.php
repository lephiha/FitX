<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Branch;
use App\Models\MembershipPlan;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MembershipPlanTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $managerQ1;
    protected User $managerQ2;
    protected User $coachQ1;
    protected User $memberUser;

    protected Branch $branchQ1;
    protected Branch $branchQ2;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles & permissions
        $this->seed(RoleAndPermissionSeeder::class);

        // Create branches
        $this->branchQ1 = Branch::create([
            'code' => 'BQ1',
            'name' => 'Branch District 1',
            'phone' => '0281111111',
            'address' => 'District 1, HCMC',
            'status' => 'active',
        ]);

        $this->branchQ2 = Branch::create([
            'code' => 'BQ2',
            'name' => 'Branch District 2',
            'phone' => '0282222222',
            'address' => 'District 2, HCMC',
            'status' => 'active',
        ]);

        // Roles lookup
        $adminRole = Role::where('name', 'super_admin')->first();
        $managerRole = Role::where('name', 'manager')->first();
        $coachRole = Role::where('name', 'coach')->first();
        $memberRole = Role::where('name', 'member')->first();

        // Create users
        $this->superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'admin@fitx.vn',
            'phone' => '0900000001',
            'password' => 'password123',
            'role' => 'super_admin',
            'status' => 'active',
        ]);
        if ($adminRole) $this->superAdmin->roles()->sync([$adminRole->id]);

        $this->managerQ1 = User::create([
            'name' => 'Manager Q1',
            'email' => 'manager.q1@fitx.vn',
            'phone' => '0900000002',
            'password' => 'password123',
            'role' => 'manager',
            'status' => 'active',
            'branch_id' => $this->branchQ1->id,
        ]);
        if ($managerRole) $this->managerQ1->roles()->sync([$managerRole->id]);

        $this->managerQ2 = User::create([
            'name' => 'Manager Q2',
            'email' => 'manager.q2@fitx.vn',
            'phone' => '0900000003',
            'password' => 'password123',
            'role' => 'manager',
            'status' => 'active',
            'branch_id' => $this->branchQ2->id,
        ]);
        if ($managerRole) $this->managerQ2->roles()->sync([$managerRole->id]);

        $this->coachQ1 = User::create([
            'name' => 'Coach Q1',
            'email' => 'coach.q1@fitx.vn',
            'phone' => '0900000004',
            'password' => 'password123',
            'role' => 'coach',
            'status' => 'active',
            'branch_id' => $this->branchQ1->id,
        ]);
        if ($coachRole) $this->coachQ1->roles()->sync([$coachRole->id]);

        $this->memberUser = User::create([
            'name' => 'Member User',
            'email' => 'member.q1@fitx.vn',
            'phone' => '0900000005',
            'password' => 'password123',
            'role' => 'member',
            'status' => 'active',
            'branch_id' => $this->branchQ1->id,
        ]);
        if ($memberRole) $this->memberUser->roles()->sync([$memberRole->id]);
    }

    public function test_super_admin_can_create_membership_plan(): void
    {
        $token = auth('api')->login($this->superAdmin);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/packages', [
                'branch_id' => $this->branchQ1->id,
                'name' => 'VIP Gold Plan',
                'description' => 'VIP membership description.',
                'duration_months' => 12,
                'sessions_count' => 50,
                'price' => 399.99,
                'status' => 'active',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'VIP Gold Plan')
            ->assertJsonPath('data.price', '399.99');

        $this->assertDatabaseHas('membership_packages', [
            'name' => 'VIP Gold Plan',
            'price' => 399.99,
        ]);
    }

    public function test_manager_can_only_create_plan_for_own_branch(): void
    {
        $token = auth('api')->login($this->managerQ1);

        // 1. Success on own branch
        $response1 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/packages', [
                'branch_id' => $this->branchQ1->id,
                'name' => 'District 1 Special Plan',
                'duration_months' => 3,
                'sessions_count' => 0,
                'price' => 99.00,
                'status' => 'active',
            ]);
        $response1->assertStatus(201);

        // 2. Forbidden on other branch
        $response2 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/packages', [
                'branch_id' => $this->branchQ2->id,
                'name' => 'District 2 Hacker Plan',
                'duration_months' => 3,
                'sessions_count' => 0,
                'price' => 99.00,
                'status' => 'active',
            ]);
        $response2->assertStatus(403);
    }

    public function test_coach_and_member_cannot_create_plan(): void
    {
        // Coach
        $tokenCoach = auth('api')->login($this->coachQ1);
        $responseCoach = $this->withHeader('Authorization', 'Bearer ' . $tokenCoach)
            ->postJson('/api/v1/packages', [
                'branch_id' => $this->branchQ1->id,
                'name' => 'Coach Denied Plan',
                'duration_months' => 1,
                'sessions_count' => 0,
                'price' => 10.00,
                'status' => 'active',
            ]);
        $responseCoach->assertStatus(403);

        // Member
        $tokenMember = auth('api')->login($this->memberUser);
        $responseMember = $this->withHeader('Authorization', 'Bearer ' . $tokenMember)
            ->postJson('/api/v1/packages', [
                'branch_id' => $this->branchQ1->id,
                'name' => 'Member Denied Plan',
                'duration_months' => 1,
                'sessions_count' => 0,
                'price' => 10.00,
                'status' => 'active',
            ]);
        $responseMember->assertStatus(403);
    }

    public function test_list_plans_branch_isolation_for_manager(): void
    {
        MembershipPlan::create([
            'id' => (string) Str::uuid(),
            'branch_id' => $this->branchQ1->id,
            'name' => 'D1 Plan',
            'duration_months' => 1,
            'sessions_count' => 0,
            'price' => 20.00,
            'status' => 'active',
        ]);

        MembershipPlan::create([
            'id' => (string) Str::uuid(),
            'branch_id' => $this->branchQ2->id,
            'name' => 'D2 Plan',
            'duration_months' => 1,
            'sessions_count' => 0,
            'price' => 25.00,
            'status' => 'active',
        ]);

        // 1. Super Admin sees all plans
        $tokenAdmin = auth('api')->login($this->superAdmin);
        $responseAdmin = $this->withHeader('Authorization', 'Bearer ' . $tokenAdmin)
            ->getJson('/api/v1/packages');
        $responseAdmin->assertStatus(200)->assertJsonCount(2, 'data');

        // 2. Manager Q1 sees only Q1 plans
        $tokenManagerQ1 = auth('api')->login($this->managerQ1);
        $responseManager = $this->withHeader('Authorization', 'Bearer ' . $tokenManagerQ1)
            ->getJson('/api/v1/packages');
        $responseManager->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'D1 Plan');
    }

    public function test_manager_can_update_and_delete_plan_in_branch(): void
    {
        $plan = MembershipPlan::create([
            'id' => (string) Str::uuid(),
            'branch_id' => $this->branchQ1->id,
            'name' => 'Change Me',
            'duration_months' => 1,
            'sessions_count' => 0,
            'price' => 20.00,
            'status' => 'active',
        ]);

        $token = auth('api')->login($this->managerQ1);

        // Update
        $responseUpdate = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/v1/packages/' . $plan->id, [
                'branch_id' => $this->branchQ1->id,
                'name' => 'Changed Plan Name',
                'duration_months' => 2,
                'sessions_count' => 5,
                'price' => 50.00,
                'status' => 'active',
            ]);
        $responseUpdate->assertStatus(200)
            ->assertJsonPath('data.name', 'Changed Plan Name');

        // Delete
        $responseDelete = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson('/api/v1/packages/' . $plan->id);
        $responseDelete->assertStatus(200);

        $this->assertSoftDeleted('membership_packages', [
            'id' => $plan->id,
        ]);
    }
}
