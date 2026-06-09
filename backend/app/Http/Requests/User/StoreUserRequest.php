<?php

declare(strict_types=1);

namespace App\Http\Requests\User;

use App\Http\Requests\BaseApiRequest;

class StoreUserRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'email' => 'required|string|email|max:100|unique:users,email',
            'password' => 'required|string|min:6',
            'name' => 'required|string|max:100',
            'phone' => 'required|string|max:20|unique:users,phone',
            'role' => 'required|string|in:super_admin,manager,coach,member',
            'status' => ['nullable', new \Illuminate\Validation\Rules\Enum(\App\Enums\Status::class)],
            'branch_id' => 'nullable|uuid|exists:branches,id',
        ];
    }
}
