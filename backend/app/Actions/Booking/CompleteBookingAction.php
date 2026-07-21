<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\BaseAction;
use App\Services\BookingService;
use App\Models\Booking;

class CompleteBookingAction extends BaseAction
{
    public function __construct(protected BookingService $bookingService)
    {
    }

    public function execute(string $id): Booking
    {
        return $this->bookingService->completeBooking($id);
    }
}
