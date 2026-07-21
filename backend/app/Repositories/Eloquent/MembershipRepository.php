<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Membership;
use App\Repositories\Contracts\MembershipRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MembershipRepository extends BaseRepository implements MembershipRepositoryInterface
{
    /**
     * Specify the Model class name.
     */
    public function model(): string
    {
        return Membership::class;
    }

    /**
     * Search, filter, and paginate memberships/contracts.
     */
    public function getMemberships(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        ?string $memberId = null,
        ?string $coachId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->model->newQuery();

        if (!empty($this->with)) {
            $query->with($this->with);
        }

        // Branch Isolation: managers only view memberships of members registered in their branch
        $currentUser = auth('api')->user();
        if ($currentUser) {
            if ($currentUser->role === 'manager') {
                $query->whereHas('member', function ($q) use ($currentUser) {
                    $q->where('branch_id', $currentUser->branch_id);
                });
            } elseif ($currentUser->role === 'coach') {
                // Coach only views memberships of members assigned to them
                $query->whereHas('member', function ($q) use ($currentUser) {
                    $q->where('assigned_coach_id', $currentUser->id);
                });
            } else {
                if (!empty($branchId)) {
                    $query->whereHas('member', function ($q) use ($branchId) {
                        $q->where('branch_id', $branchId);
                    });
                }
            }
        }

        // Search member full_name, phone, code, plan name or contract_number
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('contract_number', 'like', "%{$search}%")
                   ->orWhereHas('member', function ($mq) use ($search) {
                       $mq->where('full_name', 'like', "%{$search}%")
                          ->orWhere('phone', 'like', "%{$search}%")
                          ->orWhere('member_code', 'like', "%{$search}%");
                   })->orWhereHas('plan', function ($pq) use ($search) {
                       $pq->where('name', 'like', "%{$search}%");
                   });
            });
        }

        // Filter memberId
        if (!empty($memberId)) {
            $query->where('member_id', $memberId);
        }

        // Filter coachId
        if (!empty($coachId)) {
            $query->where('coach_id', $coachId);
        }

        // Filter status
        if (!empty($status)) {
            $query->where('status', $status);
        }

        // Sorting
        $allowedSortColumns = ['start_date', 'end_date', 'price_paid', 'status', 'created_at', 'contract_number'];
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc'], true) ? strtolower($sortOrder) : 'desc';

        $query->orderBy($sortBy, $sortOrder);

        $results = $query->paginate($perPage);

        $this->resetRepository();

        return $results;
    }
}
