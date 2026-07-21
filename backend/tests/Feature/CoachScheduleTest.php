<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\CoachProfile;
use App\Models\Branch;
use App\Models\CoachSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoachScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $coach;
    private CoachProfile $coachProfile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('db:seed', ['--class' => 'RoleAndPermissionSeeder']);

        $branch = Branch::create([
            'code' => 'BR01',
            'name' => 'Branch 01',
            'phone' => '0901234567',
            'address' => '123 Test Rd',
        ]);

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@fitx.vn',
            'phone' => '0901111222',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'status' => 'active',
        ]);

        $this->coach = User::create([
            'name' => 'Coach User',
            'email' => 'coach@fitx.vn',
            'phone' => '0901111333',
            'password' => bcrypt('password'),
            'role' => 'coach',
            'status' => 'active',
            'branch_id' => $branch->id,
        ]);

        $this->coachProfile = CoachProfile::create([
            'user_id' => $this->coach->id,
            'employee_code' => 'CO001',
            'specialties' => json_encode(['Fitness', 'Yoga']),
            'status' => 'active',
        ]);
    }

    public function test_coach_can_register_schedule_slots(): void
    {
        $response = $this->actingAs($this->coach, 'api')
            ->postJson("/api/v1/coaches/{$this->coachProfile->id}/schedules", [
                'schedules' => [
                    [
                        'schedule_date' => '2026-06-20',
                        'start_time' => '08:00',
                        'end_time' => '09:00',
                    ]
                ]
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('coach_schedules', [
            'coach_profile_id' => $this->coachProfile->id,
            'schedule_date' => '2026-06-20',
            'start_time' => '08:00',
            'end_time' => '09:00',
        ]);
    }

    public function test_can_retrieve_coach_available_slots(): void
    {
        CoachSchedule::create([
            'coach_profile_id' => $this->coachProfile->id,
            'schedule_date' => '2026-06-20',
            'start_time' => '08:00',
            'end_time' => '09:00',
        ]);

        $response = $this->actingAs($this->coach, 'api')
            ->getJson("/api/v1/coaches/{$this->coachProfile->id}/available-slots?date=2026-06-20");

        $response->assertStatus(200)
            ->assertJsonFragment(['start_time' => '08:00']);
    }

    public function test_coach_can_delete_schedule_slot(): void
    {
        $slot = CoachSchedule::create([
            'coach_profile_id' => $this->coachProfile->id,
            'schedule_date' => '2026-06-20',
            'start_time' => '08:00',
            'end_time' => '09:00',
        ]);

        $response = $this->actingAs($this->coach, 'api')
            ->deleteJson("/api/v1/coaches/{$this->coachProfile->id}/schedules/{$slot->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('coach_schedules', [
            'id' => $slot->id,
        ]);
    }
}
