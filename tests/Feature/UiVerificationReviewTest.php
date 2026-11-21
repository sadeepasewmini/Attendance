<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Finance\Payroll;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class UiVerificationReviewTest extends TestCase
{
    use DatabaseTransactions;

    protected User $employeeUser;

    protected User $staffUser;

    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Employee setup
        $empUser = User::where('role', 'employee')->first();
        if (! $empUser) {
            $empUser = User::create([
                'name' => 'Test Employee',
                'email' => 'test_emp_review@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'employee',
                'status' => 'active',
            ]);
        }
        if (! $empUser->employee) {
            $shift = Shift::first() ?? Shift::create(['name' => 'General', 'start_time' => '09:00:00', 'end_time' => '17:00:00']);
            Employee::create([
                'user_id' => $empUser->id,
                'employee_id' => 'EMP-REV-01',
                'first_name' => 'Test',
                'last_name' => 'Employee',
                'email' => $empUser->email,
                'department' => 'Engineering',
                'job_position' => 'Developer',
                'shift_id' => $shift->id,
                'employment_status' => 'active',
                'date_of_joining' => '2024-01-01',
            ]);
        }
        $this->employeeUser = $empUser;

        // 2. Staff setup
        $staff = User::where('role', 'staff')->first();
        if (! $staff) {
            $staff = User::create([
                'name' => 'Test Staff',
                'email' => 'test_staff_review@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'staff',
                'status' => 'active',
            ]);
        }
        $this->staffUser = $staff;

        // 3. Admin setup (non-super admin)
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->first();
        if (! $admin) {
            $admin = User::create([
                'name' => 'Standard Admin',
                'email' => 'standard_admin_rev@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]);
        }
        $this->adminUser = $admin;
    }

    public function test_employee_sidebar_labels_order_grouping_and_working_links(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('employee.dashboard'));
        $response->assertStatus(200);

        // User card
        $response->assertSee('Employee');

        // Sidebar exact labels and grouping
        $response->assertSee('MAIN');
        $response->assertSee('My Dashboard');
        $response->assertSee('Attendance &amp; Work', false);
        $response->assertSee('Monthly Summary');
        $response->assertSee('Attendance History');
        $response->assertSee('Remote &amp; Extra Work', false);
        $response->assertSee('LEAVES &amp; QUOTAS', false);
        $response->assertSee('My Leaves &amp; Quotas', false);
        $response->assertSee('TASKS &amp; PROJECTS', false);
        $response->assertSee('Tasks &amp; Board', false);
        $response->assertSee('Task Overview');
        $response->assertSee('My Tasks &amp; Board', false);
        $response->assertSee('My Projects');
        $response->assertSee('Task Reports');
        $response->assertSee('SETTINGS');
        $response->assertSee('My Profile');
        $response->assertSee('Account Profile');
        $response->assertSee('Sign Out');
        $response->assertSee('INSCRIPT (PVT) LTD');
        $response->assertSee('inscript.lk');

        // Ensure Employee cannot see Finance Portal
        $response->assertDontSee('Finance &amp; Accounts', false);
        $response->assertDontSee('Finance Portal');
        $response->assertDontSee('SUPER ADMIN');

        // Check every link is working
        $employeeLinks = [
            route('employee.dashboard'),
            route('employee.attendance.monthlySummary'),
            route('employee.attendance.index'),
            route('employee.extra-work.index'),
            route('employee.leave.index'),
            route('tasktracker.dashboard'),
            route('tasktracker.my-tasks'),
            route('tasktracker.my-projects'),
            route('tasktracker.reports'),
            route('employee.profile.index'),
            route('profile.edit'),
        ];

        foreach ($employeeLinks as $link) {
            $linkResponse = $this->actingAs($this->employeeUser)->get($link);
            $this->assertContains($linkResponse->status(), [200, 302], "Employee link {$link} failed with status {$linkResponse->status()}");
        }
    }

    public function test_staff_sidebar_labels_order_grouping_and_working_links(): void
    {
        $response = $this->actingAs($this->staffUser)->get(route('staff.dashboard'));
        $response->assertStatus(200);

        // User card
        $response->assertSee('Staff Monitor');

        // Sidebar exact labels and grouping
        $response->assertSee('MAIN');
        $response->assertSee('Monitoring Console');
        $response->assertSee('View Employees');
        $response->assertSee('Attendance Logs');
        $response->assertSee('All Attendance');
        $response->assertSee('Day Shift Logs');
        $response->assertSee('Night Shift Logs');
        $response->assertSee('OPERATIONS');
        $response->assertSee('Workforce Activity');
        $response->assertSee('Leave Records');
        $response->assertSee('Overtime Ledger');
        $response->assertSee('Remote &amp; Extra Work', false);
        $response->assertSee('Reports');
        $response->assertSee('Monthly Summary');
        $response->assertSee('Exportable Reports');
        $response->assertSee('PROJECT MONITORING');
        $response->assertSee('Task Monitoring');
        $response->assertSee('Task Dashboard');
        $response->assertSee('Projects');
        $response->assertSee('Team Workload');
        $response->assertSee('Account Profile');
        $response->assertSee('Sign Out');
        $response->assertSee('INSCRIPT (PVT) LTD');
        $response->assertSee('inscript.lk');

        // Ensure Staff cannot see Finance Portal
        $response->assertDontSee('Finance &amp; Accounts', false);
        $response->assertDontSee('Finance Portal');
        $response->assertDontSee('SUPER ADMIN');

        // Check every staff link is working
        $staffLinks = [
            route('staff.dashboard'),
            route('staff.employees.index'),
            route('staff.attendance.index'),
            route('staff.attendance.dayShift'),
            route('staff.attendance.nightShift'),
            route('staff.leave.index'),
            route('staff.overtime.index'),
            route('staff.extra-work.index'),
            route('staff.reports.monthly'),
            route('staff.reports.index'),
            route('tasktracker.dashboard'),
            route('tasktracker.projects.index'),
            route('tasktracker.workload'),
            route('profile.edit'),
        ];

        foreach ($staffLinks as $link) {
            $linkResponse = $this->actingAs($this->staffUser)->get($link);
            $this->assertContains($linkResponse->status(), [200, 302], "Staff link {$link} failed with status {$linkResponse->status()}");
        }
    }

    public function test_admin_sidebar_labels_order_grouping_and_working_links(): void
    {
        $response = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $response->assertStatus(200);

        // User card
        $response->assertSee('System Admin');

        // Sidebar exact labels and grouping
        $response->assertSee('Main');
        $response->assertSee('Dashboard');
        $response->assertSee('Attendance');
        $response->assertSee('Attendance Ledger');
        $response->assertSee('Day &amp; Night Shifts', false);
        $response->assertSee('Workforce');
        $response->assertSee('Employees');
        $response->assertSee('Staff Supervisors');
        $response->assertSee('User Management');
        $response->assertSee('Operations');
        $response->assertSee('Leaves &amp; Extra Work', false);
        $response->assertSee('Leave Requests');
        $response->assertSee('Overtime Tracker');
        $response->assertSee('Remote &amp; Extra Work', false);
        $response->assertSee('Audits &amp; Reports', false);
        $response->assertSee('Monthly Work Summary');
        $response->assertSee('Attendance Analytics');
        $response->assertSee('Reports &amp; Exports', false);
        $response->assertSee('Projects &amp; Tasks', false);
        $response->assertSee('Task Tracker');
        $response->assertSee('Task Dashboard');
        $response->assertSee('Projects');
        $response->assertSee('All Tasks');
        $response->assertSee('Team Workload');
        $response->assertSee('Task Reports');
        $response->assertSee('Project Summary');
        $response->assertSee('Settings');
        $response->assertSee('System Settings');
        $response->assertSee('Account Profile');
        $response->assertSee('Sign Out');

        // Ensure standard Admin cannot see Finance Portal
        $response->assertDontSee('Finance &amp; Accounts', false);
        $response->assertDontSee('Finance Portal');
        $response->assertDontSee('SUPER ADMIN');

        // Check every admin link is working
        $adminLinks = [
            route('admin.dashboard'),
            route('admin.attendance.index'),
            route('admin.shifts.index'),
            route('admin.employees.index'),
            route('admin.staff.index'),
            route('admin.users.index'),
            route('admin.leave.index'),
            route('admin.overtime.index'),
            route('admin.extra-work.index'),
            route('admin.reports.monthly'),
            route('admin.reports.analytics'),
            route('admin.reports.index'),
            route('tasktracker.dashboard'),
            route('tasktracker.projects.index'),
            route('tasktracker.tasks.index'),
            route('tasktracker.workload'),
            route('tasktracker.reports'),
            route('tasktracker.reports.monthly-summary'),
            route('admin.settings.index'),
            route('profile.edit'),
        ];

        foreach ($adminLinks as $link) {
            $linkResponse = $this->actingAs($this->adminUser)->get($link);
            $this->assertContains($linkResponse->status(), [200, 302], "Admin link {$link} failed with status {$linkResponse->status()}");
        }
    }

    public function test_super_admin_promoted_via_command_has_full_admin_and_finance_menu_and_working_links(): void
    {
        $testEmail = 'super_admin_command_promo@attendance.com';
        $user = User::where('email', $testEmail)->first();
        if (! $user) {
            $user = User::create([
                'name' => 'Promo Super Admin',
                'email' => $testEmail,
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]);
        }

        // Run MakeSuperAdminCommand
        $exitCode = Artisan::call('user:make-super-admin', ['email' => $testEmail]);
        $this->assertEquals(0, $exitCode);

        $superAdmin = $user->fresh();
        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertEquals('super_admin', $superAdmin->role);

        // 1. Check operations dashboard as super admin
        $opResponse = $this->actingAs($superAdmin)->get(route('admin.dashboard'));
        $opResponse->assertStatus(200);
        $opResponse->assertSee('data-role="admin"', false); // Navy operations console
        $opResponse->assertSee('Finance &amp; Accounts', false);
        $opResponse->assertSee('SUPER ADMIN');
        $opResponse->assertSee('Finance Portal');

        // 2. Check finance dashboard as super admin
        $finResponse = $this->actingAs($superAdmin)->get(route('admin.finance.dashboard'));
        $finResponse->assertStatus(200);
        $finResponse->assertSee('data-role="super_admin"', false); // Dark finance theme

        // 3. Verify all 13 finance routes return 200
        $financeRoutes = [
            route('admin.finance.dashboard'),
            route('admin.finance.salaries.index'),
            route('admin.finance.adjustments.index'),
            route('admin.finance.payroll.index'),
            route('admin.finance.epf.index'),
            route('admin.finance.pnl.index'),
            route('admin.finance.income.index'),
            route('admin.finance.expenses.index'),
            route('admin.finance.categories.index'),
            route('admin.finance.tax.index'),
            route('admin.finance.reports.index'),
            route('admin.finance.settings.index'),
            route('admin.finance.audit-logs.index'),
        ];

        foreach ($financeRoutes as $finLink) {
            $res = $this->actingAs($superAdmin)->get($finLink);
            $this->assertEquals(200, $res->status(), "Finance link {$finLink} failed with status {$res->status()}");
        }
    }

    public function test_staff_pages_have_read_only_badge_and_zero_mutation_controls(): void
    {
        $staffPages = [
            route('staff.dashboard'),
            route('staff.employees.index'),
            route('staff.attendance.index'),
            route('staff.leave.index'),
            route('staff.overtime.index'),
            route('staff.extra-work.index'),
            route('staff.reports.index'),
            route('staff.reports.monthly'),
        ];

        foreach ($staffPages as $pageUrl) {
            $res = $this->actingAs($this->staffUser)->get($pageUrl);
            $res->assertStatus(200);
            $res->assertSee('Read-only view');

            // Ensure no POST/PUT/PATCH/DELETE mutation form actions exist inside the main content of staff pages
            $content = $res->getContent();
            if (preg_match('/<main[^>]*>(.*?)<\/main>/is', $content, $matches)) {
                $mainContent = $matches[1];
                $this->assertDoesNotMatchRegularExpression('/<form[^>]+method=[\'"]POST[\'"]/i', $mainContent, "Found POST mutation form inside <main> on staff page: {$pageUrl}");
            }
        }
    }

    public function test_print_views_render_cleanly_with_print_classes_and_actions(): void
    {
        // 1. Admin Monthly Report
        $adminResp = $this->actingAs($this->adminUser)->get(route('admin.reports.monthly'));
        $adminResp->assertStatus(200);
        $adminResp->assertSee('window.print()', false);
        $adminResp->assertSee('no-print');

        // 2. Staff Monthly Report
        $staffResp = $this->actingAs($this->staffUser)->get(route('staff.reports.monthly'));
        $staffResp->assertStatus(200);
        $staffResp->assertSee('window.print()', false);
        $staffResp->assertSee('no-print');

        // 3. Employee Monthly Summary
        $empResp = $this->actingAs($this->employeeUser)->get(route('employee.attendance.monthlySummary'));
        $empResp->assertStatus(200);
        $empResp->assertSee('window.print()', false);
        $empResp->assertSee('no-print');

        // 4. Super Admin Payslip
        $superAdmin = User::where('role', 'super_admin')->first();
        if ($superAdmin) {
            $payroll = Payroll::first();
            $item = $payroll ? $payroll->items()->first() : null;
            if ($payroll && $item) {
                $slipResp = $this->actingAs($superAdmin)->get(route('admin.finance.payroll.payslip', [$payroll, $item]));
                $slipResp->assertStatus(200);
                $slipResp->assertSee('window.print()', false);
                $slipResp->assertSee('printable-slip');
                $slipResp->assertSee('print:hidden');
            }
        }
    }

    public function test_theme_tokens_enforce_wcag_aa_contrast(): void
    {
        $themeTokensView = file_get_contents(resource_path('views/layouts/partials/theme-tokens.blade.php'));

        // Verify WCAG AA 4.5:1 text contrast overrides exist for muted/low contrast classes
        $this->assertStringContainsString('WCAG AA 4.5:1 Text Contrast Enforcement', $themeTokensView);
        $this->assertStringContainsString('--muted: #55626B;', $themeTokensView); // Employee muted
        $this->assertStringContainsString('--muted: #50626B;', $themeTokensView); // Staff muted
        $this->assertStringContainsString('--muted: #4B5C66;', $themeTokensView); // Admin muted
        $this->assertStringContainsString('--muted: #9DB1BB;', $themeTokensView); // Super Admin muted

        // Verify universal status chip colors
        $this->assertStringContainsString('.chip-present', $themeTokensView);
        $this->assertStringContainsString('.chip-late', $themeTokensView);
        $this->assertStringContainsString('.chip-absent', $themeTokensView);
        $this->assertStringContainsString('.chip-leave', $themeTokensView);
    }
}
