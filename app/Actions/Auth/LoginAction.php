<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Actions\BaseAction;
use App\Services\AuthService;

class LoginAction extends BaseAction
{
    public function __construct(protected AuthService $authService)
    {
    }

    /**
     * Execute the login action.
     * 
     * @param string $email
     * @param string $password
     * @return array
     */
    public function execute(string $email, string $password): array
    {
        return $this->authService->login($email, $password);
    }
}
