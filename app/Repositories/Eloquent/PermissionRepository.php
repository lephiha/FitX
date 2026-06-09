<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Permission;
use App\Repositories\Contracts\PermissionRepositoryInterface;

class PermissionRepository extends BaseRepository implements PermissionRepositoryInterface
{
    /**
     * Specify the Model class name.
     * 
     * @return string
     */
    public function model(): string
    {
        return Permission::class;
    }

    /**
     * Find a permission by name.
     * 
     * @param string $name
     * @return Permission|null
     */
    public function findByName(string $name): ?Permission
    {
        $permission = $this->model->newQuery()->where('name', $name)->first();
        $this->resetRepository();
        return $permission;
    }
}
