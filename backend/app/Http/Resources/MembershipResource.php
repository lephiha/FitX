<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

class MembershipResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'contract_number' => $this->contract_number,
            'member_id' => $this->member_id,
            'package_id' => $this->package_id,
            'coach_id' => $this->coach_id,
            'price_paid' => $this->price_paid,
            'remaining_sessions' => $this->remaining_sessions,
            'start_date' => $this->start_date ? $this->start_date->format('Y-m-d') : null,
            'end_date' => $this->end_date ? $this->end_date->format('Y-m-d') : null,
            'status' => $this->status,
            'payment_status' => $this->payment_status,
            'notes' => $this->notes,
            'plan' => new MembershipPlanResource($this->whenLoaded('plan')),
            'member' => new MemberResource($this->whenLoaded('member')),
            'coach' => new UserResource($this->whenLoaded('coach')),
            'pauses' => $this->whenLoaded('pauses', function () {
                return $this->pauses->map(function ($pause) {
                    return [
                        'id' => $pause->id,
                        'member_package_id' => $pause->member_package_id,
                        'paused_from' => $pause->paused_from ? $pause->paused_from->format('Y-m-d') : null,
                        'paused_to' => $pause->paused_to ? $pause->paused_to->format('Y-m-d') : null,
                        'status' => $pause->status,
                        'reason' => $pause->reason,
                        'created_at' => $pause->created_at,
                        'updated_at' => $pause->updated_at,
                    ];
                });
            }),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
