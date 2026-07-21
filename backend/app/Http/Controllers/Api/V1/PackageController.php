<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MembershipPlan\StoreMembershipPlanRequest;
use App\Http\Requests\MembershipPlan\UpdateMembershipPlanRequest;
use App\Http\Resources\MembershipPlanResource;
use App\Actions\MembershipPlan\ListMembershipPlansAction;
use App\Actions\MembershipPlan\GetMembershipPlanAction;
use App\Actions\MembershipPlan\CreateMembershipPlanAction;
use App\Actions\MembershipPlan\UpdateMembershipPlanAction;
use App\Actions\MembershipPlan\DeleteMembershipPlanAction;
use App\Models\MembershipPlan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class PackageController extends Controller
{
    /**
     * Retrieve a paginated list of membership plans.
     */
    public function index(Request $request, ListMembershipPlansAction $action): JsonResponse
    {
        Gate::authorize('viewAny', MembershipPlan::class);

        $plans = $action->execute(
            $request->query('search'),
            $request->query('status'),
            $request->query('branch_id'),
            $request->query('sort_by', 'created_at'),
            $request->query('sort_order', 'desc'),
            (int) $request->query('per_page', 15)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Membership plans retrieved successfully.',
            'data' => MembershipPlanResource::collection($plans->items()),
            'meta' => [
                'current_page' => $plans->currentPage(),
                'last_page' => $plans->lastPage(),
                'per_page' => $plans->perPage(),
                'total' => $plans->total(),
            ]
        ]);
    }

    /**
     * Store a newly created membership plan.
     */
    public function store(StoreMembershipPlanRequest $request, CreateMembershipPlanAction $action): JsonResponse
    {
        Gate::authorize('create', MembershipPlan::class);

        $plan = $action->execute($request->validated());

        return $this->successResponse(
            new MembershipPlanResource($plan),
            'Membership plan created successfully.',
            201
        );
    }

    /**
     * Retrieve a single membership plan.
     */
    public function show(string $id, GetMembershipPlanAction $action): JsonResponse
    {
        $plan = $action->execute($id);

        Gate::authorize('view', $plan);

        return $this->successResponse(
            new MembershipPlanResource($plan),
            'Membership plan retrieved successfully.'
        );
    }

    /**
     * Update an existing membership plan.
     */
    public function update(string $id, UpdateMembershipPlanRequest $request, UpdateMembershipPlanAction $action, GetMembershipPlanAction $getPlanAction): JsonResponse
    {
        $plan = $getPlanAction->execute($id);

        Gate::authorize('update', $plan);

        $updatedPlan = $action->execute($id, $request->validated());

        return $this->successResponse(
            new MembershipPlanResource($updatedPlan),
            'Membership plan updated successfully.'
        );
    }

    /**
     * Remove the specified membership plan (Soft Delete).
     */
    public function destroy(string $id, DeleteMembershipPlanAction $action, GetMembershipPlanAction $getPlanAction): JsonResponse
    {
        $plan = $getPlanAction->execute($id);

        Gate::authorize('delete', $plan);

        $action->execute($id);

        return $this->successResponse(
            null,
            'Membership plan deleted successfully.'
        );
    }
}
