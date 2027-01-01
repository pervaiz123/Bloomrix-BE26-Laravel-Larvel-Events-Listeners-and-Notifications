<?php

namespace App\Events;

use App\Models\Employee;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EmployeeDeleted
{
    use Dispatchable, SerializesModels;

    public readonly int $employeeId;
    public readonly string $employeeName;
    public readonly string $employeeEmail;
    public readonly ?int $departmentId;
    public readonly ?string $departmentName;

    public function __construct(public Employee $employee)
    {
        $employee->unsetRelation('user')->unsetRelation('department');
        $employee->load(['user:id,name,email', 'department:id,name']);

        $this->employeeId = (int) $employee->getKey();
        $this->employeeName = $employee->user?->name ?? 'Deleted employee';
        $this->employeeEmail = $employee->user?->email ?? '';
        $this->departmentId = $employee->department_id === null ? null : (int) $employee->department_id;
        $this->departmentName = $employee->department?->name;
    }
}
