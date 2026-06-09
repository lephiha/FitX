<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Branch;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchQ1;
    protected Branch $branchQ2;

    protected User $superAdmin;
    protected User $managerQ1;
    protected User $managerQ2;
    protected User $coachQ1;
    protected User $memberQ1;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed roles & permissions
        $this->seed(RoleAndPermissionSeeder::class);

        // 1. Create Branches
        $this->branchQ1 = Branch::create([
            'code' => 'BQ1',
            'name' => 'Chi nhánh Quận 1',
            'phone' => '0281111111',
            'address' => 'District 1, HCMC',
            'status' => 'active',
        ]);

        $this->branchQ2 = Branch::create([
            'code' => 'BQ2',
            'name' => 'Chi nhánh Quận 7',
            'phone' => '0287777777',
            'address' => 'District 7, HCMC',
            'status' => 'active',
        ]);

        // 2. Create Users
        $this->superAdmin = $this->createUserWithRole('super_admin', 'Super Admin', 'admin@fitx.vn', '0901111111', null);
        $this->managerQ1 = $this->createUserWithRole('manager', 'Manager Q1', 'manager.q1@fitx.vn', '0902222222', $this->branchQ1->id);
        $this->managerQ2 = $this->createUserWithRole('manager', 'Manager Q2', 'manager.q2@fitx.vn', '0903333333', $this->branchQ2->id);
        $this->coachQ1 = $this->createUserWithRole('coach', 'Coach Q1', 'coach.q1@fitx.vn', '0904444444', $this->branchQ1->id);
        $this->memberQ1 = $this->createUserWithRole('member', 'Member Q1', 'member.q1@fitx.vn', '0905555555', $this->branchQ1->id);
    }

    private function createUserWithRole(string $roleName, string $name, string $email, string $phone, ?string $branchId): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'password' => Hash::make('password123'),
            'role' => $roleName,
            'status' => 'active',
            'branch_id' => $branchId,
        ]);

        $role = Role::where('name', $roleName)->first();
        if ($role) {
            $user->roles()->sync([$role->id]);
        }

        return $user;
    }

    /**
     * Get authorization headers for a user, resetting auth guard to prevent state leaks.
     */
    private function getHeadersFor(User $user): array
    {
        auth('api')->forgetUser();
        $token = auth('api')->login($user);
        return [
            'Authorization' => 'Bearer ' . $token,
        ];
    }

    // --- GET /api/v1/users (List Users) ---

    public function test_super_admin_can_list_all_users_across_all_branches(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->getJson('/api/v1/users');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data', 'meta']);

        $data = $response->json('data');
        $emails = collect($data)->pluck('email')->toArray();

        $this->assertContains('admin@fitx.vn', $emails);
        $this->assertContains('manager.q1@fitx.vn', $emails);
        $this->assertContains('manager.q2@fitx.vn', $emails);
    }

    public function test_manager_can_only_list_users_in_their_own_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->getJson('/api/v1/users');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $emails = collect($data)->pluck('email')->toArray();

        $this->assertContains('manager.q1@fitx.vn', $emails);
        $this->assertContains('coach.q1@fitx.vn', $emails);
        $this->assertContains('member.q1@fitx.vn', $emails);

        $this->assertNotContains('manager.q2@fitx.vn', $emails);
        $this->assertNotContains('admin@fitx.vn', $emails);
    }

    public function test_user_list_filters_by_role_and_search(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->getJson('/api/v1/users?role=coach');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'coach.q1@fitx.vn');

        $responseSearch = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->getJson('/api/v1/users?search=Manager Q2');

        $responseSearch->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.email', 'manager.q2@fitx.vn');
    }

    // --- POST /api/v1/users (Create User) ---

    public function test_super_admin_can_create_user_in_any_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->postJson('/api/v1/users', [
                'name' => 'New Coach',
                'email' => 'new.coach@fitx.vn',
                'phone' => '0909999111',
                'password' => 'password123',
                'role' => 'coach',
                'branch_id' => $this->branchQ2->id,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.email', 'new.coach@fitx.vn')
            ->assertJsonPath('data.branch_id', $this->branchQ2->id);

        $this->assertDatabaseHas('users', [
            'email' => 'new.coach@fitx.vn',
            'branch_id' => $this->branchQ2->id,
        ]);
    }

    public function test_manager_can_create_user_in_their_own_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/users', [
                'name' => 'New Coach Q1',
                'email' => 'new.coach.q1@fitx.vn',
                'phone' => '0909999222',
                'password' => 'password123',
                'role' => 'coach',
                'branch_id' => $this->branchQ1->id,
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', [
            'email' => 'new.coach.q1@fitx.vn',
            'branch_id' => $this->branchQ1->id,
        ]);
    }

    public function test_manager_cannot_create_user_in_another_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/users', [
                'name' => 'Intruder Coach',
                'email' => 'intruder.coach@fitx.vn',
                'phone' => '0909999333',
                'password' => 'password123',
                'role' => 'coach',
                'branch_id' => $this->branchQ2->id,
            ]);

        $response->assertStatus(403);
    }

    // --- GET /api/v1/users/{id} (View User) ---

    public function test_super_admin_can_view_any_user(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->getJson('/api/v1/users/' . $this->managerQ2->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.email', 'manager.q2@fitx.vn');
    }

    public function test_manager_can_view_user_in_own_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->getJson('/api/v1/users/' . $this->coachQ1->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.email', 'coach.q1@fitx.vn');
    }

    public function test_manager_cannot_view_user_in_other_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->getJson('/api/v1/users/' . $this->managerQ2->id);

        $response->assertStatus(403);
    }

    // --- PUT /api/v1/users/{id} (Update User) ---

    public function test_super_admin_can_update_any_user(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->putJson('/api/v1/users/' . $this->coachQ1->id, [
                'name' => 'Coach Q1 Updated',
                'email' => 'coach.q1.new@fitx.vn',
                'phone' => '0904444444',
                'role' => 'coach',
                'status' => 'active',
                'branch_id' => $this->branchQ1->id,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Coach Q1 Updated')
            ->assertJsonPath('data.email', 'coach.q1.new@fitx.vn');
    }

    public function test_manager_can_update_user_in_own_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->putJson('/api/v1/users/' . $this->coachQ1->id, [
                'name' => 'Coach Q1 Updated by Manager',
                'email' => 'coach.q1@fitx.vn',
                'phone' => '0904444444',
                'role' => 'coach',
                'status' => 'active',
                'branch_id' => $this->branchQ1->id,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.name', 'Coach Q1 Updated by Manager');
    }

    public function test_manager_cannot_update_user_in_other_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->putJson('/api/v1/users/' . $this->managerQ2->id, [
                'name' => 'Manager Q2 Updated',
                'email' => 'manager.q2@fitx.vn',
                'phone' => '0903333333',
                'role' => 'manager',
                'status' => 'active',
                'branch_id' => $this->branchQ2->id,
            ]);

        $response->assertStatus(403);
    }

    // --- POST /api/v1/users/{id}/activate & deactivate ---

    public function test_manager_can_activate_and_deactivate_users_in_own_branch(): void
    {
        // 1. Deactivate
        $responseDeactivate = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/users/' . $this->coachQ1->id . '/deactivate');

        $responseDeactivate->assertStatus(200)
            ->assertJsonPath('data.status', 'suspended');

        // 2. Activate
        $responseActivate = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/users/' . $this->coachQ1->id . '/activate');

        $responseActivate->assertStatus(200)
            ->assertJsonPath('data.status', 'active');
    }

    public function test_manager_cannot_activate_or_deactivate_users_in_other_branches(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/users/' . $this->managerQ2->id . '/deactivate');

        $response->assertStatus(403);
    }

    // --- POST /api/v1/users/{id}/reset-password ---

    public function test_manager_can_reset_password_for_user_in_own_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/users/' . $this->coachQ1->id . '/reset-password', [
                'password' => 'newpassword123',
            ]);

        $response->assertStatus(200);
    }

    // --- POST /api/v1/users/{id}/assign-role ---

    public function test_manager_can_assign_role_to_user_in_own_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/users/' . $this->coachQ1->id . '/assign-role', [
                'role' => 'member',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.role', 'member');
    }

    // --- POST /api/v1/users/{id}/assign-branch ---

    public function test_super_admin_can_assign_branch_to_user(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->postJson('/api/v1/users/' . $this->coachQ1->id . '/assign-branch', [
                'branch_id' => $this->branchQ2->id,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.branch_id', $this->branchQ2->id);
    }

    public function test_manager_cannot_assign_branch_to_user(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/users/' . $this->coachQ1->id . '/assign-branch', [
                'branch_id' => $this->branchQ2->id,
            ]);

        $response->assertStatus(403);
    }

    // --- DELETE /api/v1/users/{id} (Delete User) ---

    public function test_manager_can_delete_user_in_own_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->deleteJson('/api/v1/users/' . $this->coachQ1->id);

        $response->assertStatus(200);
        $this->assertSoftDeleted('users', [
            'id' => $this->coachQ1->id,
        ]);
    }

    public function test_manager_cannot_delete_user_in_other_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->deleteJson('/api/v1/users/' . $this->managerQ2->id);

        $response->assertStatus(403);
    }

    public function test_member_cannot_perform_any_user_management(): void
    {
        $responseList = $this->withHeaders($this->getHeadersFor($this->memberQ1))
            ->getJson('/api/v1/users');

        $responseList->assertStatus(403);

        $responseCreate = $this->withHeaders($this->getHeadersFor($this->memberQ1))
            ->postJson('/api/v1/users', [
                'name' => 'Sneaky Coach',
                'email' => 'sneaky@fitx.vn',
                'phone' => '0909999000',
                'password' => 'password123',
                'role' => 'coach',
            ]);

        $responseCreate->assertStatus(403);
    }
}
