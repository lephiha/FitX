<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MemberCheckinRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Search, filter, and paginate check-ins.
     */
    public function getCheckins(
        ?string $search = null,
        ?string $branchId = null,
        ?string $memberId = null,
        ?string $date = null,
        string $sortBy = 'checkin_time',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator;
}
