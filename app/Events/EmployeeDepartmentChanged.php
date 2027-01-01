<?php

namespace App\Events;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EmployeeDepartmentChanged
{
    use Dispatchable, SerializesModels;

    public readonly ?string $oldDepartmentName;
    public readonly ?string $newDepartmentName;

    public function __construct(
        public Employee $employee,
        public ?int $oldDepartmentId,
        public ?int $newDepartmentId,
    ) {
        $employee->unsetRelation('department')->load('department:id,name');
        $this->newDepartmentName = $employee->department?->name;
        $this->oldDepartmentName = $oldDepartmentId
            ? Department::query()->whereKey($oldDepartmentId)->value('name')
            : null;
    }
}
