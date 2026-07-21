<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Booking;
use App\Enums\BookingStatus;

class BookingPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['super_admin', 'manager', 'coach', 'member'], true);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Booking $booking): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $booking->member->branch_id;
        }

        if ($user->role === 'coach') {
            return $user->id === $booking->coach_id;
        }

        if ($user->role === 'member') {
            return $user->email === $booking->member->email || $user->phone === $booking->member->phone;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['super_admin', 'manager', 'coach', 'member'], true);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Booking $booking): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $booking->member->branch_id;
        }

        if ($user->role === 'coach') {
            return $user->id === $booking->coach_id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Booking $booking): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $booking->member->branch_id;
        }

        if ($user->role === 'coach') {
            return $user->id === $booking->coach_id;
        }

        return false;
    }

    /**
     * Determine whether the user can confirm the booking.
     */
    public function confirm(User $user, Booking $booking): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $booking->member->branch_id;
        }

        if ($user->role === 'coach') {
            return $user->id === $booking->coach_id;
        }

        return false;
    }

    /**
     * Determine whether the user can check in.
     */
    public function checkin(User $user, Booking $booking): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $booking->member->branch_id;
        }

        if ($user->role === 'coach') {
            return $user->id === $booking->coach_id;
        }

        return false;
    }

    /**
     * Determine whether the user can complete the booking.
     */
    public function complete(User $user, Booking $booking): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $booking->member->branch_id;
        }

        if ($user->role === 'coach') {
            return $user->id === $booking->coach_id;
        }

        return false;
    }

    /**
     * Determine whether the user can cancel the booking.
     */
    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $booking->member->branch_id;
        }

        if ($user->role === 'coach') {
            return $user->id === $booking->coach_id;
        }

        if ($user->role === 'member') {
            $isOwn = ($user->email === $booking->member->email || $user->phone === $booking->member->phone);
            return $isOwn && $booking->status === BookingStatus::PENDING;
        }

        return false;
    }

    /**
     * Determine whether the user can mark no-show.
     */
    public function noShow(User $user, Booking $booking): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $booking->member->branch_id;
        }

        if ($user->role === 'coach') {
            return $user->id === $booking->coach_id;
        }

        return false;
    }
}
