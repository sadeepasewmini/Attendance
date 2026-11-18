<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        // Define authorization gates
        Gate::define('admin-only', fn (User $user) => $user->isAdmin());
        Gate::define('manage-attendance', fn (User $user) => $user->isAdmin());
        Gate::define('manage-employees', fn (User $user) => $user->isAdmin());
        Gate::define('manage-staff', fn (User $user) => $user->isAdmin());
        Gate::define('manage-shifts', fn (User $user) => $user->isAdmin());
        Gate::define('manage-leave', fn (User $user) => $user->isAdmin());
        Gate::define('manage-overtime', fn (User $user) => $user->isAdmin());
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());

        // Finance Portal Gate - Exclusively for Super Admin
        Gate::define('viewFinance', fn (User $user) => $user->isSuperAdmin());
        Gate::define('manageFinance', fn (User $user) => $user->isSuperAdmin());

        Gate::define('view-monitoring', fn (User $user) => $user->isAdmin() || $user->isStaff());
        Gate::define('view-reports', fn (User $user) => $user->isAdmin() || $user->isStaff());

        Gate::define('view-employee-record', function (User $user, Employee $employee) {
            if ($user->isAdmin() || $user->isStaff()) {
                return true;
            }

            return $user->isEmployee() && $user->employee && $user->employee->id === $employee->id;
        });
    }
}
