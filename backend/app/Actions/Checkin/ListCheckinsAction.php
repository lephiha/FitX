<?php

declare(strict_types=1);

namespace App\Actions\Checkin;

use App\Actions\BaseAction;
use App\Services\MemberCheckinService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListCheckinsAction extends BaseAction
{
    public function __construct(protected MemberCheckinService $checkinService)
    {
    }

    public function execute(
        ?string $search = null,
        ?string $branchId = null,
        ?string $memberId = null,
        ?string $date = null,
        string $sortBy = 'checkin_time',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->checkinService->getCheckins($search, $branchId, $memberId, $date, $sortBy, $sortOrder, $perPage);
    }
}
