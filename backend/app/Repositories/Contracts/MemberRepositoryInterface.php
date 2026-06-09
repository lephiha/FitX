<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MemberRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Search, filter, sort and paginate members.
     *
     * @param string|null $search
     * @param string|null $status
     * @param string|null $branchId
     * @param string|null $assignedCoachId
     * @param string $sortBy
     * @param string $sortOrder
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getMembers(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        ?string $assignedCoachId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator;
}
