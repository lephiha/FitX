<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Role;

interface RoleRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Find a role by its name.
     * 
     * @param string $name
     * @return Role|null
     */
    public function findByName(string $name): ?Role;
}
