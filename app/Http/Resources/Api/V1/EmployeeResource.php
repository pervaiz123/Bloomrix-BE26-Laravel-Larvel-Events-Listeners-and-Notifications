<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->whenLoaded('user', fn () => $this->user->name),
            'email' => $this->whenLoaded('user', fn () => $this->user->email),
            'phone' => $this->phone,
            'designation' => $this->designation,
            'joining_date' => $this->joining_date?->toDateString(),
            'salary' => $this->salary,
            'employment_status' => $this->employment_status,
            'department' => new DepartmentResource($this->whenLoaded('department')),
        ];
    }
}
