<?php

declare(strict_types=1);

namespace App\Http\Requests\Coach;

use App\Http\Requests\BaseApiRequest;
use App\Models\CoachProfile;

class UpdateCoachRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $coachId = $this->route('coach');
        $userId = null;

        if ($coachId instanceof CoachProfile) {
            $userId = $coachId->user_id;
            $coachId = $coachId->id;
        } elseif (!empty($coachId)) {
            $profile = CoachProfile::find($coachId);
            if ($profile) {
                $userId = $profile->user_id;
                $coachId = $profile->id;
            }
        }

        return [
            // User attributes
            'email' => 'required|string|email|max:100|unique:users,email,' . $userId . ',id',
            'password' => 'nullable|string|min:6',
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:20|unique:users,phone,' . $userId . ',id',
            'branch_id' => 'nullable|uuid|exists:branches,id',

            // CoachProfile attributes
            'employee_code' => 'required|string|max:50|unique:coach_profiles,employee_code,' . $coachId . ',id',
            'specialties' => 'nullable|array',
            'specialties.*' => 'string|max:100',
            'experience_years' => 'nullable|integer|min:0',
            'certifications' => 'nullable|array',
            'certifications.*' => 'string|max:200',
            'bio' => 'nullable|string',
            'avatar_url' => 'nullable|string|max:255',
            'rating' => 'nullable|numeric|between:0,5',
            'status' => 'required|string|in:active,inactive',
        ];
    }
}
