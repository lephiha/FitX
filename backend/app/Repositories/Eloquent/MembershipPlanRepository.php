<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\MembershipPlan;
use App\Repositories\Contracts\MembershipPlanRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MembershipPlanRepository extends BaseRepository implements MembershipPlanRepositoryInterface
{
    /**
     * Specify the Model class name.
     */
    public function model(): string
    {
        return MembershipPlan::class;
    }

    /**
     * Search, filter, and paginate membership plans.
     */
    public function getPlans(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->model->newQuery();

        if (!empty($this->with)) {
            $query->with($this->with);
        }

        // Branch Isolation: managers can only manage/view plans at their branch
        $currentUser = auth('api')->user();
        if ($currentUser) {
            if ($currentUser->role === 'manager') {
                $query->where('branch_id', $currentUser->branch_id);
            } elseif (!empty($branchId)) {
                $query->where('branch_id', $branchId);
            }
        }

        // Search name
        if (!empty($search)) {
            $query->where('name', 'like', "%{$search}%");
        }

        // Filter status
        if (!empty($status)) {
            $query->where('status', $status);
        }

        // Sorting
        $allowedSortColumns = ['name', 'price', 'duration_months', 'status', 'created_at'];
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc'], true) ? strtolower($sortOrder) : 'desc';

        $query->orderBy($sortBy, $sortOrder);

        $results = $query->paginate($perPage);

        $this->resetRepository();

        return $results;
    }
}
