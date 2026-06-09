<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\CoachProfile;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface CoachProfileRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Search, filter, sort and paginate coaches.
     */
    public function getCoaches(
        ?string $search = null,
        ?string $specialty = null,
        ?string $status = null,
        ?string $branchId = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Find a coach profile by employee code.
     */
    public function findByEmployeeCode(string $code): ?CoachProfile;
}
