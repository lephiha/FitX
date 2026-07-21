<?php

declare(strict_types=1);

namespace App\Actions\Booking;

use App\Actions\BaseAction;
use App\Services\BookingService;
use App\Models\Booking;

class UpdateBookingAction extends BaseAction
{
    public function __construct(protected BookingService $bookingService)
    {
    }

    public function execute(string $id, array $data): Booking
    {
        return $this->bookingService->updateBooking($id, $data);
    }
}
