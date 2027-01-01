<?php

namespace App\Listeners;

use App\Events\EmployeeCreated;
use App\Notifications\EmployeeActivityNotification;

class NotifyEmployeeCreated
{
    public function handle(EmployeeCreated $event): void
    {
        $employee = $event->employee;
        $employee->user?->notify(new EmployeeActivityNotification(
            'employee.created',
            'Employee registration completed',
            'Your employee profile has been created.',
            (int) $employee->getKey(),
        ));
    }
}
