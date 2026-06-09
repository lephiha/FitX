<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Determine whether the user can view any models.
     * 
     * @param User $user
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('view_users');
    }

    /**
     * Determine whether the user can view the model.
     * 
     * @param User $user
     * @param User $model
     * @return bool
     */
    public function view(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return true;
        }

        if (!$user->hasPermission('view_users')) {
            return false;
        }

        // Branch Isolation: Managers can only view users in their own branch
        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $model->branch_id;
        }

        return true;
    }

    /**
     * Determine whether the user can create models.
     * 
     * @param User $user
     * @return bool
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('create_users');
    }

    /**
     * Determine whether the user can update the model.
     * 
     * @param User $user
     * @param User $model
     * @return bool
     */
    public function update(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return true;
        }

        if (!$user->hasPermission('edit_users')) {
            return false;
        }

        // Branch Isolation: Managers can only update users in their own branch
        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $model->branch_id;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the model.
     * 
     * @param User $user
     * @param User $model
     * @return bool
     */
    public function delete(User $user, User $model): bool
    {
        if ($user->id === $model->id) {
            return false; // Cannot delete self
        }

        if (!$user->hasPermission('delete_users')) {
            return false;
        }

        // Branch Isolation: Managers can only delete users in their own branch
        if ($user->role === 'manager') {
            return !empty($user->branch_id) && $user->branch_id === $model->branch_id;
        }

        return true;
    }
}
