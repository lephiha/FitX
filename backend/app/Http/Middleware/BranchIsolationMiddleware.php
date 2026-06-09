<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Database\Eloquent\Model;

class BranchIsolationMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Branch Isolation applies to 'manager' role
        if ($user && $user->role === 'manager') {
            $managerBranchId = $user->branch_id;

            if (empty($managerBranchId)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Forbidden. Manager has no branch assigned.'
                ], Response::HTTP_FORBIDDEN);
            }

            // 1. Verify bound route parameters (e.g., /api/v1/members/{member})
            foreach ($request->route()->parameters() as $parameter) {
                if ($parameter instanceof Model) {
                    if (isset($parameter->branch_id) && $parameter->branch_id !== $managerBranchId) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Forbidden. You do not have access to this branch resource.'
                        ], Response::HTTP_FORBIDDEN);
                    }
                }
            }

            // 2. Enforce branch_id matches manager's branch_id when passed in payload or query params
            if ($request->has('branch_id')) {
                if ($request->input('branch_id') !== $managerBranchId) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Forbidden. You can only perform actions for your assigned branch.'
                    ], Response::HTTP_FORBIDDEN);
                }
            }
        }

        return $next($request);
    }
}
