<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Branch;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\CoachProfile;
use App\Models\CoachSchedule;
use App\Models\Booking;
use App\Enums\BookingStatus;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;
    protected User $managerQ1;
    protected User $managerQ2;
    protected User $coachQ1;
    protected User $coachQ2;
    protected User $memberUserQ1;
    protected User $memberUserQ2;

    protected Branch $branchQ1;
    protected Branch $branchQ2;

    protected Member $memberQ1;
    protected Member $memberQ2;

    protected MembershipPlan $planSessionQ1;
    protected MembershipPlan $planUnlimitedQ1;
    protected MembershipPlan $planQ2;

    protected Membership $membershipSessionQ1;
    protected Membership $membershipUnlimitedQ1;

    protected CoachProfile $coachProfileQ1;
    protected CoachProfile $coachProfileQ2;

    protected CoachSchedule $scheduleQ1Slot1;
    protected CoachSchedule $scheduleQ1Slot2;
    protected CoachSchedule $scheduleQ2Slot1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleAndPermissionSeeder::class);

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

        $adminRole = Role::where('name', 'super_admin')->first();
        $managerRole = Role::where('name', 'manager')->first();
        $coachRole = Role::where('name', 'coach')->first();
        $memberRole = Role::where('name', 'member')->first();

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

        // Member Users (for API authentications)
        $this->memberUserQ1 = User::create([
            'name' => 'Member User Q1',
            'email' => 'vipq1@fitx.vn',
            'phone' => '0911222333',
            'password' => 'password123',
            'role' => 'member',
            'status' => 'active',
            'branch_id' => $this->branchQ1->id,
        ]);
        if ($memberRole) $this->memberUserQ1->roles()->sync([$memberRole->id]);

        $this->memberUserQ2 = User::create([
            'name' => 'Member User Q2',
            'email' => 'vipq2@fitx.vn',
            'phone' => '0911222444',
            'password' => 'password123',
            'role' => 'member',
            'status' => 'active',
            'branch_id' => $this->branchQ2->id,
        ]);
        if ($memberRole) $this->memberUserQ2->roles()->sync([$memberRole->id]);

        $this->memberQ1 = Member::create([
            'id' => (string) Str::uuid(),
            'member_code' => 'MEMQ1',
            'full_name' => 'VIP Q1 Member',
            'phone' => '0911222333',
            'email' => 'vipq1@fitx.vn',
            'gender' => 'male',
            'date_of_birth' => '1995-05-15',
            'status' => 'active',
            'branch_id' => $this->branchQ1->id,
        ]);

        $this->memberQ2 = Member::create([
            'id' => (string) Str::uuid(),
            'member_code' => 'MEMQ2',
            'full_name' => 'VIP Q2 Member',
            'phone' => '0911222444',
            'email' => 'vipq2@fitx.vn',
            'gender' => 'female',
            'date_of_birth' => '1996-05-15',
            'status' => 'active',
            'branch_id' => $this->branchQ2->id,
        ]);

        $this->planSessionQ1 = MembershipPlan::create([
            'id' => (string) Str::uuid(),
            'branch_id' => $this->branchQ1->id,
            'name' => '10-Session Coached Plan',
            'duration_months' => 3,
            'sessions_count' => 10,
            'price' => 150.00,
            'status' => 'active',
        ]);

        $this->planUnlimitedQ1 = MembershipPlan::create([
            'id' => (string) Str::uuid(),
            'branch_id' => $this->branchQ1->id,
            'name' => 'Unlimited Yearly Plan',
            'duration_months' => 12,
            'sessions_count' => 0,
            'price' => 500.00,
            'status' => 'active',
        ]);

        $this->planQ2 = MembershipPlan::create([
            'id' => (string) Str::uuid(),
            'branch_id' => $this->branchQ2->id,
            'name' => 'Q2 Coached Plan',
            'duration_months' => 1,
            'sessions_count' => 5,
            'price' => 100.00,
            'status' => 'active',
        ]);

        $today = Carbon::today();

        // VIP Member Q1 Session-based Membership
        $this->membershipSessionQ1 = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-SESS-Q1',
            'member_id' => $this->memberQ1->id,
            'package_id' => $this->planSessionQ1->id,
            'coach_id' => $this->coachQ1->id,
            'price_paid' => 150.00,
            'remaining_sessions' => 5,
            'start_date' => $today->copy()->subDays(10)->toDateString(),
            'end_date' => $today->copy()->addMonths(2)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        // Coach Profiles
        $this->coachProfileQ1 = CoachProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $this->coachQ1->id,
            'employee_code' => 'COACH-Q1',
            'status' => 'active',
        ]);

        $this->coachProfileQ2 = CoachProfile::create([
            'id' => (string) Str::uuid(),
            'user_id' => $this->coachQ2->id,
            'employee_code' => 'COACH-Q2',
            'status' => 'active',
        ]);

        // Coach Schedules
        $this->scheduleQ1Slot1 = CoachSchedule::create([
            'id' => (string) Str::uuid(),
            'coach_profile_id' => $this->coachProfileQ1->id,
            'schedule_date' => $today->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        $this->scheduleQ1Slot2 = CoachSchedule::create([
            'id' => (string) Str::uuid(),
            'coach_profile_id' => $this->coachProfileQ1->id,
            'schedule_date' => $today->toDateString(),
            'start_time' => '10:00',
            'end_time' => '11:00',
        ]);

        $this->scheduleQ2Slot1 = CoachSchedule::create([
            'id' => (string) Str::uuid(),
            'coach_profile_id' => $this->coachProfileQ2->id,
            'schedule_date' => $today->toDateString(),
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);
    }

    public function test_manager_can_create_booking_in_branch_with_active_membership(): void
    {
        $token = auth('api')->login($this->managerQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'member_id' => $this->memberQ1->id,
                'coach_id' => $this->coachQ1->id,
                'coach_schedule_id' => $this->scheduleQ1Slot1->id,
                'notes' => 'First check-in session.',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.coach_snapshot.name', 'Coach Q1')
            ->assertJsonPath('data.member_snapshot.full_name', 'VIP Q1 Member')
            ->assertJsonPath('data.membership_snapshot.contract_number', 'MC-SESS-Q1');

        $this->assertDatabaseHas('bookings', [
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'status' => BookingStatus::PENDING->value,
        ]);
    }

    public function test_member_cannot_double_book_overlapping_schedules(): void
    {
        // 1. Create first booking
        Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::PENDING,
        ]);

        // 2. Try to book another overlapping slot (scheduleQ1Slot1 again or overlapping slot)
        $token = auth('api')->login($this->managerQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'member_id' => $this->memberQ1->id,
                'coach_id' => $this->coachQ1->id,
                'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['coach_schedule_id']);
    }

    public function test_coach_cannot_be_double_booked(): void
    {
        // Member 1 books Coach Q1 at Slot 1
        Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::CONFIRMED,
        ]);

        // Member 2 has active membership on Q1
        $memberQ1Two = Member::create([
            'id' => (string) Str::uuid(),
            'member_code' => 'MEMQ1B',
            'full_name' => 'VIP Q1 B Member',
            'phone' => '0911222334',
            'email' => 'vipq1b@fitx.vn',
            'gender' => 'male',
            'status' => 'active',
            'branch_id' => $this->branchQ1->id,
        ]);

        $membershipTwo = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-SESS-Q1-B',
            'member_id' => $memberQ1Two->id,
            'package_id' => $this->planSessionQ1->id,
            'coach_id' => $this->coachQ1->id,
            'price_paid' => 150.00,
            'remaining_sessions' => 5,
            'start_date' => Carbon::today()->subDays(1)->toDateString(),
            'end_date' => Carbon::today()->addDays(30)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        // Member 2 tries to book Coach Q1 at Slot 1
        $token = auth('api')->login($this->managerQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'member_id' => $memberQ1Two->id,
                'coach_id' => $this->coachQ1->id,
                'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['coach_schedule_id']);
    }

    public function test_booking_requires_active_membership(): void
    {
        // 1. Frozen Membership
        $this->membershipSessionQ1->update(['status' => 'frozen']);

        $token = auth('api')->login($this->managerQ1);

        $response1 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'member_id' => $this->memberQ1->id,
                'coach_id' => $this->coachQ1->id,
                'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            ]);

        $response1->assertStatus(422)
            ->assertJsonValidationErrors(['member_id']);

        // 2. Expired Membership
        $this->membershipSessionQ1->update([
            'status' => 'active',
            'end_date' => Carbon::yesterday()->toDateString(),
        ]);

        $response2 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/bookings', [
                'member_id' => $this->memberQ1->id,
                'coach_id' => $this->coachQ1->id,
                'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            ]);

        $response2->assertStatus(422)
            ->assertJsonValidationErrors(['member_id']);
    }

    public function test_session_based_memberships_decrement_on_checkin(): void
    {
        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::PENDING,
        ]);

        $token = auth('api')->login($this->coachQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/v1/bookings/{$booking->id}/checkin");

        $response->assertStatus(200);

        $this->membershipSessionQ1->refresh();
        $this->assertEquals(4, $this->membershipSessionQ1->remaining_sessions); // decremented from 5 to 4
    }

    public function test_unlimited_memberships_never_decrement_sessions(): void
    {
        $membershipUnlimited = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-UNLIM',
            'member_id' => $this->memberQ1->id,
            'package_id' => $this->planUnlimitedQ1->id,
            'coach_id' => $this->coachQ1->id,
            'price_paid' => 500.00,
            'remaining_sessions' => 0,
            'start_date' => Carbon::today()->subDays(5)->toDateString(),
            'end_date' => Carbon::today()->addDays(30)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $membershipUnlimited->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::PENDING,
        ]);

        $token = auth('api')->login($this->coachQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/v1/bookings/{$booking->id}/checkin");

        $response->assertStatus(200);

        $membershipUnlimited->refresh();
        $this->assertEquals(0, $membershipUnlimited->remaining_sessions); // stays 0
    }

    public function test_cancelled_bookings_restore_slot_availability(): void
    {
        // 1. Create a pending booking
        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::PENDING,
        ]);

        // 2. Member cancels booking
        $tokenMember = auth('api')->login($this->memberUserQ1);

        $responseCancel = $this->withHeader('Authorization', 'Bearer ' . $tokenMember)
            ->patchJson("/api/v1/bookings/{$booking->id}/cancel");

        $responseCancel->assertStatus(200);

        // 3. Member can now book the same slot again
        $responseRebook = $this->withHeader('Authorization', 'Bearer ' . $tokenMember)
            ->postJson('/api/v1/bookings', [
                'member_id' => $this->memberQ1->id,
                'coach_id' => $this->coachQ1->id,
                'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            ]);

        $responseRebook->assertStatus(201);
    }

    public function test_managers_are_branch_isolated(): void
    {
        // Q2 Manager tries to list or view Q1 bookings
        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::PENDING,
        ]);

        $tokenManagerQ2 = auth('api')->login($this->managerQ2);

        // Try to list bookings - should not see Q1 bookings
        $responseList = $this->withHeader('Authorization', 'Bearer ' . $tokenManagerQ2)
            ->getJson('/api/v1/bookings');

        $responseList->assertStatus(200)
            ->assertJsonCount(0, 'data');

        // Try to show booking - should fail (forbidden)
        $responseShow = $this->withHeader('Authorization', 'Bearer ' . $tokenManagerQ2)
            ->getJson("/api/v1/bookings/{$booking->id}");

        $responseShow->assertStatus(403);
    }

    public function test_coaches_only_access_their_own_bookings(): void
    {
        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::PENDING,
        ]);

        // Coach Q2 tries to view Coach Q1's booking
        $tokenCoachQ2 = auth('api')->login($this->coachQ2);

        $responseShow = $this->withHeader('Authorization', 'Bearer ' . $tokenCoachQ2)
            ->getJson("/api/v1/bookings/{$booking->id}");

        $responseShow->assertStatus(403);
    }

    public function test_cannot_transition_status_invalidly(): void
    {
        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::CANCELLED,
        ]);

        $token = auth('api')->login($this->coachQ1);

        // Checked-in to cancelled is invalid
        $responseCheckin = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/v1/bookings/{$booking->id}/checkin");

        $responseCheckin->assertStatus(422);
    }

    public function test_completed_bookings_cannot_be_deleted(): void
    {
        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::COMPLETED,
        ]);

        $token = auth('api')->login($this->managerQ1);

        $responseDelete = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson("/api/v1/bookings/{$booking->id}");

        $responseDelete->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Completed bookings cannot be deleted.');
    }

    public function test_members_only_access_their_own_bookings(): void
    {
        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::PENDING,
        ]);

        // Member Q2 tries to access Member Q1's booking
        $tokenMemberQ2 = auth('api')->login($this->memberUserQ2);

        $responseShow = $this->withHeader('Authorization', 'Bearer ' . $tokenMemberQ2)
            ->getJson("/api/v1/bookings/{$booking->id}");

        $responseShow->assertStatus(403);
    }

    public function test_cannot_complete_a_pending_booking(): void
    {
        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::PENDING,
        ]);

        $token = auth('api')->login($this->coachQ1);

        $responseComplete = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/v1/bookings/{$booking->id}/complete");

        $responseComplete->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Cannot complete a pending booking.');
    }

    public function test_cannot_confirm_a_completed_booking(): void
    {
        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::COMPLETED,
        ]);

        $token = auth('api')->login($this->coachQ1);

        $responseConfirm = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/v1/bookings/{$booking->id}/confirm");

        $responseConfirm->assertStatus(422)
            ->assertJsonPath('errors.status.0', 'Cannot confirm a completed booking.');
    }

    public function test_unauthorized_users_cannot_access_bookings(): void
    {
        $booking = Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $this->memberQ1->id,
            'coach_id' => $this->coachQ1->id,
            'coach_schedule_id' => $this->scheduleQ1Slot1->id,
            'membership_id' => $this->membershipSessionQ1->id,
            'booking_date' => Carbon::today()->toDateString(),
            'status' => BookingStatus::PENDING,
        ]);

        // No token provided should return 401
        $responseShow = $this->getJson("/api/v1/bookings/{$booking->id}");
        $responseShow->assertStatus(401);
    }
}
