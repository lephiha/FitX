<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\BaseAction;
use App\Services\BookingService;
use App\Models\Booking;

class CreateBookingAction extends BaseAction
{
    public function __construct(protected BookingService $bookingService)
    {
    }

    public function execute(array $data): Booking
    {
        return $this->bookingService->createBooking($data);
    }
}
