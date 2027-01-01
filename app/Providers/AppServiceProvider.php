<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Policies\EmployeePolicy;
use App\Policies\EmployeeDocumentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(EmployeeDocument::class, EmployeeDocumentPolicy::class);
        Gate::define('manage-users', fn ($user) => $user->role === 'admin' && $user->is_active);
    }
}
