<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Actions\BaseAction;
use App\Services\UserService;

class DeleteUserAction extends BaseAction
{
    public function __construct(protected UserService $userService)
    {
    }

    /**
     * Execute delete user action.
     */
    public function execute(string $id): bool
    {
        return $this->userService->deleteUser($id);
    }
}
