<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Models\Role;
use App\Repositories\Contracts\RoleRepositoryInterface;

class RoleRepository extends BaseRepository implements RoleRepositoryInterface
{
    /**
     * Specify the Model class name.
     * 
     * @return string
     */
    public function model(): string
    {
        return Role::class;
    }

    /**
     * Find a role by name.
     * 
     * @param string $name
     * @return Role|null
     */
    public function findByName(string $name): ?Role
    {
        $role = $this->model->newQuery()->where('name', $name)->first();
        $this->resetRepository();
        return $role;
    }
}
