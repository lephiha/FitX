<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Actions\BaseAction;
use App\Services\UserService;
use App\Models\User;

class GetUserAction extends BaseAction
{
    public function __construct(protected UserService $userService)
    {
    }

    /**
     * Execute get user action.
     */
    public function execute(string $id): User
    {
        return $this->userService->getUserById($id);
    }
}
