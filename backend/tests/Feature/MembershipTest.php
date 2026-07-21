<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\Role;
use App\Models\Branch;
use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\PackagePause;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Tests\TestCase;

class MembershipTest extends TestCase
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

    protected Member $memberQ1;
    protected Member $memberQ2;

    protected MembershipPlan $planQ1;
    protected MembershipPlan $planQ2;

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

        $this->planQ1 = MembershipPlan::create([
            'id' => (string) Str::uuid(),
            'branch_id' => $this->branchQ1->id,
            'name' => 'Basic Monthly Plan Q1',
            'duration_months' => 1,
            'sessions_count' => 0,
            'price' => 29.99,
            'status' => 'active',
        ]);

        $this->planQ2 = MembershipPlan::create([
            'id' => (string) Str::uuid(),
            'branch_id' => $this->branchQ2->id,
            'name' => 'Basic Monthly Plan Q2',
            'duration_months' => 1,
            'sessions_count' => 0,
            'price' => 35.00,
            'status' => 'active',
        ]);
    }

    public function test_super_admin_can_create_membership_contract(): void
    {
        $token = auth('api')->login($this->superAdmin);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->memberQ1->id,
                'package_id' => $this->planQ1->id,
                'coach_id' => $this->coachQ1->id,
                'price_paid' => 25.00,
                'start_date' => '2026-06-20',
                'payment_status' => 'paid',
                'notes' => 'Discount applied by admin',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.price_paid', '25.00')
            ->assertJsonPath('data.coach_id', $this->coachQ1->id)
            ->assertJsonPath('data.start_date', '2026-06-20')
            ->assertJsonPath('data.end_date', '2026-07-20');

        $this->assertDatabaseHas('member_packages', [
            'member_id' => $this->memberQ1->id,
            'package_id' => $this->planQ1->id,
            'coach_id' => $this->coachQ1->id,
            'price_paid' => 25.00,
            'status' => 'active',
        ]);
    }

    public function test_manager_can_create_membership_only_in_own_branch(): void
    {
        $token = auth('api')->login($this->managerQ1);

        // 1. In own branch (Q1 member) - should succeed
        $response1 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->memberQ1->id,
                'package_id' => $this->planQ1->id,
                'price_paid' => 29.99,
                'start_date' => '2026-06-20',
                'payment_status' => 'paid',
            ]);

        $response1->assertStatus(201);

        // 2. In other branch (Q2 member) - should fail because manager is from Q1
        $response2 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->memberQ2->id,
                'package_id' => $this->planQ2->id,
                'price_paid' => 35.00,
                'start_date' => '2026-06-20',
                'payment_status' => 'paid',
            ]);

        $response2->assertStatus(422); // Validation error (branch isolation checked in service)
    }

    public function test_list_memberships_branch_isolation_and_coach_filtering(): void
    {
        $m1 = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-1',
            'member_id' => $this->memberQ1->id,
            'package_id' => $this->planQ1->id,
            'coach_id' => $this->coachQ1->id,
            'price_paid' => 29.99,
            'remaining_sessions' => 0,
            'start_date' => '2026-06-01',
            'end_date' => '2026-07-01',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $m2 = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-2',
            'member_id' => $this->memberQ2->id,
            'package_id' => $this->planQ2->id,
            'coach_id' => $this->coachQ2->id,
            'price_paid' => 35.00,
            'remaining_sessions' => 0,
            'start_date' => '2026-06-01',
            'end_date' => '2026-07-01',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        // Manager Q1 sees only Q1 membership
        $tokenManager = auth('api')->login($this->managerQ1);
        $responseManager = $this->withHeader('Authorization', 'Bearer ' . $tokenManager)
            ->getJson('/api/v1/memberships');

        $responseManager->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $m1->id);

        // Filter by coach_id
        $tokenAdmin = auth('api')->login($this->superAdmin);
        $responseCoachFilter = $this->withHeader('Authorization', 'Bearer ' . $tokenAdmin)
            ->getJson('/api/v1/memberships?coach_id=' . $this->coachQ2->id);

        $responseCoachFilter->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $m2->id);
    }

    public function test_manager_can_update_membership_details(): void
    {
        $membership = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-UPDATE',
            'member_id' => $this->memberQ1->id,
            'package_id' => $this->planQ1->id,
            'coach_id' => null,
            'price_paid' => 29.99,
            'remaining_sessions' => 0,
            'start_date' => '2026-06-01',
            'end_date' => '2026-07-01',
            'status' => 'active',
            'payment_status' => 'pending',
        ]);

        $token = auth('api')->login($this->managerQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/v1/memberships/' . $membership->id, [
                'coach_id' => $this->coachQ1->id,
                'payment_status' => 'paid',
                'notes' => 'Paid in cash today',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.coach_id', $this->coachQ1->id)
            ->assertJsonPath('data.notes', 'Paid in cash today');

        $this->assertDatabaseHas('member_packages', [
            'id' => $membership->id,
            'coach_id' => $this->coachQ1->id,
            'payment_status' => 'paid',
            'notes' => 'Paid in cash today',
        ]);
    }

    public function test_manager_can_renew_membership_consecutively(): void
    {
        $membership = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-RENEW',
            'member_id' => $this->memberQ1->id,
            'package_id' => $this->planQ1->id,
            'price_paid' => 29.99,
            'remaining_sessions' => 0,
            'start_date' => Carbon::today()->subDays(10)->toDateString(),
            'end_date' => Carbon::today()->addDays(20)->toDateString(), // active and ending in future
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $token = auth('api')->login($this->managerQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/memberships/{$membership->id}/renew", [
                'package_id' => $this->planQ1->id,
                'price_paid' => 29.99,
                'payment_status' => 'paid',
            ]);

        $response->assertStatus(200);

        $renewedStartDate = Carbon::parse($membership->end_date)->addDay()->toDateString();
        $renewedEndDate = Carbon::parse($renewedStartDate)->addMonths(1)->toDateString();

        $response->assertJsonPath('data.start_date', $renewedStartDate)
            ->assertJsonPath('data.end_date', $renewedEndDate)
            ->assertJsonPath('data.status', 'active');

        $renewed = Membership::where('member_id', $this->memberQ1->id)
            ->where('id', '!=', $membership->id)
            ->first();
        $this->assertNotNull($renewed);
        $this->assertEquals($renewedStartDate, Carbon::parse($renewed->start_date)->format('Y-m-d'));
        $this->assertEquals($renewedEndDate, Carbon::parse($renewed->end_date)->format('Y-m-d'));
    }

    public function test_freeze_and_unfreeze_extends_membership_expiration(): void
    {
        $membership = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-FREEZE',
            'member_id' => $this->memberQ1->id,
            'package_id' => $this->planQ1->id,
            'price_paid' => 29.99,
            'remaining_sessions' => 0,
            'start_date' => Carbon::today()->subDays(5)->toDateString(),
            'end_date' => Carbon::today()->addDays(25)->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $token = auth('api')->login($this->managerQ1);

        // 1. Freeze
        $responseFreeze = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/memberships/{$membership->id}/freeze", [
                'reason' => 'Medical recovery',
            ]);

        $responseFreeze->assertStatus(200)
            ->assertJsonPath('data.status', 'frozen');

        $this->assertDatabaseHas('member_packages', [
            'id' => $membership->id,
            'status' => 'frozen',
        ]);

        $pauseRecord = PackagePause::where('member_package_id', $membership->id)->first();
        $this->assertNotNull($pauseRecord);
        $this->assertEquals(Carbon::today()->toDateString(), Carbon::parse($pauseRecord->paused_from)->format('Y-m-d'));
        $this->assertNull($pauseRecord->paused_to);
        $this->assertEquals('active', $pauseRecord->status);
        $this->assertEquals('Medical recovery', $pauseRecord->reason);

        // Manually shift the pause record to 5 days ago to simulate a 5-day pause duration
        $pause = PackagePause::where('member_package_id', $membership->id)->first();
        $pause->update([
            'paused_from' => Carbon::today()->subDays(5)->toDateString(),
        ]);

        // 2. Unfreeze
        $responseUnfreeze = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/memberships/{$membership->id}/unfreeze");

        $responseUnfreeze->assertStatus(200)
            ->assertJsonPath('data.status', 'active');

        // New end date should be extended by 5 days
        $expectedNewEndDate = Carbon::parse($membership->end_date)->addDays(5)->toDateString();
        $responseUnfreeze->assertJsonPath('data.end_date', $expectedNewEndDate);

        $membership->refresh();
        $this->assertEquals('active', $membership->status);
        $this->assertEquals($expectedNewEndDate, Carbon::parse($membership->end_date)->format('Y-m-d'));

        $pause->refresh();
        $this->assertEquals(Carbon::today()->toDateString(), Carbon::parse($pause->paused_to)->format('Y-m-d'));
        $this->assertEquals('ended', $pause->status);
    }

    public function test_manager_can_cancel_membership(): void
    {
        $membership = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-CANCEL',
            'member_id' => $this->memberQ1->id,
            'package_id' => $this->planQ1->id,
            'price_paid' => 29.99,
            'remaining_sessions' => 0,
            'start_date' => '2026-06-01',
            'end_date' => '2026-07-01',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $token = auth('api')->login($this->managerQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/memberships/{$membership->id}/cancel");

        $response->assertStatus(200)
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('member_packages', [
            'id' => $membership->id,
            'status' => 'cancelled',
        ]);
    }

    public function test_manager_can_delete_membership(): void
    {
        $membership = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-DELETE',
            'member_id' => $this->memberQ1->id,
            'package_id' => $this->planQ1->id,
            'price_paid' => 29.99,
            'remaining_sessions' => 0,
            'start_date' => '2026-06-01',
            'end_date' => '2026-07-01',
            'status' => 'active',
            'payment_status' => 'paid',
        ]);

        $token = auth('api')->login($this->managerQ1);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson("/api/v1/memberships/{$membership->id}");

        $response->assertStatus(200)
            ->assertJsonPath('message', 'Membership deleted successfully.');

        $this->assertSoftDeleted('member_packages', [
            'id' => $membership->id,
        ]);
    }
}
