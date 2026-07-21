<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;

class MemberCheckinResource extends BaseResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'member_id' => $this->member_id,
            'branch_id' => $this->branch_id,
            'checkin_time' => $this->checkin_time,
            'checkout_time' => $this->checkout_time,
            'member' => new MemberResource($this->whenLoaded('member')),
            'branch' => new BranchResource($this->whenLoaded('branch')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
