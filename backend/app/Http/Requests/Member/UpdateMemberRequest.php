<?php

declare(strict_types=1);

namespace App\Http\Requests\Member;

use App\Http\Requests\BaseApiRequest;

class UpdateMemberRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $memberId = $this->route('member');
        if (is_object($memberId)) {
            $memberId = $memberId->id;
        }

        return [
            'member_code' => 'required|string|max:50|unique:members,member_code,' . $memberId . ',id',
            'full_name' => 'required|string|max:100',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|string|email|max:100|unique:members,email,' . $memberId . ',id',
            'gender' => 'nullable|string|in:male,female,other',
            'date_of_birth' => 'nullable|date',
            'address' => 'nullable|string|max:255',
            'emergency_contact_name' => 'nullable|string|max:100',
            'emergency_contact_phone' => 'nullable|string|max:20',
            'avatar_url' => 'nullable|string|max:255',
            'status' => ['required', new \Illuminate\Validation\Rules\Enum(\App\Enums\Status::class)],
            'branch_id' => 'required|uuid|exists:branches,id',
            'assigned_coach_id' => 'nullable|uuid|exists:users,id',
            'notes' => 'nullable|string',
        ];
    }
}
