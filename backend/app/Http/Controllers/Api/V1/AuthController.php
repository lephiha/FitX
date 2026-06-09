<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Actions\Auth\LoginAction;
use App\Actions\Auth\LogoutAction;
use App\Actions\Auth\RefreshTokenAction;
use App\Actions\Auth\GetMeAction;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    /**
     * Authenticate credentials and return token response.
     * 
     * @param LoginRequest $request
     * @param LoginAction $action
     * @return JsonResponse
     */
    public function login(LoginRequest $request, LoginAction $action): JsonResponse
    {
        $result = $action->execute(
            $request->input('email'),
            $request->input('password')
        );

        return $this->successResponse([
            'access_token' => $result['access_token'],
            'token_type' => $result['token_type'],
            'expires_in' => $result['expires_in'],
            'user' => new UserResource($result['user'])
        ], 'Login successful.');
    }

    /**
     * Invalidate current session token.
     * 
     * @param LogoutAction $action
     * @return JsonResponse
     */
    public function logout(LogoutAction $action): JsonResponse
    {
        $action->execute();
        return $this->successResponse(null, 'Successfully logged out.');
    }

    /**
     * Refresh the current session token.
     * 
     * @param RefreshTokenAction $action
     * @return JsonResponse
     */
    public function refresh(RefreshTokenAction $action): JsonResponse
    {
        $result = $action->execute();
        return $this->successResponse([
            'access_token' => $result['access_token'],
            'token_type' => $result['token_type'],
            'expires_in' => $result['expires_in'],
            'user' => new UserResource($result['user'])
        ], 'Token refreshed successfully.');
    }

    /**
     * Retrieve the currently authenticated user profile.
     * 
     * @param GetMeAction $action
     * @return JsonResponse
     */
    public function me(GetMeAction $action): JsonResponse
    {
        $user = $action->execute();
        if (!$user) {
            return $this->errorResponse('User profile not found.', 404);
        }
        return $this->successResponse(new UserResource($user), 'Profile retrieved successfully.');
    }
}
