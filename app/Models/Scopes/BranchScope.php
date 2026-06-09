<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BranchScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     *
     * @param Builder $builder
     * @param Model $model
     * @return void
     */
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();

        // Apply automatic branch filtering if the authenticated user has the 'manager' role
        if ($user && $user->role === 'manager' && !empty($user->branch_id)) {
            $builder->where($model->getTable() . '.branch_id', $user->branch_id);
        }
    }
}
