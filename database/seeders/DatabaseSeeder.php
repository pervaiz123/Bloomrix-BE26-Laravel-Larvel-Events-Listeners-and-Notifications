<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Department::firstOrCreate(
            ['name' => 'Engineering'],
            ['description' => 'Software development and engineering.']
        );
        Department::firstOrCreate(
            ['name' => 'Human Resources'],
            ['description' => 'People operations and employee support.']
        );
        Department::firstOrCreate(
            ['name' => 'Finance'],
            ['description' => 'Financial planning and accounting.']
        );

        $admin = User::firstOrCreate(['email' => 'admin@be24.test'], [
            'name' => 'BE26 Administrator',
            'password' => Hash::make('Admin@12345'),
            'role' => 'admin',
            'is_active' => true,
        ]);
        $admin->forceFill(['role' => 'admin', 'is_active' => true])->save();

        $employee = User::firstOrCreate(['email' => 'employee@be24.test'], [
            'name' => 'BE26 Sample Employee',
            'password' => Hash::make('Employee@12345'),
            'role' => 'employee',
            'is_active' => true,
        ]);
        $engineering = Department::where('name', 'Engineering')->firstOrFail();
        $employeeProfile = $employee->employee()->firstOrCreate([], [
            'department_id' => $engineering->id,
            'designation' => 'Software Engineer',
            'joining_date' => '2024-01-15',
            'salary' => '85000.00',
            'employment_status' => 'active',
        ]);

        $employeeProfile->fill([
            'joining_date' => $employeeProfile->joining_date ?? '2024-01-15',
            'salary' => $employeeProfile->salary ?? '85000.00',
            'employment_status' => $employeeProfile->employment_status ?: 'active',
        ])->save();
    }
}
