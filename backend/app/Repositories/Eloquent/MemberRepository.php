<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Member;
use App\Repositories\Contracts\MemberRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MemberRepository extends BaseRepository implements MemberRepositoryInterface
{
    /**
     * Specify the Model class name.
     * 
     * @return string
     */
    public function model(): string
    {
        return Member::class;
    }

    /**
     * Search, filter, sort and paginate members.
     */
    public function getMembers(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        ?string $assignedCoachId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->model->newQuery();

        if (!empty($this->with)) {
            $query->with($this->with);
        }

        // Branch & Coach Role Isolation
        $currentUser = auth('api')->user();
        if ($currentUser) {
            if ($currentUser->role === 'manager') {
                // Managers can only access members within their assigned branch
                $query->where('branch_id', $currentUser->branch_id);
            } elseif ($currentUser->role === 'coach') {
                // Coaches can only access members assigned to them
                $query->where('assigned_coach_id', $currentUser->id);
            } else {
                // Super admins can filter arbitrarily
                if (!empty($branchId)) {
                    $query->where('branch_id', $branchId);
                }
                if (!empty($assignedCoachId)) {
                    $query->where('assigned_coach_id', $assignedCoachId);
                }
            }
        }

        // Apply Search (member_code, full_name, phone, email)
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('member_code', 'like', "%{$search}%")
                  ->orWhere('full_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Apply Status Filter
        if (!empty($status)) {
            $query->where('status', $status);
        }

        // Apply Sorting
        $allowedSortColumns = ['full_name', 'member_code', 'phone', 'status', 'created_at', 'updated_at'];
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc'], true) ? strtolower($sortOrder) : 'desc';
        
        $query->orderBy($sortBy, $sortOrder);

        $results = $query->paginate($perPage);

        $this->resetRepository();

        return $results;
    }
}
