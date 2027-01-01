<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DepartmentResource;
use App\Http\Resources\Api\V1\EmployeeResource;
use App\Models\Department;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DepartmentApiController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $departments = Department::query()
            ->orderBy('name')
            ->paginate(10);

        return DepartmentResource::collection($departments)->additional([
            'success' => true,
            'message' => 'Departments retrieved successfully.',
        ]);
    }

    public function show(Department $department): DepartmentResource
    {
        return (new DepartmentResource($department))->additional([
            'success' => true,
            'message' => 'Department retrieved successfully.',
        ]);
    }

    public function employees(Department $department): AnonymousResourceCollection
    {
        $employees = $department->employees()
            ->with(['user:id,name,email', 'department:id,name,description'])
            ->latest('id')
            ->paginate(10);

        return EmployeeResource::collection($employees)->additional([
            'success' => true,
            'message' => 'Department employees retrieved successfully.',
        ]);
    }
}
