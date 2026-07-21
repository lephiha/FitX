<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\BaseAction;
use App\Services\BookingService;

class DeleteBookingAction extends BaseAction
{
    public function __construct(protected BookingService $bookingService)
    {
    }

    public function execute(string $id): bool
    {
        return $this->bookingService->deleteBooking($id);
    }
}
