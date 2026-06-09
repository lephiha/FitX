<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Actions\BaseAction;
use App\Services\UserService;
use App\Models\User;

class UpdateUserAction extends BaseAction
{
    public function __construct(protected UserService $userService)
    {
    }

    /**
     * Execute update user action.
     */
    public function execute(string $id, array $data): User
    {
        return $this->userService->updateUser($id, $data);
    }
}
