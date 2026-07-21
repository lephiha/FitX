<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\PackagePause;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MembershipSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Fetch seed dependencies
        $memberVip = Member::where('email', 'vip.member@fitx.vn')->first();
        $memberRegular = Member::where('email', 'regular.member@fitx.vn')->first();
        
        if (!$memberVip || !$memberRegular) {
            return;
        }

        $planBasic = MembershipPlan::where('name', 'Basic Monthly Plan')->first();
        $planPremium = MembershipPlan::where('name', 'Premium 12-Month Plan (Coached)')->first();

        if (!$planBasic || !$planPremium) {
            return;
        }

        $coach = User::where('email', 'coach.q1@fitx.vn')->first();
        $coachId = $coach ? $coach->id : null;

        // Clean existing member packages and pauses
        PackagePause::withTrashed()->forceDelete();
        Membership::withTrashed()->forceDelete();

        // 2. Active Membership (VIP Member + Premium Plan + Coach)
        $startDate = Carbon::today()->subMonths(2);
        $endDate = $startDate->copy()->addMonths((int)$planPremium->duration_months);

        Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-' . date('Ymd') . '-ACTIVE',
            'member_id' => $memberVip->id,
            'package_id' => $planPremium->id,
            'coach_id' => $coachId,
            'price_paid' => $planPremium->price,
            'remaining_sessions' => 80,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'status' => 'active',
            'payment_status' => 'paid',
            'notes' => 'Premium member active workout.',
        ]);

        // 3. Frozen Membership (Regular Member + Basic Plan)
        $startDateFrozen = Carbon::today()->subWeeks(2);
        $endDateFrozen = $startDateFrozen->copy()->addMonths((int)$planBasic->duration_months);
        $freezeStart = Carbon::today()->subWeek();

        $membershipFrozen = Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-' . date('Ymd') . '-FROZEN',
            'member_id' => $memberRegular->id,
            'package_id' => $planBasic->id,
            'coach_id' => null,
            'price_paid' => $planBasic->price,
            'remaining_sessions' => 0,
            'start_date' => $startDateFrozen->toDateString(),
            'end_date' => $endDateFrozen->toDateString(),
            'status' => 'frozen',
            'payment_status' => 'paid',
            'notes' => 'Member requested freeze due to travel.',
        ]);

        PackagePause::create([
            'id' => (string) Str::uuid(),
            'member_package_id' => $membershipFrozen->id,
            'paused_from' => $freezeStart->toDateString(),
            'paused_to' => null,
            'status' => 'active',
            'reason' => 'Traveling for business.',
        ]);

        // 4. Expired Membership (VIP Member + Basic Plan)
        $startDateExpired = Carbon::today()->subMonths(2);
        $endDateExpired = $startDateExpired->copy()->addMonths((int)$planBasic->duration_months); // expired 1 month ago

        Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-' . date('Ymd') . '-EXPIRED',
            'member_id' => $memberVip->id,
            'package_id' => $planBasic->id,
            'coach_id' => null,
            'price_paid' => $planBasic->price,
            'remaining_sessions' => 0,
            'start_date' => $startDateExpired->toDateString(),
            'end_date' => $endDateExpired->toDateString(),
            'status' => 'expired',
            'payment_status' => 'paid',
            'notes' => 'Past active contract.',
        ]);

        // 5. Cancelled Membership (Regular Member + Premium Plan)
        $startDateCancelled = Carbon::today()->subWeeks(4);
        $endDateCancelled = $startDateCancelled->copy()->addMonths((int)$planPremium->duration_months);

        Membership::create([
            'id' => (string) Str::uuid(),
            'contract_number' => 'MC-' . date('Ymd') . '-CANCEL',
            'member_id' => $memberRegular->id,
            'package_id' => $planPremium->id,
            'coach_id' => $coachId,
            'price_paid' => $planPremium->price,
            'remaining_sessions' => 100,
            'start_date' => $startDateCancelled->toDateString(),
            'end_date' => $endDateCancelled->toDateString(),
            'status' => 'cancelled',
            'payment_status' => 'refunded',
            'notes' => 'Cancelled and fully refunded within policy time.',
        ]);
    }
}
