<?php

declare(strict_types=1);

namespace App\Http\Requests\Membership;

use App\Http\Requests\BaseApiRequest;

class FreezeMembershipRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'reason' => 'nullable|string',
        ];
    }
}
