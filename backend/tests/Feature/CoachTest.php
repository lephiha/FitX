<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Branch;
use App\Models\CoachProfile;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CoachTest extends TestCase
{
    use RefreshDatabase;

    protected Branch $branchQ1;
    protected Branch $branchQ2;

    protected User $superAdmin;
    protected User $managerQ1;
    protected User $managerQ2;
    protected User $memberQ1;

    protected User $coachUserQ1;
    protected CoachProfile $coachProfileQ1;

    protected User $coachUserQ2;
    protected CoachProfile $coachProfileQ2;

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
        $this->memberQ1 = $this->createUserWithRole('member', 'Member Q1', 'member.q1@fitx.vn', '0905555555', $this->branchQ1->id);

        // 3. Create Coach Users & Profiles
        $this->coachUserQ1 = $this->createUserWithRole('coach', 'Coach Q1', 'coach.q1@fitx.vn', '0906666661', $this->branchQ1->id);
        $this->coachProfileQ1 = CoachProfile::create([
            'user_id' => $this->coachUserQ1->id,
            'employee_code' => 'EMP001',
            'specialties' => ['Yoga', 'Pilates'],
            'experience_years' => 5,
            'certifications' => ['Certified Yoga Trainer Level 2'],
            'bio' => 'Experienced Yoga instructor',
            'rating' => 4.80,
            'status' => 'active',
        ]);

        $this->coachUserQ2 = $this->createUserWithRole('coach', 'Coach Q2', 'coach.q2@fitx.vn', '0906666662', $this->branchQ2->id);
        $this->coachProfileQ2 = CoachProfile::create([
            'user_id' => $this->coachUserQ2->id,
            'employee_code' => 'EMP002',
            'specialties' => ['Cardio', 'Weightlifting'],
            'experience_years' => 8,
            'certifications' => ['IFBB Pro Card'],
            'bio' => 'Professional bodybuilder',
            'rating' => 4.95,
            'status' => 'inactive',
        ]);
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

    // --- GET /api/v1/coaches (List Coaches) ---

    public function test_any_authenticated_user_can_list_coaches(): void
    {
        // Member can read coach list
        $response = $this->withHeaders($this->getHeadersFor($this->memberQ1))
            ->getJson('/api/v1/coaches');

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['data', 'meta']);

        $data = $response->json('data');
        $this->assertCount(2, $data);
    }

    public function test_manager_can_only_list_coaches_in_their_own_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->getJson('/api/v1/coaches');

        $response->assertStatus(200);
        
        $data = $response->json('data');
        // Manager Q1 should only see Coach Q1
        $this->assertCount(1, $data);
        $this->assertEquals('EMP001', $data[0]['employee_code']);
    }

    public function test_list_coaches_filters_by_specialty_and_status(): void
    {
        // Filter by specialty
        $responseSpecialty = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->getJson('/api/v1/coaches?specialty=Yoga');

        $responseSpecialty->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.employee_code', 'EMP001');

        // Filter by status
        $responseStatus = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->getJson('/api/v1/coaches?status=inactive');

        $responseStatus->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.employee_code', 'EMP002');
    }

    public function test_list_coaches_searches_by_name_or_employee_code(): void
    {
        $responseSearch = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->getJson('/api/v1/coaches?search=Coach Q2');

        $responseSearch->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.employee_code', 'EMP002');
    }

    // --- GET /api/v1/coaches/{id} (View Coach Detail) ---

    public function test_member_can_view_coach_detail(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->memberQ1))
            ->getJson('/api/v1/coaches/' . $this->coachProfileQ1->id);

        $response->assertStatus(200)
            ->assertJsonPath('data.employee_code', 'EMP001');
    }

    public function test_manager_cannot_view_coach_detail_from_other_branch(): void
    {
        // Manager Q1 tries to view Coach Q2 (branch Q2)
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->getJson('/api/v1/coaches/' . $this->coachProfileQ2->id);

        $response->assertStatus(403);
    }

    // --- POST /api/v1/coaches (Create Coach) ---

    public function test_super_admin_can_create_coach(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->superAdmin))
            ->postJson('/api/v1/coaches', [
                'name' => 'New Coach',
                'email' => 'new.coach@fitx.vn',
                'phone' => '0909000111',
                'password' => 'password123',
                'branch_id' => $this->branchQ2->id,
                'employee_code' => 'EMP003',
                'specialties' => ['Zumba', 'Aerobics'],
                'experience_years' => 3,
                'certifications' => ['Zumba Level 1'],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.employee_code', 'EMP003');

        $this->assertDatabaseHas('users', [
            'email' => 'new.coach@fitx.vn',
            'role' => 'coach',
        ]);

        $this->assertDatabaseHas('coach_profiles', [
            'employee_code' => 'EMP003',
        ]);
    }

    public function test_manager_can_create_coach_in_own_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/coaches', [
                'name' => 'New Coach Q1',
                'email' => 'new.coach.q1@fitx.vn',
                'phone' => '0909000222',
                'password' => 'password123',
                'branch_id' => $this->branchQ1->id,
                'employee_code' => 'EMP004',
                'specialties' => ['Yoga'],
                'experience_years' => 2,
            ]);

        $response->assertStatus(201);
        
        $this->assertDatabaseHas('users', [
            'email' => 'new.coach.q1@fitx.vn',
            'branch_id' => $this->branchQ1->id,
        ]);
    }

    public function test_manager_cannot_create_coach_in_other_branch(): void
    {
        // Manager Q1 tries to create coach in Branch Q2
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/coaches', [
                'name' => 'New Coach Q2',
                'email' => 'new.coach.q2@fitx.vn',
                'phone' => '0909000333',
                'password' => 'password123',
                'branch_id' => $this->branchQ2->id,
                'employee_code' => 'EMP005',
            ]);

        $response->assertStatus(403);
    }

    // --- PUT /api/v1/coaches/{id} (Update Coach) ---

    public function test_manager_can_update_coach_in_own_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->putJson('/api/v1/coaches/' . $this->coachProfileQ1->id, [
                'name' => 'Coach Q1 Updated By Manager',
                'email' => 'coach.q1@fitx.vn',
                'phone' => '0906666661',
                'employee_code' => 'EMP001-UPDATED',
                'specialties' => ['Yoga', 'Power Yoga'],
                'experience_years' => 6,
                'status' => 'active',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.employee_code', 'EMP001-UPDATED')
            ->assertJsonPath('data.experience_years', 6);

        $this->assertDatabaseHas('users', [
            'name' => 'Coach Q1 Updated By Manager',
        ]);
    }

    public function test_manager_cannot_update_coach_in_other_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->putJson('/api/v1/coaches/' . $this->coachProfileQ2->id, [
                'name' => 'Coach Q2 Intrusion',
                'email' => 'coach.q2@fitx.vn',
                'phone' => '0906666662',
                'employee_code' => 'EMP002-HACKED',
                'status' => 'active',
            ]);

        $response->assertStatus(403);
    }

    // --- POST /api/v1/coaches/{id}/activate & deactivate ---

    public function test_manager_can_activate_and_deactivate_coach_in_own_branch(): void
    {
        // 1. Deactivate Q1
        $responseDeactivate = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/coaches/' . $this->coachProfileQ1->id . '/deactivate');

        $responseDeactivate->assertStatus(200)
            ->assertJsonPath('data.status', 'inactive');

        // 2. Activate Q1
        $responseActivate = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/coaches/' . $this->coachProfileQ1->id . '/activate');

        $responseActivate->assertStatus(200)
            ->assertJsonPath('data.status', 'active');
    }

    public function test_manager_cannot_activate_or_deactivate_coach_in_other_branch(): void
    {
        $response = $this->withHeaders($this->getHeadersFor($this->managerQ1))
            ->postJson('/api/v1/coaches/' . $this->coachProfileQ2->id . '/activate');

        $response->assertStatus(403);
    }
}
