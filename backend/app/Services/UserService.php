<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class UserService extends BaseService
{
    public function __construct(
        protected UserRepositoryInterface $userRepository,
        protected RoleRepositoryInterface $roleRepository
    ) {
    }

    /**
     * Get search and paginated list of users.
     */
    public function getUsers(
        ?string $search = null,
        ?string $role = null,
        ?string $branchId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->userRepository->with('roles')->getUsers($search, $role, $branchId, $sortBy, $sortOrder, $perPage);
    }

    /**
     * Get user by ID.
     */
    public function getUserById(string $id): User
    {
        /** @var User */
        return $this->userRepository->with('roles')->findOrFail($id);
    }

    /**
     * Create a new user.
     */
    public function createUser(array $data): User
    {
        return $this->transaction(function () use ($data) {
            $data['password'] = Hash::make($data['password']);
            $data['status'] = $data['status'] ?? 'active';

            // Branch Isolation for Manager: automatically set branch_id of manager if not super_admin
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'manager') {
                $data['branch_id'] = $currentUser->branch_id;
            }

            /** @var User $user */
            $user = $this->userRepository->create($data);

            // Assign matching role dynamically in role_user
            if (!empty($data['role'])) {
                $role = $this->roleRepository->findByName($data['role']);
                if ($role) {
                    $user->roles()->sync([$role->id]);
                }
            }

            return $user;
        });
    }

    /**
     * Update an existing user.
     */
    public function updateUser(string $id, array $data): User
    {
        return $this->transaction(function () use ($id, $data) {
            if (!empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }

            // Branch Isolation for Manager: managers cannot move users to different branches
            $currentUser = auth('api')->user();
            if ($currentUser && $currentUser->role === 'manager') {
                unset($data['branch_id']);
            }

            /** @var User $user */
            $user = $this->userRepository->update($id, $data);

            // Sync role if updated
            if (!empty($data['role'])) {
                $role = $this->roleRepository->findByName($data['role']);
                if ($role) {
                    $user->roles()->sync([$role->id]);
                }
            }

            return $user;
        });
    }

    /**
     * Activate a user account.
     */
    public function activateUser(string $id): User
    {
        return $this->transaction(function () use ($id) {
            $this->logInfo('Activating user account', ['id' => $id]);
            /** @var User */
            return $this->userRepository->update($id, ['status' => 'active']);
        });
    }

    /**
     * Deactivate a user account (lock).
     */
    public function deactivateUser(string $id): User
    {
        return $this->transaction(function () use ($id) {
            $this->logInfo('Deactivating user account', ['id' => $id]);
            /** @var User */
            return $this->userRepository->update($id, ['status' => 'suspended']);
        });
    }

    /**
     * Reset a user password.
     */
    public function resetPassword(string $id, string $newPassword): User
    {
        return $this->transaction(function () use ($id, $newPassword) {
            $this->logInfo('Resetting user password', ['id' => $id]);
            /** @var User */
            return $this->userRepository->update($id, [
                'password' => Hash::make($newPassword)
            ]);
        });
    }

    /**
     * Assign a role to a user.
     */
    public function assignRole(string $id, string $roleName): User
    {
        return $this->transaction(function () use ($id, $roleName) {
            $this->logInfo('Assigning role to user', ['id' => $id, 'role' => $roleName]);
            /** @var User $user */
            $user = $this->userRepository->findOrFail($id);
            $role = $this->roleRepository->findByName($roleName);
            if ($role) {
                $user->roles()->sync([$role->id]);
                $user->update(['role' => $roleName]);
            }
            return $user;
        });
    }

    /**
     * Assign a branch to a user.
     */
    public function assignBranch(string $id, ?string $branchId): User
    {
        return $this->transaction(function () use ($id, $branchId) {
            $this->logInfo('Assigning branch to user', ['id' => $id, 'branch_id' => $branchId]);
            /** @var User */
            return $this->userRepository->update($id, ['branch_id' => $branchId]);
        });
    }

    /**
     * Delete a user (Soft Delete).
     */
    public function deleteUser(string $id): bool
    {
        return $this->transaction(function () use ($id) {
            $this->logInfo('Soft deleting user', ['id' => $id]);
            return $this->userRepository->delete($id);
        });
    }
}
