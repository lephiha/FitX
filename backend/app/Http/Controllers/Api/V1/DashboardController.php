<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Actions\Dashboard\GetDashboardStatsAction;
use App\Models\User; // We use User model for authorization mapping policy if needed
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    /**
     * Retrieve dashboard stats.
     */
    public function stats(Request $request, GetDashboardStatsAction $action): JsonResponse
    {
        // View dashboard stats validation (we check mapping on User or custom logic)
        Gate::authorize('viewStats', auth('api')->user());

        $stats = $action->execute($request->query('branch_id'));

        return response()->json([
            'status' => 'success',
            'message' => 'Dashboard statistics retrieved successfully.',
            'data' => $stats
        ]);
    }
}
