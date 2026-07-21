<?php

declare(strict_types=1);

namespace App\Http\Requests\Booking;

use App\Http\Requests\BaseApiRequest;

class StoreBookingRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'member_id' => 'required|uuid|exists:members,id',
            'coach_id' => 'required|uuid|exists:users,id',
            'coach_schedule_id' => 'required|uuid|exists:coach_schedules,id',
            'notes' => 'nullable|string',
        ];
    }
}
