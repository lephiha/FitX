<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Permission;

interface PermissionRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Find a permission by its name.
     * 
     * @param string $name
     * @return Permission|null
     */
    public function findByName(string $name): ?Permission;
}
