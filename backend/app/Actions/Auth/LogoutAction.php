<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\BaseAction;
use App\Services\AuthService;

class LogoutAction extends BaseAction
{
    public function __construct(protected AuthService $authService)
    {
    }

    /**
     * Execute the logout action.
     * 
     * @return void
     */
    public function execute(): void
    {
        $this->authService->logout();
    }
}
