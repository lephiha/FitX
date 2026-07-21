<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BookingRepositoryInterface extends BaseRepositoryInterface
{
    /**
     * Search, filter, and paginate bookings.
     */
    public function getBookings(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        ?string $memberId = null,
        ?string $coachId = null,
        ?string $date = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator;
}
