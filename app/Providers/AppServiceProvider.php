<?php

namespace App\Providers;

use App\Models\Employee;
use App\Models\Finance\Invoice;
use App\Models\Holiday;
use App\Models\User;
use App\Policies\HolidayPolicy;
use App\Policies\InvoicePolicy;
use App\Services\Finance\FinanceSettings;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(FinanceSettings::class, fn () => new FinanceSettings);

        require_once app_path('Helpers/FinanceHelper.php');
        require_once app_path('Helpers/DurationHelper.php');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);

        Password::defaults(function () {
            $rule = Password::min(12)->mixedCase()->numbers();

            return app()->isProduction() ? $rule->uncompromised() : $rule;
        });

        // Blade money formatting directive
        Blade::directive('money', function ($expression) {
            return "<?php echo money({$expression}); ?>";
        });

        // Define authorization gates
        Gate::define('admin-only', fn (User $user) => $user->isAdmin());
        Gate::define('manage-attendance', fn (User $user) => $user->isAdmin());
        Gate::define('manage-employees', fn (User $user) => $user->isAdmin());
        Gate::define('manage-staff', fn (User $user) => $user->isAdmin());
        Gate::define('manage-shifts', fn (User $user) => $user->isAdmin());
        Gate::define('manage-leave', fn (User $user) => $user->isAdmin());
        Gate::define('manage-overtime', fn (User $user) => $user->isAdmin());
        Gate::define('manage-settings', fn (User $user) => $user->isAdmin());
        Gate::define('manage-holidays', fn (User $user) => $user->role === 'admin');
        Gate::define('view-holidays', fn (User $user) => in_array($user->role, ['admin', 'super_admin', 'staff', 'employee'], true));

        Gate::policy(Holiday::class, HolidayPolicy::class);
        Gate::policy(Invoice::class, InvoicePolicy::class);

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
