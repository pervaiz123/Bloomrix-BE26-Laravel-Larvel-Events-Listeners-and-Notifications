<?php

namespace App\Listeners;

use App\Events\EmployeeUpdated;
use App\Notifications\EmployeeActivityNotification;

class NotifyEmployeeProfileUpdated
{
    public function handle(EmployeeUpdated $event): void
    {
        if (array_diff(array_keys($event->changes), ['department_id']) === []) {
            return;
        }

        $employee = $event->employee;
        $employee->user?->notify(new EmployeeActivityNotification(
            'employee.updated',
            'Profile updated',
            'Your employee profile has been updated.',
            (int) $employee->getKey(),
        ));
    }
}
