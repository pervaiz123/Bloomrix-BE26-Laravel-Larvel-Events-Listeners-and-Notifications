<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\User;

class EmployeeDocumentPolicy
{
    public function viewAny(User $user, Employee $employee): bool
    {
        return $this->canAccessEmployee($user, $employee);
    }

    public function create(User $user, Employee $employee): bool
    {
        return $this->canAccessEmployee($user, $employee);
    }

    public function view(User $user, EmployeeDocument $document): bool
    {
        return $this->canAccessEmployee($user, $document->employee);
    }

    public function download(User $user, EmployeeDocument $document): bool
    {
        return $this->canAccessEmployee($user, $document->employee);
    }

    public function delete(User $user, EmployeeDocument $document): bool
    {
        return $this->canAccessEmployee($user, $document->employee);
    }

    private function canAccessEmployee(User $user, Employee $employee): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return $user->isAdmin()
            || ($user->isEmployee() && (int) $employee->user_id === (int) $user->id);
    }
}
