<?php

namespace App\Listeners;

use App\Events\EmployeeDepartmentChanged;
use App\Notifications\EmployeeActivityNotification;

class NotifyEmployeeDepartmentAssigned
{
    public function handle(EmployeeDepartmentChanged $event): void
    {
        if ($event->newDepartmentId === null) {
            return;
        }

        $employee = $event->employee;
        $department = $event->newDepartmentName ?? 'a department';

        $employee->user?->notify(new EmployeeActivityNotification(
            'employee.department_assigned',
            'Department assigned',
            "You have been assigned to the {$department} department.",
            (int) $employee->getKey(),
        ));
    }
}
