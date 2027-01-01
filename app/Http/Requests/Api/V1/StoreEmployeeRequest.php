<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'designation' => ['required', 'string', 'max:100'],
            'joining_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'salary' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'employment_status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'on_leave'])],
        ];
    }
}
