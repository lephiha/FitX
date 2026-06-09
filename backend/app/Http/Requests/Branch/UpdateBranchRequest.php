<?php

declare(strict_types=1);

namespace App\Http\Requests\Branch;

use App\Http\Requests\BaseApiRequest;

class UpdateBranchRequest extends BaseApiRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $branchId = $this->route('branch');
        if ($branchId instanceof \App\Models\Branch) {
            $branchId = $branchId->id;
        }

        return [
            'code' => 'required|string|max:50|unique:branches,code,' . $branchId . ',id',
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:100',
            'address' => 'required|string',
            'status' => ['required', new \Illuminate\Validation\Rules\Enum(\App\Enums\Status::class)],
        ];
    }
}
