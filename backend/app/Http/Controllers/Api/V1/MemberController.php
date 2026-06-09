<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\StoreMemberRequest;
use App\Http\Requests\Member\UpdateMemberRequest;
use App\Http\Resources\MemberResource;
use App\Actions\Member\ListMembersAction;
use App\Actions\Member\GetMemberAction;
use App\Actions\Member\CreateMemberAction;
use App\Actions\Member\UpdateMemberAction;
use App\Actions\Member\DeleteMemberAction;
use App\Actions\Member\AssignCoachAction;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class MemberController extends Controller
{
    /**
     * Retrieve a paginated list of members.
     */
    public function index(Request $request, ListMembersAction $action): JsonResponse
    {
        Gate::authorize('viewAny', Member::class);

        $members = $action->execute(
            $request->query('search'),
            $request->query('status'),
            $request->query('branch_id'),
            $request->query('assigned_coach_id'),
            $request->query('sort_by', 'created_at'),
            $request->query('sort_order', 'desc'),
            (int) $request->query('per_page', 15)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Members retrieved successfully.',
            'data' => MemberResource::collection($members->items()),
            'meta' => [
                'current_page' => $members->currentPage(),
                'last_page' => $members->lastPage(),
                'per_page' => $members->perPage(),
                'total' => $members->total(),
            ]
        ]);
    }

    /**
     * Store a newly created member.
     */
    public function store(StoreMemberRequest $request, CreateMemberAction $action): JsonResponse
    {
        Gate::authorize('create', Member::class);

        $member = $action->execute($request->validated());

        return $this->successResponse(
            new MemberResource($member),
            'Member created successfully.',
            201
        );
    }

    /**
     * Retrieve a single member profile.
     */
    public function show(string $id, GetMemberAction $action): JsonResponse
    {
        $member = $action->execute($id);

        Gate::authorize('view', $member);

        return $this->successResponse(
            new MemberResource($member),
            'Member retrieved successfully.'
        );
    }

    /**
     * Update an existing member.
     */
    public function update(string $id, UpdateMemberRequest $request, UpdateMemberAction $action, GetMemberAction $getMemberAction): JsonResponse
    {
        $member = $getMemberAction->execute($id);

        Gate::authorize('update', $member);

        $updatedMember = $action->execute($id, $request->validated());

        return $this->successResponse(
            new MemberResource($updatedMember),
            'Member updated successfully.'
        );
    }

    /**
     * Remove the specified member (Soft Delete).
     */
    public function destroy(string $id, DeleteMemberAction $action, GetMemberAction $getMemberAction): JsonResponse
    {
        $member = $getMemberAction->execute($id);

        Gate::authorize('delete', $member);

        $action->execute($id);

        return $this->successResponse(
            null,
            'Member deleted successfully.'
        );
    }

    /**
     * Assign a coach to a member.
     */
    public function assignCoach(string $id, Request $request, AssignCoachAction $action, GetMemberAction $getMemberAction): JsonResponse
    {
        $member = $getMemberAction->execute($id);

        Gate::authorize('assignCoach', $member);

        $request->validate([
            'assigned_coach_id' => 'nullable|uuid|exists:users,id',
        ]);

        $updatedMember = $action->execute($id, $request->input('assigned_coach_id'));

        return $this->successResponse(
            new MemberResource($updatedMember),
            'Coach assigned successfully.'
        );
    }
}
