<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function profile(Request $request): View
    {
        $employee = $request->user()->employee()->firstOrCreate([]);
        $this->authorize('view', $employee);

        return view('employees.profile', [
            'employee' => $employee->load('department'),
            'departments' => Department::orderBy('name')->get(),
            'notifications' => $request->user()->notifications()->latest()->paginate(10),
            'unreadNotificationCount' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function index(): View
    {
        $this->authorize('viewAny', Employee::class);

        return view('employees.index', [
            'employees' => Employee::with(['user', 'department'])->latest()->get(),
        ]);
    }

    public function show(Employee $employee): View
    {
        $this->authorize('view', $employee);
        $employee->load(['user', 'department']);

        return view('employees.show', [
            'employee' => $employee,
            'departments' => Department::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $this->authorize('update', $employee);

        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:30'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'designation' => ['nullable', 'string', 'max:100'],
        ]);

        $employee->update($data);

        return back()->with('status', 'Employee record updated.');
    }
}
