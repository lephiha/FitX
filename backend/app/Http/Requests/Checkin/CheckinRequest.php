<?php

declare(strict_types=1);

namespace App\Http\Requests\Checkin;

use App\Http\Requests\BaseApiRequest;

class CheckinRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'member_id' => 'required|uuid|exists:members,id',
            'branch_id' => 'nullable|uuid|exists:branches,id',
        ];
    }
}
