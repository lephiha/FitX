<?php

declare(strict_types=1);

namespace App\Actions\User;

use App\Actions\BaseAction;
use App\Services\UserService;
use App\Models\User;

class ResetPasswordAction extends BaseAction
{
    public function __construct(protected UserService $userService)
    {
    }

    /**
     * Execute reset password action.
     */
    public function execute(string $id, string $newPassword): User
    {
        return $this->userService->resetPassword($id, $newPassword);
    }
}
