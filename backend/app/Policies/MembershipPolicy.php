<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Membership;

class MembershipPolicy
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
    public function view(User $user, Membership $membership): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $membership->member->branch_id;
        }

        if ($user->role === 'coach') {
            return $user->id === $membership->member->assigned_coach_id;
        }

        if ($user->role === 'member') {
            return $user->email === $membership->member->email || $user->phone === $membership->member->phone;
        }

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->role, ['super_admin', 'manager'], true);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Membership $membership): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $membership->member->branch_id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Membership $membership): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $membership->member->branch_id;
        }

        return false;
    }

    /**
     * Determine whether the user can pause/freeze the membership.
     */
    public function pause(User $user, Membership $membership): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $membership->member->branch_id;
        }

        return false;
    }
}
