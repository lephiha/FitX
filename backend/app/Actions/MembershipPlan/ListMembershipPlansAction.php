<?php

declare(strict_types=1);

namespace App\Actions\MembershipPlan;

use App\Actions\BaseAction;
use App\Services\MembershipPlanService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListMembershipPlansAction extends BaseAction
{
    public function __construct(protected MembershipPlanService $planService)
    {
    }

    public function execute(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->planService->getPlans($search, $status, $branchId, $sortBy, $sortOrder, $perPage);
    }
}
