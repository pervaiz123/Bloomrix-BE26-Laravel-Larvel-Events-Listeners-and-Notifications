<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Employee $employee */
        $employee = $this->route('employee');
        $presence = $this->isMethod('PUT') ? 'required' : 'sometimes';

        return [
            'name' => [$presence, 'string', 'max:255'],
            'email' => [
                $presence,
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($employee->user_id),
            ],
            'phone' => [$this->isMethod('PUT') ? 'present' : 'sometimes', 'nullable', 'string', 'max:30'],
            'department_id' => [$presence, 'integer', 'exists:departments,id'],
            'designation' => [$presence, 'string', 'max:100'],
            'joining_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'salary' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'employment_status' => ['sometimes', 'string', Rule::in(['active', 'inactive', 'on_leave'])],
        ];
    }
}
