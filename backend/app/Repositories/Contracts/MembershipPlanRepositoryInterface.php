<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MembershipPlanRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Search, filter, and paginate membership plans.
     */
    public function getPlans(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator;
}
