<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\StoreBranchRequest;
use App\Http\Requests\Branch\UpdateBranchRequest;
use App\Http\Resources\BranchResource;
use App\Actions\Branch\ListBranchesAction;
use App\Actions\Branch\GetBranchAction;
use App\Actions\Branch\CreateBranchAction;
use App\Actions\Branch\UpdateBranchAction;
use App\Actions\Branch\DeleteBranchAction;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class BranchController extends Controller
{
    /**
     * Retrieve a paginated list of branches.
     */
    public function index(Request $request, ListBranchesAction $action): JsonResponse
    {
        Gate::authorize('viewAny', Branch::class);

        $branches = $action->execute(
            $request->query('search'),
            $request->query('status'),
            $request->query('sort_by', 'created_at'),
            $request->query('sort_order', 'desc'),
            (int) $request->query('per_page', 15)
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Branches retrieved successfully.',
            'data' => BranchResource::collection($branches->items()),
            'meta' => [
                'current_page' => $branches->currentPage(),
                'last_page' => $branches->lastPage(),
                'per_page' => $branches->perPage(),
                'total' => $branches->total(),
            ]
        ]);
    }

    /**
     * Store a newly created branch.
     */
    public function store(StoreBranchRequest $request, CreateBranchAction $action): JsonResponse
    {
        Gate::authorize('create', Branch::class);

        $branch = $action->execute($request->validated());

        return $this->successResponse(
            new BranchResource($branch),
            'Branch created successfully.',
            201
        );
    }

    /**
     * Retrieve a single branch by ID.
     */
    public function show(string $id, GetBranchAction $action): JsonResponse
    {
        Gate::authorize('view', Branch::class);

        $branch = $action->execute($id);

        return $this->successResponse(
            new BranchResource($branch),
            'Branch retrieved successfully.'
        );
    }

    /**
     * Update an existing branch.
     */
    public function update(string $id, UpdateBranchRequest $request, UpdateBranchAction $action): JsonResponse
    {
        Gate::authorize('update', Branch::class);

        $branch = $action->execute($id, $request->validated());

        return $this->successResponse(
            new BranchResource($branch),
            'Branch updated successfully.'
        );
    }

    /**
     * Remove the specified branch (Soft Delete).
     */
    public function destroy(string $id, DeleteBranchAction $action): JsonResponse
    {
        Gate::authorize('delete', Branch::class);

        $action->execute($id);

        return $this->successResponse(
            null,
            'Branch deleted successfully.'
        );
    }
}
