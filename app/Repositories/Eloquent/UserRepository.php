<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class UserRepository extends BaseRepository implements UserRepositoryInterface
{
    /**
     * Specify the Model class name.
     * 
     * @return string
     */
    public function model(): string
    {
        return User::class;
    }

    /**
     * Find a user by email.
     * 
     * @param string $email
     * @return User|null
     */
    public function findByEmail(string $email): ?User
    {
        $user = $this->model->newQuery()->where('email', $email)->first();
        $this->resetRepository();
        return $user;
    }

    /**
     * Search, filter, sort and paginate users.
     */
    public function getUsers(
        ?string $search = null,
        ?string $role = null,
        ?string $branchId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = $this->model->newQuery();

        if (!empty($this->with)) {
            $query->with($this->with);
        }

        // Branch Isolation: Managers can only access users within their assigned branch
        $currentUser = auth('api')->user();
        if ($currentUser && $currentUser->role === 'manager') {
            $query->where('branch_id', $currentUser->branch_id);
        } elseif (!empty($branchId)) {
            $query->where('branch_id', $branchId);
        }

        // Apply Search (name, email, phone)
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Apply Role Filter
        if (!empty($role)) {
            $query->where('role', $role);
        }

        // Apply Sorting
        $allowedSortColumns = ['name', 'email', 'phone', 'role', 'status', 'created_at', 'updated_at'];
        $sortBy = in_array($sortBy, $allowedSortColumns, true) ? $sortBy : 'created_at';
        $sortOrder = in_array(strtolower($sortOrder), ['asc', 'desc'], true) ? strtolower($sortOrder) : 'desc';
        
        $query->orderBy($sortBy, $sortOrder);

        $results = $query->paginate($perPage);

        $this->resetRepository();

        return $results;
    }
}
