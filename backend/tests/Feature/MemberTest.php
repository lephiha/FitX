<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Branch;
use App\Models\Member;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MemberTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $managerQ1;
    protected User $managerQ2;
    protected User $coachQ1;
    protected User $coachQ2;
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

        $this->coachQ2 = User::create([
            'name' => 'Coach Q2',
            'email' => 'coach.q2@fitx.vn',
            'phone' => '0900000005',
            'password' => 'password123',
            'role' => 'coach',
            'status' => 'active',
            'branch_id' => $this->branchQ2->id,
        ]);
        if ($coachRole) $this->coachQ2->roles()->sync([$coachRole->id]);

        $this->memberUser = User::create([
            'name' => 'Member User',
            'email' => 'member.q1@fitx.vn',
            'phone' => '0900000006',
            'password' => 'password123',
            'role' => 'member',
            'status' => 'active',
            'branch_id' => $this->branchQ1->id,
        ]);
        if ($memberRole) $this->memberUser->roles()->sync([$memberRole->id]);
    }

    public function test_super_admin_can_create_member_and_assign_coach(): void
    {
        $token = auth('api')->login($this->superAdmin);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/members', [
                'member_code' => 'MEM001',
                'full_name' => 'Nguyen Xuan Phuc',
                'phone' => '0912345678',
                'email' => 'member1@gmail.com',
                'gender' => 'male',
                'date_of_birth' => '1995-10-10',
                'branch_id' => $this->branchQ1->id,
                'assigned_coach_id' => $this->coachQ1->id,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.member_code', 'MEM001')
            ->assertJsonPath('data.assigned_coach_id', $this->coachQ1->id);

        $this->assertDatabaseHas('members', [
            'member_code' => 'MEM001',
            'full_name' => 'Nguyen Xuan Phuc',
        ]);
    }

    public function test_manager_can_only_create_member_for_their_own_branch(): void
    {
        $token = auth('api')->login($this->managerQ1);

        // 1. Trying to create in their own branch is fine
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/members', [
                'member_code' => 'MEM001',
                'full_name' => 'My Branch Member',
                'phone' => '0912345678',
                'branch_id' => $this->branchQ1->id,
            ]);

        $response->assertStatus(201);

        // 2. Trying to create in a different branch gets blocked or overridden by middleware / service
        $response2 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/members', [
                'member_code' => 'MEM002',
                'full_name' => 'Other Branch Member',
                'phone' => '0912345679',
                'branch_id' => $this->branchQ2->id, // Passing branch Q2
            ]);

        // BranchIsolationMiddleware blocks branch_id mismatch in payload for manager
        $response2->assertStatus(403);
    }

    public function test_coach_and_member_cannot_create_member(): void
    {
        // Coach
        $tokenCoach = auth('api')->login($this->coachQ1);
        $responseCoach = $this->withHeader('Authorization', 'Bearer ' . $tokenCoach)
            ->postJson('/api/v1/members', [
                'member_code' => 'MEM001',
                'full_name' => 'Coach Member',
                'phone' => '0912345678',
                'branch_id' => $this->branchQ1->id,
            ]);
        $responseCoach->assertStatus(403);

        // Member
        $tokenMember = auth('api')->login($this->memberUser);
        $responseMember = $this->withHeader('Authorization', 'Bearer ' . $tokenMember)
            ->postJson('/api/v1/members', [
                'member_code' => 'MEM001',
                'full_name' => 'Member Member',
                'phone' => '0912345678',
                'branch_id' => $this->branchQ1->id,
            ]);
        $responseMember->assertStatus(403);
    }

    public function test_list_members_isolation_for_manager_and_coach(): void
    {
        // Member in Q1 assigned to Coach Q1
        $member1 = Member::create([
            'member_code' => 'MEM001',
            'full_name' => 'Member Q1 Coach Q1',
            'phone' => '0911111111',
            'branch_id' => $this->branchQ1->id,
            'assigned_coach_id' => $this->coachQ1->id,
            'status' => 'active',
        ]);

        // Member in Q1 with no Coach
        $member2 = Member::create([
            'member_code' => 'MEM002',
            'full_name' => 'Member Q1 No Coach',
            'phone' => '0922222222',
            'branch_id' => $this->branchQ1->id,
            'assigned_coach_id' => null,
            'status' => 'active',
        ]);

        // Member in Q2 assigned to Coach Q2
        $member3 = Member::create([
            'member_code' => 'MEM003',
            'full_name' => 'Member Q2 Coach Q2',
            'phone' => '0933333333',
            'branch_id' => $this->branchQ2->id,
            'assigned_coach_id' => $this->coachQ2->id,
            'status' => 'inactive',
        ]);

        // 1. Super Admin sees all members
        $tokenAdmin = auth('api')->login($this->superAdmin);
        $responseAdmin = $this->withHeader('Authorization', 'Bearer ' . $tokenAdmin)
            ->getJson('/api/v1/members');
        $responseAdmin->assertStatus(200)->assertJsonCount(3, 'data');

        // 2. Manager Q1 sees only Q1 members
        $tokenManagerQ1 = auth('api')->login($this->managerQ1);
        $responseManager = $this->withHeader('Authorization', 'Bearer ' . $tokenManagerQ1)
            ->getJson('/api/v1/members');
        $responseManager->assertStatus(200)->assertJsonCount(2, 'data');

        // 3. Coach Q1 sees only members assigned to them
        $tokenCoachQ1 = auth('api')->login($this->coachQ1);
        $responseCoach = $this->withHeader('Authorization', 'Bearer ' . $tokenCoachQ1)
            ->getJson('/api/v1/members');
        $responseCoach->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $member1->id);
    }

    public function test_view_member_detail_isolation(): void
    {
        $memberQ1 = Member::create([
            'member_code' => 'MEM001',
            'full_name' => 'Member Q1 Coach Q1',
            'phone' => '0911111111',
            'branch_id' => $this->branchQ1->id,
            'assigned_coach_id' => $this->coachQ1->id,
            'status' => 'active',
        ]);

        $memberQ2 = Member::create([
            'member_code' => 'MEM002',
            'full_name' => 'Member Q2 Coach Q2',
            'phone' => '0922222222',
            'branch_id' => $this->branchQ2->id,
            'assigned_coach_id' => $this->coachQ2->id,
            'status' => 'active',
        ]);

        // 1. Manager Q1 can view Member Q1
        $tokenManagerQ1 = auth('api')->login($this->managerQ1);
        $response1 = $this->withHeader('Authorization', 'Bearer ' . $tokenManagerQ1)
            ->getJson('/api/v1/members/' . $memberQ1->id);
        $response1->assertStatus(200);

        // 2. Manager Q1 cannot view Member Q2 (BranchIsolationMiddleware blocks)
        $response2 = $this->withHeader('Authorization', 'Bearer ' . $tokenManagerQ1)
            ->getJson('/api/v1/members/' . $memberQ2->id);
        $response2->assertStatus(403);

        // 3. Coach Q1 can view Member Q1
        $tokenCoachQ1 = auth('api')->login($this->coachQ1);
        $response3 = $this->withHeader('Authorization', 'Bearer ' . $tokenCoachQ1)
            ->getJson('/api/v1/members/' . $memberQ1->id);
        $response3->assertStatus(200);

        // 4. Coach Q1 cannot view Member Q2 (Policy blocks)
        $response4 = $this->withHeader('Authorization', 'Bearer ' . $tokenCoachQ1)
            ->getJson('/api/v1/members/' . $memberQ2->id);
        $response4->assertStatus(403);
    }

    public function test_manager_can_update_member_and_assign_coach_in_branch(): void
    {
        $member = Member::create([
            'member_code' => 'MEM001',
            'full_name' => 'Old Name',
            'phone' => '0911111111',
            'branch_id' => $this->branchQ1->id,
            'status' => 'active',
        ]);

        $token = auth('api')->login($this->managerQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/v1/members/' . $member->id, [
                'member_code' => 'MEM001-UPD',
                'full_name' => 'New Name',
                'phone' => '0988888888',
                'status' => 'inactive',
                'branch_id' => $this->branchQ1->id,
                'assigned_coach_id' => $this->coachQ1->id,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.full_name', 'New Name')
            ->assertJsonPath('data.status', 'inactive')
            ->assertJsonPath('data.assigned_coach_id', $this->coachQ1->id);
    }

    public function test_soft_delete_member(): void
    {
        $member = Member::create([
            'member_code' => 'MEM001',
            'full_name' => 'To Be Deleted',
            'phone' => '0911111111',
            'branch_id' => $this->branchQ1->id,
            'status' => 'active',
        ]);

        $token = auth('api')->login($this->managerQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson('/api/v1/members/' . $member->id);

        $response->assertStatus(200);

        $this->assertSoftDeleted('members', [
            'id' => $member->id,
        ]);
    }
}
