<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

class EmployeeActivityNotification extends Notification
{
    public function __construct(
        public readonly string $event,
        public readonly string $title,
        public readonly string $message,
        public readonly int $employeeId,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'event' => $this->event,
            'title' => $this->title,
            'message' => $this->message,
            'employee_id' => $this->employeeId,
            'action_url' => route('employee.profile'),
        ];
    }
}
