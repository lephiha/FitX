<?php

declare(strict_types=1);

namespace App\Http\Requests\MembershipPlan;

use App\Http\Requests\BaseApiRequest;

class StoreMembershipPlanRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'branch_id' => 'required|uuid|exists:branches,id',
            'name' => 'required|string|max:100',
            'description' => 'nullable|string',
            'duration_months' => 'required|integer|min:1',
            'sessions_count' => 'required|integer|min:0',
            'price' => 'required|numeric|min:0',
            'status' => ['nullable', new \Illuminate\Validation\Rules\Enum(\App\Enums\Status::class)],
        ];
    }
}
