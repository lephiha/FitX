<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use App\Http\Requests\BaseApiRequest;

class UpdateUserRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $userId = $this->route('user');
        if ($userId instanceof \App\Models\User) {
            $userId = $userId->id;
        }

        return [
            'email' => 'required|string|email|max:100|unique:users,email,' . $userId . ',id',
            'password' => 'nullable|string|min:6',
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:20|unique:users,phone,' . $userId . ',id',
            'role' => 'required|string|in:super_admin,manager,coach,member',
            'status' => ['required', new \Illuminate\Validation\Rules\Enum(\App\Enums\Status::class)],
            'branch_id' => 'nullable|uuid|exists:branches,id',
        ];
    }
}
