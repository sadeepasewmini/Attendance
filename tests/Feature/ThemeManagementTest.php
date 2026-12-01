<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use App\Services\ThemeService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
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
            ->assertSee('bg-emerald-100/80 dark:bg-emerald-950/60 text-emerald-900 dark:text-emerald-300', false)
            ->assertSee('col-final-salary bg-emerald-50/70 dark:bg-emerald-950/25', false)
            ->assertSee('text-emerald-700 dark:text-emerald-300', false);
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
}
