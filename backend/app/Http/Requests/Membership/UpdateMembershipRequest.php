<?php

declare(strict_types=1);

namespace App\Http\Requests\Membership;

use App\Http\Requests\BaseApiRequest;

class UpdateMembershipRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'coach_id' => 'nullable|uuid|exists:users,id',
            'price_paid' => 'nullable|numeric|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'status' => 'nullable|string|in:pending,active,frozen,expired,cancelled',
            'payment_status' => 'nullable|string|in:pending,paid,partial,refunded',
            'notes' => 'nullable|string',
        ];
    }
}
