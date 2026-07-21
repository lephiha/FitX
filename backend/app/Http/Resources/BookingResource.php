<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

class BookingResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'coach_id' => $this->coach_id,
            'coach_schedule_id' => $this->coach_schedule_id,
            'membership_id' => $this->membership_id,
            'booking_date' => $this->booking_date ? $this->booking_date->format('Y-m-d') : null,
            'status' => $this->status ? $this->status->value : null,
            'notes' => $this->notes,

            // Status transition timestamps
            'confirmed_at' => $this->confirmed_at ? $this->confirmed_at->toDateTimeString() : null,
            'checked_in_at' => $this->checked_in_at ? $this->checked_in_at->toDateTimeString() : null,
            'completed_at' => $this->completed_at ? $this->completed_at->toDateTimeString() : null,
            'cancelled_at' => $this->cancelled_at ? $this->cancelled_at->toDateTimeString() : null,

            // Snapshots
            'coach_snapshot' => $this->coach_snapshot,
            'member_snapshot' => $this->member_snapshot,
            'membership_snapshot' => $this->membership_snapshot,

            // Relations
            'member' => new MemberResource($this->whenLoaded('member')),
            'coach' => new UserResource($this->whenLoaded('coach')),
            'schedule' => $this->whenLoaded('schedule'),
            'membership' => new MembershipResource($this->whenLoaded('membership')),

            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
