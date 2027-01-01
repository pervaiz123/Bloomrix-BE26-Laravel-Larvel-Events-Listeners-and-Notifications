<?php

namespace App\Listeners;

use App\Events\EmployeeCreated;
use App\Events\EmployeeDeleted;
use App\Events\EmployeeDepartmentChanged;
use App\Events\EmployeeUpdated;
use App\Models\Employee;
use App\Models\EmployeeActivity;
use Illuminate\Support\Facades\Auth;

class LogEmployeeActivity
{
    public function handle(
        EmployeeCreated|EmployeeUpdated|EmployeeDeleted|EmployeeDepartmentChanged $event
    ): void {
        $employee = $event->employee;

        if ($event instanceof EmployeeUpdated
            && array_diff(array_keys($event->changes), ['department_id']) === []) {
            return;
        }

        if ($event instanceof EmployeeDeleted) {
            $employeeId = $event->employeeId;
            $employeeName = $event->employeeName;
            $employeeEmail = $event->employeeEmail;
            $action = 'employee.deleted';
            $description = "Employee {$employeeName} was deleted.";
            $properties = ['department_id' => $event->departmentId];
        } elseif ($event instanceof EmployeeDepartmentChanged) {
            $employeeId = (int) $employee->getKey();
            $employeeName = $employee->user?->name ?? 'Employee';
            $employeeEmail = $employee->user?->email ?? '';
            $action = 'employee.department_changed';
            $description = $event->newDepartmentName
                ? "Employee {$employeeName} was assigned to {$event->newDepartmentName}."
                : "Employee {$employeeName} was removed from a department.";
            $properties = [
                'old_department_id' => $event->oldDepartmentId,
                'old_department_name' => $event->oldDepartmentName,
                'new_department_id' => $event->newDepartmentId,
                'new_department_name' => $event->newDepartmentName,
            ];
        } elseif ($event instanceof EmployeeCreated) {
            $employeeId = (int) $employee->getKey();
            $employeeName = $employee->user?->name ?? 'Employee';
            $employeeEmail = $employee->user?->email ?? '';
            $action = 'employee.created';
            $description = "Employee {$employeeName} was created.";
            $properties = [
                'department_id' => $employee->department_id,
                'designation' => $employee->designation,
            ];
        } else {
            $employeeId = (int) $employee->getKey();
            $employeeName = $employee->user?->name ?? 'Employee';
            $employeeEmail = $employee->user?->email ?? '';
            $action = 'employee.updated';
            $description = "Employee {$employeeName} profile was updated.";
            $properties = ['changes' => $event->changes];
        }

        EmployeeActivity::query()->create([
            'employee_id' => $employeeId,
            'actor_id' => Auth::id() ?? $employee->user_id,
            'employee_name' => $employeeName,
            'employee_email' => $employeeEmail,
            'action' => $action,
            'description' => $description,
            'properties' => $properties,
        ]);
    }
}
