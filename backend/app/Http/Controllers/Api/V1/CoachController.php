<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Coach\StoreCoachRequest;
use App\Http\Requests\Coach\UpdateCoachRequest;
use App\Http\Resources\CoachResource;
use App\Actions\Coach\ListCoachesAction;
use App\Actions\Coach\GetCoachAction;
use App\Actions\Coach\CreateCoachAction;
use App\Actions\Coach\UpdateCoachAction as EditCoachAction;
use App\Actions\Coach\ActivateCoachAction;
use App\Actions\Coach\DeactivateCoachAction;
use App\Models\CoachProfile;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class CoachController extends Controller
{
    /**
     * Retrieve a paginated list of coaches.
     */
    public function index(Request $request, ListCoachesAction $action): JsonResponse
    {
        Gate::authorize('viewAny', CoachProfile::class);

        $coaches = $action->execute(
            $request->query('search'),
            $request->query('specialty'),
            $request->query('status'),
            $request->query('branch_id'),
            $request->query('sort_by', 'created_at'),
            $request->query('sort_order', 'desc'),
            (int) $request->query('per_page', 15)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Coaches retrieved successfully.',
            'data' => CoachResource::collection($coaches->items()),
            'meta' => [
                'current_page' => $coaches->currentPage(),
                'last_page' => $coaches->lastPage(),
                'per_page' => $coaches->perPage(),
                'total' => $coaches->total(),
            ]
        ]);
    }

    /**
     * Store a newly created coach.
     */
    public function store(StoreCoachRequest $request, CreateCoachAction $action): JsonResponse
    {
        Gate::authorize('create', CoachProfile::class);

        $profile = $action->execute($request->validated());
        $profile->load(['user', 'user.roles']);

        return $this->successResponse(
            new CoachResource($profile),
            'Coach profile created successfully.',
            201
        );
    }

    /**
     * Retrieve a single coach details.
     */
    public function show(string $id, GetCoachAction $action): JsonResponse
    {
        $profile = $action->execute($id);

        Gate::authorize('view', $profile);

        return $this->successResponse(
            new CoachResource($profile),
            'Coach profile retrieved successfully.'
        );
    }

    /**
     * Update an existing coach profile.
     */
    public function update(string $id, UpdateCoachRequest $request, EditCoachAction $action, GetCoachAction $getCoachAction): JsonResponse
    {
        $profile = $getCoachAction->execute($id);

        Gate::authorize('update', $profile);

        $updatedProfile = $action->execute($id, $request->validated());
        $updatedProfile->load(['user', 'user.roles']);

        return $this->successResponse(
            new CoachResource($updatedProfile),
            'Coach profile updated successfully.'
        );
    }

    /**
     * Activate a coach profile.
     */
    public function activate(string $id, ActivateCoachAction $action, GetCoachAction $getCoachAction): JsonResponse
    {
        $profile = $getCoachAction->execute($id);

        Gate::authorize('update', $profile);

        $updatedProfile = $action->execute($id);
        $updatedProfile->load(['user', 'user.roles']);

        return $this->successResponse(
            new CoachResource($updatedProfile),
            'Coach profile activated successfully.'
        );
    }

    /**
     * Deactivate a coach profile.
     */
    public function deactivate(string $id, DeactivateCoachAction $action, GetCoachAction $getCoachAction): JsonResponse
    {
        $profile = $getCoachAction->execute($id);

        Gate::authorize('update', $profile);

        $updatedProfile = $action->execute($id);
        $updatedProfile->load(['user', 'user.roles']);

        return $this->successResponse(
            new CoachResource($updatedProfile),
            'Coach profile deactivated successfully.'
        );
    }
}
