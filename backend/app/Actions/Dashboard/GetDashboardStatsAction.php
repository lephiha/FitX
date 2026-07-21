<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Actions\BaseAction;
use App\Services\DashboardService;

class GetDashboardStatsAction extends BaseAction
{
    public function __construct(protected DashboardService $dashboardService)
    {
    }

    public function execute(?string $branchId = null): array
    {
        return $this->dashboardService->getStats($branchId);
    }
}
