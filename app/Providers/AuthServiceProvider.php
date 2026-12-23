<?php

namespace App\Providers;

use App\Models\Asset;
use App\Models\AssetAssignment;
use App\Models\Component;
use App\Models\ComponentInstallation;
use App\Models\Department;
use App\Models\Employee;
use App\Policies\AssetAssignmentPolicy;
use App\Policies\AssetPolicy;
use App\Policies\ComponentInstallationPolicy;
use App\Policies\ComponentPolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\EmployeePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Asset::class => AssetPolicy::class,
        Component::class => ComponentPolicy::class,
        AssetAssignment::class => AssetAssignmentPolicy::class,
        ComponentInstallation::class => ComponentInstallationPolicy::class,
        Department::class => DepartmentPolicy::class,
        Employee::class => EmployeePolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        //
    }
}
