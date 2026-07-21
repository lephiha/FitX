<?php

declare(strict_types=1);

namespace App\Actions\MembershipPlan;

use App\Actions\BaseAction;
use App\Services\MembershipPlanService;

class DeleteMembershipPlanAction extends BaseAction
{
    public function __construct(protected MembershipPlanService $planService)
    {
    }

    public function execute(string $id): bool
    {
        return $this->planService->deletePlan($id);
    }
}
