<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\MemberCheckin;
use App\Repositories\Contracts\MemberCheckinRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MemberCheckinRepository extends BaseRepository implements MemberCheckinRepositoryInterface
{
    /**
     * Eager loading relations.
     */
    protected array $with = ['member', 'branch'];

    /**
     * Specify the Model class name.
     */
    public function model(): string
    {
        return MemberCheckin::class;
    }

    /**
     * Eager load default relations.
     */
    public function with(array|string $relations): self
    {
        $relations = is_string($relations) ? [$relations] : $relations;
        foreach (['member', 'branch'] as $relation) {
            if (!in_array($relation, $relations, true)) {
                $relations[] = $relation;
            }
        }
        return parent::with($relations);
    }

    /**
     * Reset eager loading relations.
     */
    protected function resetRepository(): void
    {
        $this->with = ['member', 'branch'];
    }

    /**
     * Search, filter, and paginate check-ins.
     */
    public function getCheckins(
        ?string $search = null,
        ?string $branchId = null,
        ?string $memberId = null,
        ?string $date = null,
        string $sortBy = 'checkin_time',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->model->newQuery();

        if (!empty($this->with)) {
            $query->with($this->with);
        } else {
            $query->with(['member', 'branch']);
        }

        // Branch Isolation: managers only view check-ins at their branch
        $currentUser = auth('api')->user();
        if ($currentUser) {
            if ($currentUser->role === 'manager') {
                $query->where('branch_id', $currentUser->branch_id);
            } elseif ($currentUser->role === 'coach') {
                // Coach only views check-ins of members assigned to them
                $query->whereHas('member', function ($q) use ($currentUser) {
                    $q->where('assigned_coach_id', $currentUser->id);
                });
            } else {
                if (!empty($branchId)) {
                    $query->where('branch_id', $branchId);
                }
            }
        }

        // Search member full_name, phone, code
        if (!empty($search)) {
            $query->whereHas('member', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('member_code', 'like', "%{$search}%");
            });
        }

        // Filter memberId
        if (!empty($memberId)) {
            $query->where('member_id', $memberId);
        }

        // Filter date (Y-m-d format)
        if (!empty($date)) {
            $query->whereDate('checkin_time', $date);
        }

        // Sorting
        $allowedSortColumns = ['checkin_time', 'checkout_time', 'created_at'];
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'checkin_time';
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc'], true) ? strtolower($sortOrder) : 'desc';

        $query->orderBy($sortBy, $sortOrder);

        $results = $query->paginate($perPage);

        $this->resetRepository();

        return $results;
    }
}
