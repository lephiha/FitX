<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Membership\StoreMembershipRequest;
use App\Http\Requests\Membership\UpdateMembershipRequest;
use App\Http\Requests\Membership\RenewMembershipRequest;
use App\Http\Requests\Membership\FreezeMembershipRequest;
use App\Http\Resources\MembershipResource;
use App\Actions\Membership\ListMembershipsAction;
use App\Actions\Membership\GetMembershipAction;
use App\Actions\Membership\CreateMembershipAction;
use App\Actions\Membership\UpdateMembershipAction;
use App\Actions\Membership\RenewMembershipAction;
use App\Actions\Membership\FreezeMembershipAction;
use App\Actions\Membership\UnfreezeMembershipAction;
use App\Actions\Membership\CancelMembershipAction;
use App\Actions\Membership\DeleteMembershipAction;
use App\Models\Membership;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class MembershipController extends Controller
{
    /**
     * Retrieve a paginated list of memberships.
     */
    public function index(Request $request, ListMembershipsAction $action): JsonResponse
    {
        Gate::authorize('viewAny', Membership::class);

        $memberships = $action->execute(
            $request->query('search'),
            $request->query('status'),
            $request->query('branch_id'),
            $request->query('member_id'),
            $request->query('coach_id'),
            $request->query('sort_by', 'created_at'),
            $request->query('sort_order', 'desc'),
            (int) $request->query('per_page', 15)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Memberships retrieved successfully.',
            'data' => MembershipResource::collection($memberships->items()),
            'meta' => [
                'current_page' => $memberships->currentPage(),
                'last_page' => $memberships->lastPage(),
                'per_page' => $memberships->perPage(),
                'total' => $memberships->total(),
            ]
        ]);
    }

    /**
     * Store a newly created membership.
     */
    public function store(StoreMembershipRequest $request, CreateMembershipAction $action): JsonResponse
    {
        Gate::authorize('create', Membership::class);

        $membership = $action->execute($request->validated());

        return $this->successResponse(
            new MembershipResource($membership->load(['plan', 'member', 'coach'])),
            'Membership created successfully.',
            201
        );
    }

    /**
     * Retrieve a single membership details.
     */
    public function show(string $id, GetMembershipAction $action): JsonResponse
    {
        $membership = $action->execute($id);

        Gate::authorize('view', $membership);

        return $this->successResponse(
            new MembershipResource($membership->load(['plan', 'member', 'coach', 'pauses'])),
            'Membership retrieved successfully.'
        );
    }

    /**
     * Update an existing membership details.
     */
    public function update(string $id, UpdateMembershipRequest $request, UpdateMembershipAction $action, GetMembershipAction $getMembershipAction): JsonResponse
    {
        $existing = $getMembershipAction->execute($id);

        Gate::authorize('update', $existing);

        $updated = $action->execute($id, $request->validated());

        return $this->successResponse(
            new MembershipResource($updated->load(['plan', 'member', 'coach'])),
            'Membership updated successfully.'
        );
    }

    /**
     * Renew an existing membership.
     */
    public function renew(string $id, RenewMembershipRequest $request, RenewMembershipAction $action, GetMembershipAction $getMembershipAction): JsonResponse
    {
        $existing = $getMembershipAction->execute($id);

        Gate::authorize('update', $existing);

        $renewed = $action->execute($id, $request->validated());

        return $this->successResponse(
            new MembershipResource($renewed->load(['plan', 'member', 'coach'])),
            'Membership renewed successfully.'
        );
    }

    /**
     * Freeze (pause) a membership.
     */
    public function freeze(string $id, FreezeMembershipRequest $request, FreezeMembershipAction $action, GetMembershipAction $getMembershipAction): JsonResponse
    {
        $membership = $getMembershipAction->execute($id);

        Gate::authorize('pause', $membership);

        $frozen = $action->execute($id, $request->input('reason'));

        return $this->successResponse(
            new MembershipResource($frozen->load(['plan', 'member', 'coach', 'pauses'])),
            'Membership frozen successfully.'
        );
    }

    /**
     * Unfreeze (resume) a membership and recalculate expiration.
     */
    public function unfreeze(string $id, UnfreezeMembershipAction $action, GetMembershipAction $getMembershipAction): JsonResponse
    {
        $membership = $getMembershipAction->execute($id);

        Gate::authorize('update', $membership);

        $resumed = $action->execute($id);

        return $this->successResponse(
            new MembershipResource($resumed->load(['plan', 'member', 'coach', 'pauses'])),
            'Membership unfrozen successfully.'
        );
    }

    /**
     * Delete the specified membership (soft delete).
     */
    public function destroy(string $id, DeleteMembershipAction $action, GetMembershipAction $getMembershipAction): JsonResponse
    {
        $membership = $getMembershipAction->execute($id);

        Gate::authorize('delete', $membership);

        $action->execute($id);

        return $this->successResponse(
            null,
            'Membership deleted successfully.'
        );
    }

    /**
     * Cancel the specified membership (sets status to cancelled).
     */
    public function cancel(string $id, CancelMembershipAction $action, GetMembershipAction $getMembershipAction): JsonResponse
    {
        $membership = $getMembershipAction->execute($id);

        Gate::authorize('update', $membership);

        $cancelled = $action->execute($id);

        return $this->successResponse(
            new MembershipResource($cancelled->load(['plan', 'member', 'coach'])),
            'Membership cancelled successfully.'
        );
    }
}
