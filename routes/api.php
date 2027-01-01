<?php

use App\Http\Controllers\Api\V1\ApiAuthenticationController;
use App\Http\Controllers\Api\V1\DepartmentApiController;
use App\Http\Controllers\Api\V1\EmployeeApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    Route::prefix('auth')->name('auth.')->group(function (): void {
        Route::post('login', [ApiAuthenticationController::class, 'login'])
            ->middleware('throttle:6,1')
            ->name('login');

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('logout', [ApiAuthenticationController::class, 'logout'])
                ->name('logout');

            Route::get('me', [ApiAuthenticationController::class, 'me'])
                ->middleware('active.api')
                ->name('me');
        });
    });

    Route::middleware(['auth:sanctum', 'active.api'])->group(function (): void {
        Route::get('employees', [EmployeeApiController::class, 'index'])
            ->middleware('abilities:employees:read:any')
            ->name('employees.index');

        Route::post('employees', [EmployeeApiController::class, 'store'])
            ->middleware('abilities:employees:create')
            ->name('employees.store');

        Route::get('employees/{employee}', [EmployeeApiController::class, 'show'])
            ->middleware('ability:employees:read:any,employees:read:self')
            ->name('employees.show');

        Route::match(['put', 'patch'], 'employees/{employee}', [EmployeeApiController::class, 'update'])
            ->middleware('ability:employees:update:any,employees:update:self')
            ->name('employees.update');

        Route::delete('employees/{employee}', [EmployeeApiController::class, 'destroy'])
            ->middleware('abilities:employees:delete')
            ->name('employees.destroy');

        Route::get('departments', [DepartmentApiController::class, 'index'])
            ->middleware('abilities:departments:read')
            ->name('departments.index');

        Route::get('departments/{department}', [DepartmentApiController::class, 'show'])
            ->middleware('abilities:departments:read')
            ->name('departments.show');

        Route::get('departments/{department}/employees', [DepartmentApiController::class, 'employees'])
            ->middleware('abilities:employees:read:any')
            ->name('departments.employees');
    });
});
