<?php

declare(strict_types=1);

namespace App\Http\Requests\Membership;

use App\Http\Requests\BaseApiRequest;

class StoreMembershipRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'member_id' => 'required|uuid|exists:members,id',
            'package_id' => 'required|uuid|exists:membership_packages,id',
            'coach_id' => 'nullable|uuid|exists:users,id',
            'price_paid' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'payment_status' => 'nullable|string|in:pending,paid,partial,refunded',
            'notes' => 'nullable|string',
        ];
    }
}
