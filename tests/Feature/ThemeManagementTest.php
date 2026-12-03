<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Finance\EmployeeSalary;
use App\Models\User;
use App\Services\ThemeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Pagination\LengthAwarePaginator;
use Tests\TestCase;

class ThemeManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $superAdmin;

    protected User $employeeUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin_theme_test@attendance.com'],
            [
                'name' => 'Admin Theme Tester',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_theme_test@attendance.com'],
            [
                'name' => 'Super Admin Theme Tester',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        $this->employeeUser = User::firstOrCreate(
            ['email' => 'employee_theme_test@attendance.com'],
            [
                'name' => 'Employee Theme Tester',
                'password' => bcrypt('password'),
                'role' => 'employee',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        Employee::firstOrCreate(
            ['user_id' => $this->employeeUser->id],
            [
                'employee_id' => 'EMP-THM-01',
                'full_name' => 'Employee Theme Tester',
                'email' => $this->employeeUser->email,
                'job_position' => 'Developer',
                'status' => 'active',
                'joining_date' => '2026-01-01',
            ]
        );
    }

    public function test_users_have_independent_persisted_theme_preferences(): void
    {
        // Admin selects Dark Mode
        $this->actingAs($this->admin)
            ->postJson(route('theme.update'), ['theme' => 'dark'])
            ->assertOk()
            ->assertJson(['success' => true, 'theme' => 'dark']);

        // Super Admin selects Light Mode
        $this->actingAs($this->superAdmin)
            ->postJson(route('theme.update'), ['theme' => 'light'])
            ->assertOk()
            ->assertJson(['success' => true, 'theme' => 'light']);

        // Employee selects Dark Mode
        $this->actingAs($this->employeeUser)
            ->postJson(route('theme.update'), ['theme' => 'dark'])
            ->assertOk()
            ->assertJson(['success' => true, 'theme' => 'dark']);

        $service = app(ThemeService::class);
        $this->assertSame('dark', $service->getUserPreference($this->admin));
        $this->assertSame('light', $service->getUserPreference($this->superAdmin));
        $this->assertSame('dark', $service->getUserPreference($this->employeeUser));

        $this->actingAs($this->admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-theme-pref="dark"', false)
            ->assertSee('data-inscript-logo', false)
            ->assertSee('data-inscript-mark', false)
            ->assertDontSee('inscript-logo-official.png', false);

        $this->actingAs($this->superAdmin)
            ->get(route('super_admin.dashboard'))
            ->assertOk()
            ->assertSee('data-inscript-logo', false)
            ->assertSee('data-inscript-mark', false)
            ->assertDontSee('inscript-logo-official.png', false);

        $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.dashboard'))
            ->assertOk()
            ->assertSee('data-theme-pref="light"', false)
            ->assertSee('data-inscript-logo', false);

        $this->actingAs($this->employeeUser)
            ->get(route('employee.dashboard'))
            ->assertOk()
            ->assertSee('data-theme-pref="dark"', false)
            ->assertSee('data-inscript-logo', false)
            ->assertSee('text-[#010101] dark:text-white', false);
    }

    public function test_theme_endpoint_requires_authentication_and_validates_two_modes(): void
    {
        $this->post(route('theme.update'), ['theme' => 'dark'])
            ->assertRedirect(route('login'));

        $this->actingAs($this->admin)
            ->postJson(route('theme.update'), ['theme' => 'system'])
            ->assertStatus(422);

        $this->actingAs($this->admin)
            ->postJson(route('theme.update'), ['theme' => 'invalid-mode'])
            ->assertStatus(422);
    }

    public function test_two_option_switcher_and_icon_text_tokens_render(): void
    {
        $adminRes = $this->actingAs($this->admin)->get(route('admin.dashboard'));
        $adminRes->assertOk();
        $adminRes->assertSee('build/assets/app-', false);
        $adminRes->assertDontSee('cdn.tailwindcss.com', false);
        $adminRes->assertSee('aria-label="Application theme switcher"', false);
        $adminRes->assertSee('Switch to Light Mode', false);
        $adminRes->assertSee('Switch to Dark Mode', false);
        $adminRes->assertDontSee('Use System Default Theme', false);
        $adminRes->assertSee('--icon-primary: #334155', false);
        $adminRes->assertSee('--icon-primary: #E2E8F0', false);
        $adminRes->assertSee('--placeholder: #94A3B8', false);
        $adminRes->assertSee('--placeholder: #7895A5', false);
        $adminRes->assertSee('syncChartsWithTheme', false);
        $adminRes->assertSee('.text-sky-950', false);

        $analyticsRes = $this->actingAs($this->admin)->get(route('admin.reports.analytics'));
        $analyticsRes->assertOk();
        $analyticsRes->assertSee('dark:text-sky-200', false);
        $analyticsRes->assertSee('dark:text-sky-300', false);
    }

    public function test_super_admin_and_finance_portal_use_system_admin_red_banner_in_both_modes(): void
    {
        foreach ([
            'super_admin.dashboard',
            'super_admin.attendance.summary',
            'super_admin.workforce.summary',
            'super_admin.leaves_extra_work.summary',
            'super_admin.audits_reports.summary',
            'super_admin.tasks.summary',
            'super_admin.projects.summary',
            'super_admin.settings.overview',
        ] as $routeName) {
            $this->actingAs($this->superAdmin)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('from-[#E4262A] via-[#C91F23] to-[#B91C1C]', false);
        }

        $financeRoutes = [
            'admin.finance.dashboard',
            'admin.finance.salaries.index',
            'admin.finance.adjustments.index',
            'admin.finance.payroll.index',
            'admin.finance.epf.index',
            'admin.finance.pnl.index',
            'admin.finance.income.index',
            'admin.finance.expenses.index',
            'admin.finance.categories.index',
            'admin.finance.tax.index',
            'admin.finance.reports.index',
            'admin.finance.settings.index',
            'admin.finance.audit-logs.index',
        ];

        foreach (['light', 'dark'] as $theme) {
            $this->actingAs($this->superAdmin)
                ->postJson(route('theme.update'), ['theme' => $theme])
                ->assertOk();

            foreach ($financeRoutes as $routeName) {
                $this->actingAs($this->superAdmin)
                    ->get(route($routeName))
                    ->assertOk()
                    ->assertSee('data-theme-pref="'.$theme.'"', false)
                    ->assertSee('from-[#E4262A] via-[#C91F23] to-[#B91C1C]', false)
                    ->assertSee('bg-white/20 text-white border border-white/30', false)
                    ->assertDontSee('from-[#091219] via-[#14262F] to-[#1C3642]', false)
                    ->assertDontSee('Statement Status: <span class="uppercase font-bold', false);
            }
        }

        // Verify Finance Salaries table uses high-contrast Light Mode tokens & compound super_admin selector
        $this->actingAs($this->superAdmin)
            ->postJson(route('theme.update'), ['theme' => 'light'])
            ->assertOk();

        $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.salaries.index'))
            ->assertOk()
            ->assertSee('html[data-theme="light"][data-role="super_admin"] .text-emerald-300', false)
            ->assertDontSee('html[data-theme="light"] [data-role="super_admin"] .text-emerald-300', false)
            ->assertSee('html[data-theme="light"] .sal', false)
            ->assertSee('sal-net-head', false)
            ->assertSee('sal-net-cell', false);
    }

    public function test_immediate_theme_switching_uses_valid_css_selectors_user_scoped_storage_and_smooth_transitions(): void
    {
        $themeTokens = file_get_contents(resource_path('views/layouts/partials/theme-tokens.blade.php'));
        $guestHead = file_get_contents(resource_path('views/layouts/partials/guest-theme-head.blade.php'));
        $appLayout = file_get_contents(resource_path('views/layouts/app.blade.php'));

        $this->assertDoesNotMatchRegularExpression('/\[class\*="[^"]*\\\\\[/', $themeTokens);
        $this->assertDoesNotMatchRegularExpression('/\[class\*="[^"]*\\\\\[/', $guestHead);

        $this->assertStringContainsString('html.theme-transitioning', $themeTokens);
        $this->assertStringContainsString('html.theme-transitioning', $guestHead);
        $this->assertStringContainsString('inscript_theme_preference_user_', $appLayout);
        $this->assertStringContainsString("root.classList.add('theme-transitioning')", $appLayout);
        $this->assertStringContainsString("window.addEventListener('inscript:theme-changed'", $appLayout);
    }

    public function test_salary_table_renders_no_extras_all_extras_and_inactive_penalty_in_both_themes(): void
    {
        $empNoExtras = new Employee(['full_name' => 'No Extras User', 'employee_id' => 'EMP-901', 'job_position' => 'QA Engineer', 'status' => 'active']);
        $empNoExtras->id = 9001;
        $empAllExtras = new Employee(['full_name' => 'All Extras User', 'employee_id' => 'EMP-902', 'job_position' => 'Senior Dev', 'status' => 'active']);
        $empAllExtras->id = 9002;
        $empPenalty = new Employee(['full_name' => 'Inactive Penalty User', 'employee_id' => 'EMP-903', 'job_position' => 'Designer', 'status' => 'inactive']);
        $empPenalty->id = 9003;

        $empNoExtras->setRelation('salary', new EmployeeSalary(['basic_salary' => 80000, 'bank_name' => 'HNB', 'account_number' => '11112222', 'is_active' => true]));
        $empAllExtras->setRelation('salary', new EmployeeSalary(['basic_salary' => 120000, 'ot_hourly_rate' => 700, 'weekend_daily_rate' => 5000, 'wfh_daily_allowance' => 2000, 'overnight_hourly_rate' => 800, 'bank_name' => 'Commercial Bank', 'account_number' => '33334444', 'is_active' => true]));
        $empPenalty->setRelation('salary', new EmployeeSalary(['basic_salary' => 90000, 'ot_hourly_rate' => 650, 'bank_name' => 'Sampath Bank', 'account_number' => '55556666', 'is_active' => false]));

        $employees = new LengthAwarePaginator(
            collect([$empNoExtras, $empAllExtras, $empPenalty]),
            3,
            15,
            1,
            ['path' => route('admin.finance.salaries.index')]
        );

        $monthlyCounts = [
            $empNoExtras->id => ['required_office_hours' => 168.0, 'actual_office_hours' => 172.5, 'shortfall_hours' => 0.0, 'is_office_time_reduced' => false, 'ot_hours' => 0.0, 'weekend_days' => 0, 'wfh_days' => 0, 'night_days' => 0, 'gross_salary' => 80000.0, 'epf_amount' => 6400.0, 'net_salary' => 73600.0],
            $empAllExtras->id => ['required_office_hours' => 168.0, 'actual_office_hours' => 170.0, 'shortfall_hours' => 0.0, 'is_office_time_reduced' => false, 'ot_hours' => 10.0, 'weekend_days' => 2, 'wfh_days' => 3, 'night_days' => 1, 'gross_salary' => 143800.0, 'epf_amount' => 11504.0, 'net_salary' => 132296.0],
            $empPenalty->id => ['required_office_hours' => 168.0, 'actual_office_hours' => 150.0, 'shortfall_hours' => 18.0, 'is_office_time_reduced' => true, 'ot_hours' => 4.0, 'weekend_days' => 0, 'wfh_days' => 0, 'night_days' => 0, 'office_deduction_amount' => 1300.0, 'gross_salary' => 91300.0, 'epf_amount' => 7304.0, 'net_salary' => 83996.0],
        ];

        foreach (['light', 'dark'] as $theme) {
            $this->actingAs($this->superAdmin)
                ->postJson(route('theme.update'), ['theme' => $theme])
                ->assertOk();

            $html = view('admin.finance.salaries.index', [
                'employees' => $employees,
                'monthlyCounts' => $monthlyCounts,
                'payrollItems' => collect(),
                'selectedMonth' => '2026-12',
                'range' => 'this_month',
                'rangeLabel' => 'This Month',
                'dateRangeFormatted' => 'Dec 01 – Dec 31, 2026',
                'startDate' => now()->startOfMonth(),
                'endDate' => now()->endOfMonth(),
                'startDateStr' => now()->startOfMonth()->toDateString(),
                'endDateStr' => now()->endOfMonth()->toDateString(),
                'isFullMonth' => true,
                'defaultOtRate' => 650.0,
                'defaultWeekendRate' => 5000.0,
                'defaultWfhRate' => 2000.0,
                'defaultNightRate' => 750.0,
                'penaltyPercent' => 50.0,
                'epfRate' => 8.0,
            ])->render();

            $this->assertStringContainsString('html[data-theme="light"] .sal', $html);
            $this->assertStringContainsString('No Extras User', $html);
            $this->assertStringContainsString('All Extras User', $html);
            $this->assertStringContainsString('Inactive Penalty User', $html);
            $this->assertStringContainsString('Requirement met', $html);
            $this->assertStringContainsString('Short by 18.0 h', $html);
            $this->assertStringContainsString('Inactive', $html);
            $this->assertStringContainsString('Shortfall &minus;', $html);
            $this->assertStringContainsString('10.0 h &times; 700/hr', $html);
        }
    }
}
