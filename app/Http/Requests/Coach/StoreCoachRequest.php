<?php

declare(strict_types=1);

namespace App\Http\Requests\Coach;

use App\Http\Requests\BaseApiRequest;

class StoreCoachRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            // User attributes
            'email' => 'required|string|email|max:100|unique:users,email',
            'password' => 'required|string|min:6',
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:20|unique:users,phone',
            'branch_id' => 'nullable|uuid|exists:branches,id',

            // CoachProfile attributes
            'employee_code' => 'required|string|max:50|unique:coach_profiles,employee_code',
            'specialties' => 'nullable|array',
            'specialties.*' => 'string|max:100',
            'experience_years' => 'nullable|integer|min:0',
            'certifications' => 'nullable|array',
            'certifications.*' => 'string|max:200',
            'bio' => 'nullable|string',
            'avatar_url' => 'nullable|string|max:255',
            'rating' => 'nullable|numeric|between:0,5',
            'status' => 'nullable|string|in:active,inactive',
        ];
    }
}
