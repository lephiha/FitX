<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Branch;
use App\Repositories\Contracts\BranchRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BranchRepository extends BaseRepository implements BranchRepositoryInterface
{
    /**
     * Specify the Model class name.
     * 
     * @return string
     */
    public function model(): string
    {
        return Branch::class;
    }

    /**
     * Search, filter, sort and paginate branches.
     * 
     * @param string|null $search
     * @param string|null $status
     * @param string $sortBy
     * @param string $sortOrder
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getBranches(
        ?string $search = null,
        ?string $status = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->model->newQuery();

        if (!empty($this->with)) {
            $query->with($this->with);
        }

        // Apply Search
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        // Apply Filter Status
        if (!empty($status)) {
            $query->where('status', $status);
        }

        // Apply Sorting (validate columns to prevent SQL Injection)
        $allowedSortColumns = ['code', 'name', 'phone', 'email', 'status', 'created_at', 'updated_at'];
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc'], true) ? strtolower($sortOrder) : 'desc';
        
        $query->orderBy($sortBy, $sortOrder);

        $results = $query->paginate($perPage);

        $this->resetRepository();

        return $results;
    }
}
