<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Actions\User\ListUsersAction;
use App\Actions\User\GetUserAction;
use App\Actions\User\CreateUserAction;
use App\Actions\User\UpdateUserAction;
use App\Actions\User\ActivateUserAction;
use App\Actions\User\DeactivateUserAction;
use App\Actions\User\ResetPasswordAction;
use App\Actions\User\AssignRoleAction;
use App\Actions\User\AssignBranchAction;
use App\Actions\User\DeleteUserAction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class UserController extends Controller
{
    /**
     * Retrieve a paginated list of users.
     */
    public function index(Request $request, ListUsersAction $action): JsonResponse
    {
        Gate::authorize('viewAny', User::class);

        $users = $action->execute(
            $request->query('search'),
            $request->query('role'),
            $request->query('branch_id'),
            $request->query('sort_by', 'created_at'),
            $request->query('sort_order', 'desc'),
            (int) $request->query('per_page', 15)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Users retrieved successfully.',
            'data' => UserResource::collection($users->items()),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ]
        ]);
    }

    /**
     * Store a newly created user.
     */
    public function store(StoreUserRequest $request, CreateUserAction $action): JsonResponse
    {
        Gate::authorize('create', User::class);

        $user = $action->execute($request->validated());

        return $this->successResponse(
            new UserResource($user),
            'User created successfully.',
            201
        );
    }

    /**
     * Retrieve a single user profile.
     */
    public function show(string $id, GetUserAction $action): JsonResponse
    {
        $user = $action->execute($id);
        
        Gate::authorize('view', $user);

        return $this->successResponse(
            new UserResource($user),
            'User retrieved successfully.'
        );
    }

    /**
     * Update an existing user.
     */
    public function update(string $id, UpdateUserRequest $request, UpdateUserAction $action, GetUserAction $getUserAction): JsonResponse
    {
        $user = $getUserAction->execute($id);
        
        Gate::authorize('update', $user);

        $updatedUser = $action->execute($id, $request->validated());

        return $this->successResponse(
            new UserResource($updatedUser),
            'User updated successfully.'
        );
    }

    /**
     * Activate a user account.
     */
    public function activate(string $id, ActivateUserAction $action, GetUserAction $getUserAction): JsonResponse
    {
        $user = $getUserAction->execute($id);
        
        Gate::authorize('update', $user);

        $updatedUser = $action->execute($id);

        return $this->successResponse(
            new UserResource($updatedUser),
            'User account activated successfully.'
        );
    }

    /**
     * Deactivate a user account (lock).
     */
    public function deactivate(string $id, DeactivateUserAction $action, GetUserAction $getUserAction): JsonResponse
    {
        $user = $getUserAction->execute($id);
        
        Gate::authorize('update', $user);

        $updatedUser = $action->execute($id);

        return $this->successResponse(
            new UserResource($updatedUser),
            'User account deactivated successfully.'
        );
    }

    /**
     * Reset a user password.
     */
    public function resetPassword(string $id, Request $request, ResetPasswordAction $action, GetUserAction $getUserAction): JsonResponse
    {
        $user = $getUserAction->execute($id);
        
        Gate::authorize('update', $user);

        $request->validate([
            'password' => 'required|string|min:6',
        ]);

        $updatedUser = $action->execute($id, $request->input('password'));

        return $this->successResponse(
            new UserResource($updatedUser),
            'User password reset successfully.'
        );
    }

    /**
     * Assign a role to a user.
     */
    public function assignRole(string $id, Request $request, AssignRoleAction $action, GetUserAction $getUserAction): JsonResponse
    {
        $user = $getUserAction->execute($id);
        
        Gate::authorize('update', $user);

        $request->validate([
            'role' => 'required|string|in:super_admin,manager,coach,member',
        ]);

        $updatedUser = $action->execute($id, $request->input('role'));

        return $this->successResponse(
            new UserResource($updatedUser),
            'User role assigned successfully.'
        );
    }

    /**
     * Assign a branch to a user.
     */
    public function assignBranch(string $id, Request $request, AssignBranchAction $action, GetUserAction $getUserAction): JsonResponse
    {
        $user = $getUserAction->execute($id);
        
        Gate::authorize('update', $user);

        $request->validate([
            'branch_id' => 'nullable|uuid|exists:branches,id',
        ]);

        $updatedUser = $action->execute($id, $request->input('branch_id'));

        return $this->successResponse(
            new UserResource($updatedUser),
            'User branch assigned successfully.'
        );
    }

    /**
     * Remove the specified user (Soft Delete).
     */
    public function destroy(string $id, DeleteUserAction $action, GetUserAction $getUserAction): JsonResponse
    {
        $user = $getUserAction->execute($id);
        
        Gate::authorize('delete', $user);

        $action->execute($id);

        return $this->successResponse(
            null,
            'User deleted successfully.'
        );
    }
}
