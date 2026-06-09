<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\Member;

class MemberPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['super_admin', 'manager', 'coach'], true);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Member $member): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $member->branch_id;
        }

        if ($user->role === 'coach') {
            return $user->id === $member->assigned_coach_id;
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
    public function update(User $user, Member $member): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $member->branch_id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Member $member): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $member->branch_id;
        }

        return false;
    }

    /**
     * Determine whether the user can assign a coach to the member.
     */
    public function assignCoach(User $user, Member $member): bool
    {
        if ($user->role === 'super_admin') {
            return true;
        }

        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $member->branch_id;
        }

        return false;
    }
}
