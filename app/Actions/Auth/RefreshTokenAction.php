<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\BaseAction;
use App\Services\AuthService;

class RefreshTokenAction extends BaseAction
{
    public function __construct(protected AuthService $authService)
    {
    }

    /**
     * Execute the refresh token action.
     * 
     * @return array
     */
    public function execute(): array
    {
        return $this->authService->refresh();
    }
}
