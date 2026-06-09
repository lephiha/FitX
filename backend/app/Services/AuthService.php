<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthService extends BaseService
{
    public function __construct(protected UserRepositoryInterface $userRepository)
    {
    }

    /**
     * Authenticate user credentials and return JWT token response.
     *
     * @param string $email
     * @param string $password
     * @return array
     * 
     * @throws ValidationException
     */
    public function login(string $email, string $password): array
    {
        $credentials = ['email' => $email, 'password' => $password];

        // Attempt authentication using the 'api' guard configured with jwt
        if (!$token = Auth::guard('api')->attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        $user = Auth::guard('api')->user();

        // Eager load roles & permissions for authorization checks
        $user->load('roles.permissions');

        return $this->formatTokenResponse((string) $token, $user);
    }

    /**
     * Invalidate current JWT token.
     */
    public function logout(): void
    {
        Auth::guard('api')->logout();
    }

    /**
     * Refresh the authenticated user's JWT token.
     * 
     * @return array
     */
    public function refresh(): array
    {
        $token = Auth::guard('api')->refresh();
        $user = Auth::guard('api')->user();
        
        if ($user) {
            $user->load('roles.permissions');
        }

        return $this->formatTokenResponse((string) $token, $user);
    }

    /**
     * Format JWT response.
     */
    protected function formatTokenResponse(string $token, $user): array
    {
        return [
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
            'user' => $user
        ];
    }
}
