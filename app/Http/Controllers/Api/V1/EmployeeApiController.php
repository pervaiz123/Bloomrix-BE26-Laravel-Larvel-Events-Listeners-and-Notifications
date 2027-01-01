<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\EmployeeUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\EmployeeIndexRequest;
use App\Http\Requests\Api\V1\StoreEmployeeRequest;
use App\Http\Requests\Api\V1\UpdateEmployeeRequest;
use App\Http\Resources\Api\V1\EmployeeResource;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class EmployeeApiController extends Controller
{
    public function index(EmployeeIndexRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Employee::class);

        $filters = $request->validated();
        $employeesQuery = Employee::query()
            ->with(['user:id,name,email', 'department:id,name,description']);

        if (($filters['search'] ?? '') !== '') {
            $search = $filters['search'];

            $employeesQuery->whereHas('user', function (Builder $userQuery) use ($search): void {
                $userQuery->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            });
        }

        if (isset($filters['department_id'])) {
            $employeesQuery->where('department_id', $filters['department_id']);
        } elseif (isset($filters['department_ids'])) {
            $employeesQuery->whereIn('department_id', $filters['department_ids']);
        }

        if (isset($filters['designation'])) {
            $employeesQuery->where('designation', $filters['designation']);
        }

        if (! empty($filters['joining_date_from'])) {
            $employeesQuery->whereDate('joining_date', '>=', $filters['joining_date_from']);
        }

        if (! empty($filters['joining_date_to'])) {
            $employeesQuery->whereDate('joining_date', '<=', $filters['joining_date_to']);
        }

        if (isset($filters['employment_status'])) {
            $employeesQuery->where('employment_status', $filters['employment_status']);
        }

        $sortBy = $filters['sort_by'] ?? 'name';
        $sortDirection = $filters['sort_direction'] ?? 'asc';

        if ($sortBy === 'name') {
            $employeesQuery->orderBy(
                User::query()
                    ->select('name')
                    ->whereColumn('users.id', 'employees.user_id'),
                $sortDirection
            );
        } else {
            $employeesQuery->orderBy('employees.'.$sortBy, $sortDirection);
        }

        $employees = $employeesQuery
            ->orderBy('employees.id', $sortDirection)
            ->paginate((int) ($filters['per_page'] ?? 10))
            ->appends($filters);

        return EmployeeResource::collection($employees)->additional([
            'success' => true,
            'message' => 'Employees retrieved successfully.',
        ]);
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        $this->authorize('create', Employee::class);

        $data = $request->validated();

        $employee = DB::transaction(function () use ($data): Employee {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'employee',
                'is_active' => true,
            ]);

            return $user->employee()->create([
                'phone' => $data['phone'] ?? null,
                'department_id' => $data['department_id'],
                'designation' => $data['designation'],
                'joining_date' => $data['joining_date'] ?? null,
                'salary' => $data['salary'] ?? null,
                'employment_status' => $data['employment_status'] ?? 'active',
            ]);
        });

        $employee->load([
            'user:id,name,email',
            'department:id,name,description',
        ]);

        return (new EmployeeResource($employee))
            ->additional([
                'success' => true,
                'message' => 'Employee created successfully.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Employee $employee): EmployeeResource
    {
        $this->ensureTokenAbility($request, 'read');
        $this->authorize('view', $employee);

        $employee->load([
            'user:id,name,email',
            'department:id,name,description',
        ]);

        return (new EmployeeResource($employee))->additional([
            'success' => true,
            'message' => 'Employee retrieved successfully.',
        ]);
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): EmployeeResource
    {
        $this->ensureTokenAbility($request, 'update');
        $this->authorize('update', $employee);

        $data = $request->validated();

        $userProfileChanges = [];

        $employeeFieldsChanged = DB::transaction(function () use ($data, $employee, &$userProfileChanges): bool {
            $userData = array_intersect_key($data, array_flip(['name', 'email']));

            if ($userData !== []) {
                foreach ($userData as $field => $value) {
                    if ($employee->user->getAttribute($field) !== $value) {
                        $userProfileChanges['user.'.$field] = $value;
                    }
                }

                $employee->user->update($userData);
            }

            if (array_key_exists('department_id', $data)) {
                $employee->department_id = $data['department_id'];
            }

            $employee->fill(array_intersect_key($data, array_flip([
                'phone',
                'designation',
                'joining_date',
                'salary',
                'employment_status',
            ])));
            $employeeFieldsChanged = $employee->isDirty();
            $employee->save();

            return $employeeFieldsChanged;
        });

        if ($userProfileChanges !== [] && ! $employeeFieldsChanged) {
            $employee->refresh();
            EmployeeUpdated::dispatch($employee, $userProfileChanges);
        }

        $employee->load([
            'user:id,name,email',
            'department:id,name,description',
        ]);

        return (new EmployeeResource($employee))->additional([
            'success' => true,
            'message' => 'Employee updated successfully.',
        ]);
    }

    public function destroy(Employee $employee): JsonResponse
    {
        $this->authorize('delete', $employee);

        $employee->user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Employee deleted successfully.',
            'data' => null,
        ], 200);
    }

    private function ensureTokenAbility(Request $request, string $action): void
    {
        $scope = $request->user()->isAdmin() ? 'any' : 'self';

        abort_unless(
            $request->user()->tokenCan("employees:{$action}:{$scope}"),
            403,
            'This access token does not have the required ability.'
        );
    }
}
