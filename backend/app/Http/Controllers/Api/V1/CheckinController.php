<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkin\CheckinRequest;
use App\Http\Resources\MemberCheckinResource;
use App\Actions\Checkin\CheckinMemberAction;
use App\Actions\Checkin\ListCheckinsAction;
use App\Services\MemberCheckinService;
use App\Models\MemberCheckin;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class CheckinController extends Controller
{
    /**
     * Get list of check-in logs / history.
     */
    public function index(Request $request, ListCheckinsAction $action): JsonResponse
    {
        Gate::authorize('viewAny', MemberCheckin::class);

        $checkins = $action->execute(
            $request->query('search'),
            $request->query('branch_id'),
            $request->query('member_id'),
            $request->query('date'),
            $request->query('sort_by', 'checkin_time'),
            $request->query('sort_order', 'desc'),
            (int) $request->query('per_page', 15)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Check-in logs retrieved successfully.',
            'data' => MemberCheckinResource::collection($checkins->items()),
            'meta' => [
                'current_page' => $checkins->currentPage(),
                'last_page' => $checkins->lastPage(),
                'per_page' => $checkins->perPage(),
                'total' => $checkins->total(),
            ]
        ]);
    }

    /**
     * Record a new check-in for a member.
     */
    public function store(CheckinRequest $request, CheckinMemberAction $action): JsonResponse
    {
        Gate::authorize('create', MemberCheckin::class);

        $checkin = $action->execute($request->validated());

        return $this->successResponse(
            new MemberCheckinResource($checkin->load(['member', 'branch'])),
            'Member checked in successfully.',
            201
        );
    }

    /**
     * Record a check-out time.
     */
    public function checkout(string $id, MemberCheckinService $service): JsonResponse
    {
        $checkin = $service->checkoutMember($id);

        Gate::authorize('update', $checkin);

        return $this->successResponse(
            new MemberCheckinResource($checkin->load(['member', 'branch'])),
            'Member checked out successfully.'
        );
    }
}
