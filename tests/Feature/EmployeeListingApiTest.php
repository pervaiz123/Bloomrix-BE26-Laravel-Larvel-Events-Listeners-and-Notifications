<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeListingApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('employee-listing-tests', ['*'])->plainTextToken;
        $this->withToken($token);
    }

    private function department(string $name): Department
    {
        return Department::create([
            'name' => $name,
            'description' => $name.' department.',
        ]);
    }

    private function employee(
        string $name,
        string $email,
        Department $department,
        array $attributes = []
    ): Employee {
        $user = User::factory()->create([
            'name' => $name,
            'email' => $email,
        ]);

        return $user->employee()->create(array_merge([
            'department_id' => $department->id,
            'phone' => null,
            'designation' => 'Software Engineer',
            'joining_date' => '2024-01-15',
            'salary' => '85000.00',
            'employment_status' => 'active',
        ], $attributes));
    }

    public function test_search_matches_name_or_email_and_keeps_or_conditions_grouped(): void
    {
        $engineering = $this->department('Engineering');
        $humanResources = $this->department('Human Resources');

        $nameMatch = $this->employee(
            'Alex Smith',
            'alex.smith@example.test',
            $humanResources
        );
        $emailMatch = $this->employee(
            'Jordan Lee',
            'jordan.alex@example.test',
            $engineering
        );
        $this->employee('Taylor Brown', 'taylor@example.test', $engineering);

        $response = $this->getJson('/api/v1/employees?search=alex&department_id='.$engineering->id);

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $emailMatch->id);

        $this->getJson('/api/v1/employees?search=Alex%20Smith')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $nameMatch->id);
    }

    public function test_single_and_multiple_department_filters_are_supported(): void
    {
        $engineering = $this->department('Engineering');
        $finance = $this->department('Finance');
        $humanResources = $this->department('Human Resources');

        $engineeringEmployee = $this->employee('A Employee', 'a@example.test', $engineering);
        $financeEmployee = $this->employee('B Employee', 'b@example.test', $finance);
        $this->employee('C Employee', 'c@example.test', $humanResources);

        $this->getJson('/api/v1/employees?department_id='.$engineering->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $engineeringEmployee->id);

        $query = http_build_query([
            'department_ids' => [$engineering->id, $finance->id],
        ]);

        $this->getJson('/api/v1/employees?'.$query)
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonFragment(['id' => $engineeringEmployee->id])
            ->assertJsonFragment(['id' => $financeEmployee->id]);
    }

    public function test_designation_date_range_and_employment_status_filters_can_be_combined(): void
    {
        $engineering = $this->department('Engineering');
        $matching = $this->employee(
            'Matching Employee',
            'matching@example.test',
            $engineering,
            [
                'designation' => 'Senior Developer',
                'joining_date' => '2024-06-15',
                'employment_status' => 'active',
            ]
        );

        $this->employee(
            'Wrong Status',
            'wrong.status@example.test',
            $engineering,
            [
                'designation' => 'Senior Developer',
                'joining_date' => '2024-06-15',
                'employment_status' => 'inactive',
            ]
        );
        $this->employee(
            'Wrong Date',
            'wrong.date@example.test',
            $engineering,
            [
                'designation' => 'Senior Developer',
                'joining_date' => '2023-06-15',
                'employment_status' => 'active',
            ]
        );
        $this->employee(
            'Wrong Designation',
            'wrong.designation@example.test',
            $engineering,
            [
                'designation' => 'QA Engineer',
                'joining_date' => '2024-06-15',
                'employment_status' => 'active',
            ]
        );

        $this->getJson('/api/v1/employees?'.http_build_query([
            'department_id' => $engineering->id,
            'designation' => 'Senior Developer',
            'joining_date_from' => '2024-01-01',
            'joining_date_to' => '2024-12-31',
            'employment_status' => 'active',
        ]))
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $matching->id);
    }

    public function test_employee_listing_can_be_sorted_by_name_joining_date_and_salary(): void
    {
        $engineering = $this->department('Engineering');
        $charlie = $this->employee('Charlie', 'charlie@example.test', $engineering, [
            'joining_date' => '2023-01-01',
            'salary' => '50000.00',
        ]);
        $alice = $this->employee('Alice', 'alice@example.test', $engineering, [
            'joining_date' => '2025-01-01',
            'salary' => '90000.00',
        ]);
        $bob = $this->employee('Bob', 'bob@example.test', $engineering, [
            'joining_date' => '2024-01-01',
            'salary' => '70000.00',
        ]);

        $this->getJson('/api/v1/employees?sort_by=name&sort_direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $alice->id)
            ->assertJsonPath('data.1.id', $bob->id)
            ->assertJsonPath('data.2.id', $charlie->id);

        $this->getJson('/api/v1/employees?sort_by=joining_date&sort_direction=asc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $charlie->id)
            ->assertJsonPath('data.1.id', $bob->id)
            ->assertJsonPath('data.2.id', $alice->id);

        $this->getJson('/api/v1/employees?sort_by=salary&sort_direction=desc')
            ->assertOk()
            ->assertJsonPath('data.0.id', $alice->id)
            ->assertJsonPath('data.1.id', $bob->id)
            ->assertJsonPath('data.2.id', $charlie->id);
    }

    public function test_employee_listing_returns_department_designation_and_listing_fields(): void
    {
        $engineering = $this->department('Engineering');
        $employee = $this->employee('Resource Employee', 'resource@example.test', $engineering, [
            'designation' => 'Backend Developer',
            'joining_date' => '2025-03-10',
            'salary' => '97500.50',
            'employment_status' => 'active',
        ]);

        $this->getJson('/api/v1/employees')
            ->assertOk()
            ->assertJsonPath('data.0.id', $employee->id)
            ->assertJsonPath('data.0.department.name', 'Engineering')
            ->assertJsonPath('data.0.designation', 'Backend Developer')
            ->assertJsonPath('data.0.joining_date', '2025-03-10')
            ->assertJsonPath('data.0.salary', '97500.50')
            ->assertJsonPath('data.0.employment_status', 'active');
    }

    public function test_employee_create_and_update_accept_listing_fields(): void
    {
        $engineering = $this->department('Engineering');

        $response = $this->postJson('/api/v1/employees', [
            'name' => 'Created Listing Employee',
            'email' => 'created.listing@example.test',
            'password' => 'StrongPass@123',
            'password_confirmation' => 'StrongPass@123',
            'department_id' => $engineering->id,
            'designation' => 'API Developer',
            'joining_date' => '2025-04-15',
            'salary' => 91000,
            'employment_status' => 'on_leave',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.joining_date', '2025-04-15')
            ->assertJsonPath('data.salary', '91000.00')
            ->assertJsonPath('data.employment_status', 'on_leave');

        $employeeId = $response->json('data.id');

        $this->patchJson('/api/v1/employees/'.$employeeId, [
            'joining_date' => '2025-05-01',
            'salary' => 95000,
            'employment_status' => 'active',
        ])
            ->assertOk()
            ->assertJsonPath('data.joining_date', '2025-05-01')
            ->assertJsonPath('data.salary', '95000.00')
            ->assertJsonPath('data.employment_status', 'active');
    }

    public function test_employee_listing_supports_configurable_page_size_and_consistent_metadata(): void
    {
        $engineering = $this->department('Engineering');

        foreach (range(1, 5) as $number) {
            $this->employee(
                'Employee '.$number,
                'employee'.$number.'@example.test',
                $engineering
            );
        }

        $this->getJson('/api/v1/employees?per_page=2&page=2')
            ->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonCount(2, 'data')
            ->assertJsonStructure(['links' => ['first', 'last', 'prev', 'next']]);
    }

    public function test_invalid_employee_listing_parameters_return_validation_errors(): void
    {
        $this->getJson('/api/v1/employees?'.http_build_query([
            'sort_by' => 'created_at',
            'sort_direction' => 'sideways',
            'employment_status' => 'terminated',
            'per_page' => 101,
            'page' => 0,
        ]))
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'The given data was invalid.')
            ->assertJsonStructure([
                'errors' => [
                    'sort_by',
                    'sort_direction',
                    'employment_status',
                    'per_page',
                    'page',
                ],
            ]);
    }

    public function test_invalid_department_and_reversed_joining_date_filters_are_rejected(): void
    {
        $this->getJson('/api/v1/employees?department_id=999999')
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['department_id']]);

        $this->getJson('/api/v1/employees?'.http_build_query([
            'joining_date_from' => '2025-12-31',
            'joining_date_to' => '2025-01-01',
        ]))
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['joining_date_to']]);
    }

    public function test_single_and_multiple_department_parameters_cannot_be_used_together(): void
    {
        $engineering = $this->department('Engineering');
        $finance = $this->department('Finance');

        $this->getJson('/api/v1/employees?'.http_build_query([
            'department_id' => $engineering->id,
            'department_ids' => [$finance->id],
        ]))
            ->assertUnprocessable()
            ->assertJsonStructure(['errors' => ['department_id', 'department_ids']]);
    }
}
