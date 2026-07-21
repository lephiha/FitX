<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Member;
use App\Models\Membership;
use App\Models\User;
use App\Models\MemberCheckin;
use App\Models\Booking;
use App\Models\CoachSchedule;
use Carbon\Carbon;

class DashboardService extends BaseService
{
    /**
     * Get dashboard stats.
     */
    public function getStats(?string $branchId = null): array
    {
        $currentUser = auth('api')->user();

        // Enforce branch isolation for Manager role
        if ($currentUser && $currentUser->role === 'manager') {
            $branchId = $currentUser->branch_id;
        }

        $today = Carbon::today()->toDateString();
        $thirtyDaysFromNow = Carbon::today()->addDays(30)->toDateString();

        // 1. Total Members Query
        $membersQuery = Member::query();
        if ($branchId) {
            $membersQuery->where('branch_id', $branchId);
        }
        $totalMembers = $membersQuery->count();

        // 2. Active Memberships Query
        $activeMembershipsQuery = Membership::where('status', 'active')
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today);
        if ($branchId) {
            $activeMembershipsQuery->whereHas('member', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        $activeMemberships = $activeMembershipsQuery->count();

        // 3. Total Coaches Query
        $coachesQuery = User::where('role', 'coach')->where('status', 'active');
        if ($branchId) {
            $coachesQuery->where('branch_id', $branchId);
        }
        $totalCoaches = $coachesQuery->count();

        // 4. Today's Check-ins Query
        $checkinsQuery = MemberCheckin::whereDate('checkin_time', $today);
        if ($branchId) {
            $checkinsQuery->where('branch_id', $branchId);
        }
        $todayCheckins = $checkinsQuery->count();

        // 5. Expiring Memberships Query (expiring in next 30 days)
        $expiringQuery = Membership::where('status', 'active')
            ->whereBetween('end_date', [$today, $thirtyDaysFromNow]);
        if ($branchId) {
            $expiringQuery->whereHas('member', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        $expiringMemberships = $expiringQuery->count();

        // --- Booking statistics ---
        // Today's bookings
        $todayBookingsQuery = Booking::whereDate('booking_date', $today);
        if ($branchId) {
            $todayBookingsQuery->whereHas('member', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        $todayBookings = $todayBookingsQuery->count();

        // Today's attendance
        $todayAttendanceQuery = Booking::whereDate('booking_date', $today)
            ->whereIn('status', [\App\Enums\BookingStatus::CHECKED_IN, \App\Enums\BookingStatus::COMPLETED]);
        if ($branchId) {
            $todayAttendanceQuery->whereHas('member', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        $todayAttendance = $todayAttendanceQuery->count();

        // Upcoming bookings
        $upcomingQuery = Booking::whereDate('booking_date', '>', $today)
            ->whereIn('status', [\App\Enums\BookingStatus::PENDING, \App\Enums\BookingStatus::CONFIRMED]);
        if ($branchId) {
            $upcomingQuery->whereHas('member', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        $upcomingBookings = $upcomingQuery->count();

        // Completed bookings
        $completedQuery = Booking::where('status', \App\Enums\BookingStatus::COMPLETED);
        if ($branchId) {
            $completedQuery->whereHas('member', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        $completedBookings = $completedQuery->count();

        // Cancelled bookings
        $cancelledQuery = Booking::where('status', \App\Enums\BookingStatus::CANCELLED);
        if ($branchId) {
            $cancelledQuery->whereHas('member', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        $cancelledBookings = $cancelledQuery->count();

        // No-show count
        $noShowQuery = Booking::where('status', \App\Enums\BookingStatus::NO_SHOW);
        if ($branchId) {
            $noShowQuery->whereHas('member', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        $noShowCount = $noShowQuery->count();

        // Today's coach schedules for utilization
        $slotsQuery = CoachSchedule::whereDate('schedule_date', $today);
        if ($branchId) {
            $slotsQuery->whereHas('coachProfile.user', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        $totalSlotsToday = $slotsQuery->count();

        // Today's active booked slots
        $bookedSlotsQuery = Booking::whereDate('booking_date', $today)
            ->whereNotIn('status', [\App\Enums\BookingStatus::CANCELLED]);
        if ($branchId) {
            $bookedSlotsQuery->whereHas('member', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }
        $bookedSlotsToday = $bookedSlotsQuery->count();

        $coachUtilization = $totalSlotsToday > 0 ? round(($bookedSlotsToday / $totalSlotsToday) * 100, 2) : 0.0;
        $bookingOccupancy = $totalSlotsToday > 0 ? round(($bookedSlotsToday / $totalSlotsToday) * 100, 2) : 0.0;

        return [
            'total_members' => $totalMembers,
            'active_memberships' => $activeMemberships,
            'total_coaches' => $totalCoaches,
            'today_checkins' => $todayCheckins,
            'expiring_memberships' => $expiringMemberships,
            'today_bookings' => $todayBookings,
            'today_attendance' => $todayAttendance,
            'upcoming_bookings' => $upcomingBookings,
            'completed_bookings' => $completedBookings,
            'cancelled_bookings' => $cancelledBookings,
            'no_show_count' => $noShowCount,
            'coach_utilization' => $coachUtilization,
            'booking_occupancy' => $bookingOccupancy,
        ];
    }
}
