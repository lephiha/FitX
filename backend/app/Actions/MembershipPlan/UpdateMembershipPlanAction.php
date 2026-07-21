<?php

declare(strict_types=1);

namespace App\Actions\MembershipPlan;

use App\Actions\BaseAction;
use App\Services\MembershipPlanService;
use App\Models\MembershipPlan;

class UpdateMembershipPlanAction extends BaseAction
{
    public function __construct(protected MembershipPlanService $planService)
    {
    }

    public function execute(string $id, array $data): MembershipPlan
    {
        return $this->planService->updatePlan($id, $data);
    }
}
