<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class DashboardPolicy
{
    /**
     * Determine whether the user can view dashboard statistics.
     */
    public function viewStats(User $user): bool
    {
        return in_array($user->role, ['super_admin', 'manager', 'coach'], true);
    }
}
