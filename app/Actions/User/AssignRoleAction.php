<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Actions\BaseAction;
use App\Services\UserService;
use App\Models\User;

class AssignRoleAction extends BaseAction
{
    public function __construct(protected UserService $userService)
    {
    }

    /**
     * Execute assign role action.
     */
    public function execute(string $id, string $roleName): User
    {
        return $this->userService->assignRole($id, $roleName);
    }
}
