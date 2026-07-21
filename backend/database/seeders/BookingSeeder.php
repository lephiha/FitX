<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Member;
use App\Models\User;
use App\Models\CoachProfile;
use App\Models\CoachSchedule;
use App\Models\Membership;
use App\Models\Booking;
use App\Enums\BookingStatus;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BookingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Fetch VIP member and regular member
        $memberVip = Member::where('email', 'vip.member@fitx.vn')->first();
        $memberRegular = Member::where('email', 'regular.member@fitx.vn')->first();

        if (!$memberVip || !$memberRegular) {
            return;
        }

        // Fetch memberships
        $vipMembership = Membership::where('member_id', $memberVip->id)->first();
        $regularMembership = Membership::where('member_id', $memberRegular->id)->first();

        if (!$vipMembership || !$regularMembership) {
            return;
        }

        // Fetch coach
        $coach = User::where('email', 'coach.q1@fitx.vn')->first();
        if (!$coach) {
            return;
        }

        $coachProfile = CoachProfile::where('user_id', $coach->id)->first();
        if (!$coachProfile) {
            $coachProfile = CoachProfile::create([
                'id' => (string) Str::uuid(),
                'user_id' => $coach->id,
                'employee_code' => 'EMP-COACH-Q1',
                'experience_years' => 5,
                'status' => 'active',
            ]);
        }

        // Clean existing bookings and schedules
        Booking::withTrashed()->forceDelete();
        CoachSchedule::query()->delete();

        // 2. Create today's schedules
        $todayStr = Carbon::today()->toDateString();

        $schedule1 = CoachSchedule::create([
            'id' => (string) Str::uuid(),
            'coach_profile_id' => $coachProfile->id,
            'schedule_date' => $todayStr,
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        $schedule2 = CoachSchedule::create([
            'id' => (string) Str::uuid(),
            'coach_profile_id' => $coachProfile->id,
            'schedule_date' => $todayStr,
            'start_time' => '10:00',
            'end_time' => '11:00',
        ]);

        $schedule3 = CoachSchedule::create([
            'id' => (string) Str::uuid(),
            'coach_profile_id' => $coachProfile->id,
            'schedule_date' => $todayStr,
            'start_time' => '11:00',
            'end_time' => '12:00',
        ]);

        $schedule4 = CoachSchedule::create([
            'id' => (string) Str::uuid(),
            'coach_profile_id' => $coachProfile->id,
            'schedule_date' => $todayStr,
            'start_time' => '14:00',
            'end_time' => '15:00',
        ]);

        $schedule5 = CoachSchedule::create([
            'id' => (string) Str::uuid(),
            'coach_profile_id' => $coachProfile->id,
            'schedule_date' => $todayStr,
            'start_time' => '15:00',
            'end_time' => '16:00',
        ]);

        // 3. Create Bookings with Snapshots
        $coachSnapshot = [
            'id' => $coach->id,
            'name' => $coach->name,
            'email' => $coach->email,
            'phone' => $coach->phone,
            'employee_code' => $coachProfile->employee_code,
        ];

        // Seeding Confirmed Booking
        Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $memberVip->id,
            'coach_id' => $coach->id,
            'coach_schedule_id' => $schedule1->id,
            'membership_id' => $vipMembership->id,
            'booking_date' => $todayStr,
            'status' => BookingStatus::CONFIRMED,
            'confirmed_at' => Carbon::now()->toDateTimeString(),
            'notes' => 'Looking forward to the shoulder workout.',
            'coach_snapshot' => $coachSnapshot,
            'member_snapshot' => [
                'id' => $memberVip->id,
                'member_code' => $memberVip->member_code,
                'full_name' => $memberVip->full_name,
                'phone' => $memberVip->phone,
                'email' => $memberVip->email,
            ],
            'membership_snapshot' => [
                'id' => $vipMembership->id,
                'contract_number' => $vipMembership->contract_number,
                'plan_name' => $vipMembership->plan->name ?? null,
                'price_paid' => $vipMembership->price_paid,
                'remaining_sessions' => $vipMembership->remaining_sessions,
            ],
        ]);

        // Seeding Pending Booking
        Booking::create([
            'id' => (string) Str::uuid(),
            'member_id' => $memberRegular->id,
            'coach_id' => $coach->id,
            'coach_schedule_id' => $schedule2->id,
            'membership_id' => $regularMembership->id,
            'booking_date' => $todayStr,
            'status' => BookingStatus::PENDING,
            'notes' => 'Please confirm as soon as possible.',
            'coach_snapshot' => $coachSnapshot,
            'member_snapshot' => [
                'id' => $memberRegular->id,
                'member_code' => $memberRegular->member_code,
                'full_name' => $memberRegular->full_name,
                'phone' => $memberRegular->phone,
                'email' => $memberRegular->email,
            ],
            'membership_snapshot' => [
                'id' => $regularMembership->id,
                'contract_number' => $regularMembership->contract_number,
                'plan_name' => $regularMembership->plan->name ?? null,
                'price_paid' => $regularMembership->price_paid,
                'remaining_sessions' => $regularMembership->remaining_sessions,
            ],
        ]);
    }
}
