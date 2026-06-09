<?php

declare(strict_types=1);

namespace App\Actions\Member;

use App\Actions\BaseAction;
use App\Services\MemberService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListMembersAction extends BaseAction
{
    public function __construct(protected MemberService $memberService)
    {
    }

    /**
     * Execute list members action.
     */
    public function execute(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        ?string $assignedCoachId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->memberService->getMembers(
            $search,
            $status,
            $branchId,
            $assignedCoachId,
            $sortBy,
            $sortOrder,
            $perPage
        );
    }
}
