<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool { return $user->isAdmin() && $user->is_active; }
    public function view(User $user, Employee $employee): bool
    {
        return $user->is_active && ($user->isAdmin() || ($user->isEmployee() && $employee->user_id === $user->id));
    }
    public function create(User $user): bool { return $user->isAdmin() && $user->is_active; }
    public function update(User $user, Employee $employee): bool
    {
        return $user->is_active && ($user->isAdmin() || ($user->isEmployee() && $employee->user_id === $user->id));
    }
    public function delete(User $user, Employee $employee): bool { return $user->isAdmin() && $user->is_active; }
}
