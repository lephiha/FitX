<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\CoachProfile;
use App\Repositories\Contracts\CoachProfileRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CoachProfileRepository extends BaseRepository implements CoachProfileRepositoryInterface
{
    /**
     * Specify the Model class name.
     * 
     * @return string
     */
    public function model(): string
    {
        return CoachProfile::class;
    }

    /**
     * Find a coach profile by employee code.
     */
    public function findByEmployeeCode(string $code): ?CoachProfile
    {
        $profile = $this->model->newQuery()->where('employee_code', $code)->first();
        $this->resetRepository();
        return $profile;
    }

    /**
     * Search, filter, sort and paginate coaches.
     */
    public function getCoaches(
        ?string $search = null,
        ?string $specialty = null,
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

        // Branch Isolation: Managers can only access coaches belonging to their branch
        $currentUser = auth('api')->user();
        if ($currentUser && $currentUser->role === 'manager') {
            $query->whereHas('user', function ($q) use ($currentUser) {
                $q->where('branch_id', $currentUser->branch_id);
            });
        } elseif (!empty($branchId)) {
            $query->whereHas('user', function ($q) use ($branchId) {
                $q->where('branch_id', $branchId);
            });
        }

        // Apply Search (employee_code, name, email, phone)
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('employee_code', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        // Apply Specialty Filter (JSON array in MySQL 8)
        if (!empty($specialty)) {
            $query->whereJsonContains('specialties', $specialty);
        }

        // Apply Status Filter
        if (!empty($status)) {
            $query->where('status', $status);
        }

        // Apply Sorting
        $allowedSortColumns = ['employee_code', 'experience_years', 'rating', 'status', 'created_at', 'updated_at'];
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc'], true) ? strtolower($sortOrder) : 'desc';

        $query->orderBy($sortBy, $sortOrder);

        $results = $query->paginate($perPage);

        $this->resetRepository();

        return $results;
    }
}
