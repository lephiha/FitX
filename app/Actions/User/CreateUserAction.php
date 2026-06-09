<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Actions\BaseAction;
use App\Services\UserService;
use App\Models\User;

class CreateUserAction extends BaseAction
{
    public function __construct(protected UserService $userService)
    {
    }

    /**
     * Execute create user action.
     */
    public function execute(array $data): User
    {
        return $this->userService->createUser($data);
    }
}
