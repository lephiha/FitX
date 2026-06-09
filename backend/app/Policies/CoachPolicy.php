<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\CoachProfile;

class CoachPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true; // All authenticated users (members, coaches, managers, admins) can view coach lists
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CoachProfile $model): bool
    {
        // Branch Isolation: Managers can only view coaches in their own branch
        if ($user->role === 'manager') {
            $coachUser = $model->user;
            return !empty($user->branch_id) && $coachUser && $user->branch_id === $coachUser->branch_id;
        }

        return true;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('manage_coaches');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CoachProfile $model): bool
    {
        if (!$user->hasPermission('manage_coaches')) {
            return false;
        }

        // Branch Isolation: Managers can only update coaches in their own branch
        if ($user->role === 'manager') {
            $coachUser = $model->user;
            return !empty($user->branch_id) && $coachUser && $user->branch_id === $coachUser->branch_id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CoachProfile $model): bool
    {
        if (!$user->hasPermission('manage_coaches')) {
            return false;
        }

        // Branch Isolation: Managers can only delete coaches in their own branch
        if ($user->role === 'manager') {
            $coachUser = $model->user;
            return !empty($user->branch_id) && $coachUser && $user->branch_id === $coachUser->branch_id;
        }

        return true;
    }
}
