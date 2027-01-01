<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EmployeeIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->exists('department_id') && $this->exists('department_ids')) {
                    $validator->errors()->add(
                        'department_id',
                        'The department_id field cannot be combined with department_ids.'
                    );
                    $validator->errors()->add(
                        'department_ids',
                        'The department_ids field cannot be combined with department_id.'
                    );
                }
            },
        ];
    }

    public function rules(): array
    {
        $joiningDateToRules = ['sometimes', 'nullable', 'date_format:Y-m-d'];

        if ($this->filled('joining_date_from')) {
            $joiningDateToRules[] = 'after_or_equal:joining_date_from';
        }

        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:100'],
            'department_id' => [
                'sometimes',
                'integer',
                'min:1',
                'exists:departments,id',
            ],
            'department_ids' => [
                'sometimes',
                'array',
                'min:1',
                'max:50',
            ],
            'department_ids.*' => ['required', 'integer', 'distinct', 'exists:departments,id'],
            'designation' => ['sometimes', 'string', 'max:100'],
            'joining_date_from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'joining_date_to' => $joiningDateToRules,
            'employment_status' => [
                'sometimes',
                'string',
                Rule::in(['active', 'inactive', 'on_leave']),
            ],
            'sort_by' => ['sometimes', 'string', Rule::in(['name', 'joining_date', 'salary'])],
            'sort_direction' => ['sometimes', 'string', Rule::in(['asc', 'desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
