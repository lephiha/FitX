<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\RoleRepositoryInterface;
use App\Models\Role;

class RoleService extends BaseService
{
    public function __construct(protected RoleRepositoryInterface $roleRepository)
    {
    }

    /**
     * Create a new role.
     * 
     * @param array $data
     * @return Role
     */
    public function createRole(array $data): Role
    {
        return $this->transaction(function () use ($data) {
            /** @var Role */
            return $this->roleRepository->create($data);
        });
    }

    /**
     * Assign permissions to a role.
     * 
     * @param string $roleId
     * @param array $permissionIds
     * @return Role
     */
    public function syncPermissions(string $roleId, array $permissionIds): Role
    {
        return $this->transaction(function () use ($roleId, $permissionIds) {
            /** @var Role $role */
            $role = $this->roleRepository->findOrFail($roleId);
            $role->permissions()->sync($permissionIds);
            return $role;
        });
    }
}
