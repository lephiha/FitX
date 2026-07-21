<?php

declare(strict_types=1);

namespace App\Actions\Membership;

use App\Actions\BaseAction;
use App\Services\MembershipService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListMembershipsAction extends BaseAction
{
    public function __construct(protected MembershipService $membershipService)
    {
    }

    public function execute(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        ?string $memberId = null,
        ?string $coachId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->membershipService->getMemberships($search, $status, $branchId, $memberId, $coachId, $sortBy, $sortOrder, $perPage);
    }
}
