<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\BaseAction;
use App\Services\BookingService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListBookingsAction extends BaseAction
{
    public function __construct(protected BookingService $bookingService)
    {
    }

    public function execute(
        ?string $search = null,
        ?string $status = null,
        ?string $branchId = null,
        ?string $memberId = null,
        ?string $coachId = null,
        ?string $date = null,
        string $sortBy = 'created_at',
        string $sortOrder = 'desc',
        int $perPage = 15
    ): LengthAwarePaginator {
        return $this->bookingService->getBookings($search, $status, $branchId, $memberId, $coachId, $date, $sortBy, $sortOrder, $perPage);
    }
}
