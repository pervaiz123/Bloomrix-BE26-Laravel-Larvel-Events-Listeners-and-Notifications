<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeManagementApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('employee-management-api-tests', ['*'])->plainTextToken;
        $this->withToken($token);
    }

    private function departmentRecord(string $name = 'Engineering'): Department
    {
        return Department::create([
            'name' => $name,
            'description' => $name.' department.',
        ]);
    }

    private function employeeRecord(?Department $department = null): Employee
    {
        $department ??= $this->departmentRecord();
        $user = User::factory()->create([
            'name' => 'Test Employee',
            'email' => fake()->unique()->safeEmail(),
        ]);

        return $user->employee()->create([
            'phone' => '03001234567',
            'department_id' => $department->id,
            'designation' => 'Software Engineer',
        ]);
    }

    public function test_employee_list_is_paginated_and_exposes_only_api_fields(): void
    {
        $this->employeeRecord();
        $this->employeeRecord($this->departmentRecord('Finance'));

        $response = $this->getJson('/api/v1/employees');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Employees retrieved successfully.')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.name', 'Test Employee');

        $employeeData = $response->json('data.0');
        $this->assertArrayNotHasKey('user_id', $employeeData);
        $this->assertArrayNotHasKey('password', $employeeData);
    }

    public function test_employee_details_return_nested_department_resource(): void
    {
        $employee = $this->employeeRecord();

        $this->getJson('/api/v1/employees/'.$employee->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $employee->id)
            ->assertJsonPath('data.department.name', 'Engineering')
            ->assertJsonPath('data.email', $employee->user->email);
    }

    public function test_employee_can_be_created_with_form_request_validation(): void
    {
        $department = $this->departmentRecord();

        $response = $this->postJson('/api/v1/employees', [
            'name' => 'New API Employee',
            'email' => 'api.employee@be24.test',
            'password' => 'StrongPass@123',
            'password_confirmation' => 'StrongPass@123',
            'phone' => '03001112222',
            'department_id' => $department->id,
            'designation' => 'Backend Developer',
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'New API Employee')
            ->assertJsonPath('data.department.id', $department->id);

        $this->assertDatabaseHas('users', ['email' => 'api.employee@be24.test', 'role' => 'employee']);
        $this->assertDatabaseHas('employees', [
            'department_id' => $department->id,
            'designation' => 'Backend Developer',
        ]);
    }

    public function test_employee_creation_returns_consistent_validation_errors(): void
    {
        $response = $this->postJson('/api/v1/employees', [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'short',
            'password_confirmation' => 'different',
            'department_id' => 9999,
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'The given data was invalid.')
            ->assertJsonStructure(['errors' => ['name', 'email', 'password', 'department_id', 'designation']]);
    }

    public function test_employee_can_be_updated(): void
    {
        $employee = $this->employeeRecord();
        $finance = $this->departmentRecord('Finance');

        $this->patchJson('/api/v1/employees/'.$employee->id, [
            'name' => 'Updated Employee',
            'email' => 'updated.employee@be24.test',
            'department_id' => $finance->id,
            'designation' => 'Senior Developer',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'Updated Employee')
            ->assertJsonPath('data.department.name', 'Finance')
            ->assertJsonPath('data.designation', 'Senior Developer');

        $this->assertDatabaseHas('users', [
            'id' => $employee->user_id,
            'email' => 'updated.employee@be24.test',
        ]);
        $this->assertDatabaseHas('employees', [
            'id' => $employee->id,
            'department_id' => $finance->id,
        ]);
    }

    public function test_employee_update_returns_form_request_validation_errors(): void
    {
        $employee = $this->employeeRecord();

        $this->patchJson('/api/v1/employees/'.$employee->id, [
            'email' => 'invalid-email',
            'department_id' => 9999,
        ])->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['email', 'department_id']]);

        $this->assertDatabaseHas('users', [
            'id' => $employee->user_id,
            'email' => $employee->user->email,
        ]);
    }

    public function test_employee_can_be_deleted(): void
    {
        $employee = $this->employeeRecord();
        $userId = $employee->user_id;

        $this->deleteJson('/api/v1/employees/'.$employee->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data', null);

        $this->assertDatabaseMissing('employees', ['id' => $employee->id]);
        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_invalid_employee_id_returns_json_not_found_response(): void
    {
        $this->getJson('/api/v1/employees/999999')
            ->assertNotFound()
            ->assertExactJson([
                'success' => false,
                'message' => 'The requested resource was not found.',
                'errors' => [],
            ]);
    }

    public function test_department_list_is_paginated(): void
    {
        $this->departmentRecord('Engineering');
        $this->departmentRecord('Finance');

        $this->getJson('/api/v1/departments')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.name', 'Engineering');
    }

    public function test_department_details_can_be_retrieved(): void
    {
        $department = $this->departmentRecord();

        $this->getJson('/api/v1/departments/'.$department->id)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.id', $department->id)
            ->assertJsonPath('data.name', 'Engineering');
    }

    public function test_employees_belonging_to_a_department_can_be_listed(): void
    {
        $department = $this->departmentRecord();
        $this->employeeRecord($department);
        $this->employeeRecord($department);
        $this->employeeRecord($this->departmentRecord('Finance'));

        $this->getJson('/api/v1/departments/'.$department->id.'/employees')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('data.0.department.name', 'Engineering');
    }

    public function test_invalid_department_id_returns_json_not_found_response(): void
    {
        $this->getJson('/api/v1/departments/999999')
            ->assertNotFound()
            ->assertExactJson([
                'success' => false,
                'message' => 'The requested resource was not found.',
                'errors' => [],
            ]);
    }
}
