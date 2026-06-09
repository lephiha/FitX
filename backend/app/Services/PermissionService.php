<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\PermissionRepositoryInterface;
use App\Models\Permission;

class PermissionService extends BaseService
{
    public function __construct(protected PermissionRepositoryInterface $permissionRepository)
    {
    }

    /**
     * Create a new permission.
     * 
     * @param array $data
     * @return Permission
     */
    public function createPermission(array $data): Permission
    {
        return $this->transaction(function () use ($data) {
            /** @var Permission */
            return $this->permissionRepository->create($data);
        });
    }
}
