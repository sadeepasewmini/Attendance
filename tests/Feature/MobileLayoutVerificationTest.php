<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MobileLayoutVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $employeeUser;

    protected User $staffUser;

    protected User $adminUser;

    protected User $superAdminUser;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Employee
        $empUser = User::factory()->create([
            'name' => 'Mobile Test Employee',
            'role' => 'employee',
            'status' => 'active',
        ]);
        $shift = Shift::first() ?? Shift::create(['name' => 'General', 'type' => 'day', 'start_time' => '09:00:00', 'end_time' => '17:00:00', 'status' => 'active']);
        Employee::create([
            'user_id' => $empUser->id,
            'employee_id' => 'MOB-EMP-'.uniqid(),
            'full_name' => 'Mobile Employee',
            'email' => $empUser->email,
            'department' => 'Engineering',
            'job_position' => 'Developer',
            'assigned_shift_id' => $shift->id,
            'status' => 'active',
            'joining_date' => '2024-01-01',
        ]);
        $this->employeeUser = $empUser;

        // 2. Staff
        $this->staffUser = User::where('role', 'staff')->first() ?? User::create([
            'name' => 'Mobile Staff',
            'email' => 'mob_staff@attendance.com',
            'password' => bcrypt('password'),
            'role' => 'staff',
            'status' => 'active',
        ]);

        // 3. Admin
        $this->adminUser = User::where('role', 'admin')->where('is_super_admin', false)->first() ?? User::create([
            'name' => 'Mobile Admin',
            'email' => 'mob_admin@attendance.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'is_super_admin' => false,
            'status' => 'active',
        ]);

        // 4. Super Admin
        $superAdmin = User::where('email', 'superadmin@attendance.com')->first();
        if (! $superAdmin) {
            $superAdmin = User::create([
                'name' => 'Super Admin',
                'email' => 'superadmin@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]);
        } else {
            $superAdmin->is_super_admin = true;
            $superAdmin->role = 'super_admin';
            $superAdmin->save();
        }
        $this->superAdminUser = $superAdmin;
    }

    public function test_mobile_horizontal_top_nav_is_rendered_for_each_role(): void
    {
        // 1. Employee mobile top nav
        $empResp = $this->actingAs($this->employeeUser)->get(route('employee.dashboard'));
        $empResp->assertStatus(200);
        $empResp->assertSee('mobile-top-nav-bar');
        $empResp->assertSee('My Dashboard');
        $empResp->assertSee('Monthly Summary');
        $empResp->assertSee('Attendance History');
        $empResp->assertSee('Remote &amp; Extra Work', false);
        $empResp->assertSee('My Leaves &amp; Quotas', false);

        // 2. Staff mobile top nav
        $staffResp = $this->actingAs($this->staffUser)->get(route('staff.dashboard'));
        $staffResp->assertStatus(200);
        $staffResp->assertSee('mobile-top-nav-bar');
        $staffResp->assertSee('Monitoring Console');
        $staffResp->assertSee('View Employees');
        $staffResp->assertSee('All Attendance');
        $staffResp->assertSee('Leave Records');

        // 3. Admin mobile top nav
        $adminResp = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $adminResp->assertStatus(200);
        $adminResp->assertSee('mobile-top-nav-bar');
        $adminResp->assertSee('Attendance Ledger');
        $adminResp->assertSee('Day &amp; Night Shifts', false);
        $adminResp->assertSee('Leave Requests');

        // 4. Super Admin finance mobile top nav
        $finResp = $this->actingAs($this->superAdminUser)->get(route('admin.finance.epf.index'));
        $finResp->assertStatus(200);
        $finResp->assertSee('mobile-top-nav-bar');
        $finResp->assertSee('Finance Dashboard');
        $finResp->assertSee('Monthly Payroll');
        $finResp->assertSee('EPF and ETF');
        $finResp->assertSee('Profit &amp; Loss (P&amp;L)', false);
    }

    public function test_mobile_top_nav_links_have_minimum_44px_height_and_no_text_wrapping(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('employee.dashboard'));
        $content = $response->getContent();

        // Check that mobile-top-nav-bar links have min-h-[44px] and whitespace-nowrap
        $this->assertStringContainsString('min-h-[44px]', $content);
        $this->assertStringContainsString('whitespace-nowrap', $content);
    }

    public function test_employee_dashboard_renders_clock_card_directly_after_greeting_on_mobile(): void
    {
        $response = $this->actingAs($this->employeeUser)->get(route('employee.dashboard'));
        $response->assertStatus(200);

        $content = $response->getContent();

        // Verify clock card is positioned directly after greeting inside mobile block (block lg:hidden)
        $this->assertMatchesRegularExpression('/My Workday.*?Biometric &amp; Web Punch/s', $content);
        $this->assertStringContainsString('Clock In/Out Card (First on Mobile, directly after Greeting)', $content);
    }

    public function test_responsive_css_breakpoints_are_unified_at_1024px_with_mobile_zoom_prevention(): void
    {
        $themeTokens = file_get_contents(resource_path('views/layouts/partials/theme-tokens.blade.php'));

        $this->assertStringContainsString('@media (max-width: 1023.98px)', $themeTokens);
        $this->assertStringContainsString('@media (min-width: 1024px)', $themeTokens);
        $this->assertStringNotContainsString('@media (max-width: 899.98px)', $themeTokens);
        $this->assertStringNotContainsString('@media (max-width: 819.98px)', $themeTokens);
        $this->assertStringContainsString('font-size: 16px !important;', $themeTokens);
        $this->assertStringContainsString('.table-sticky-first', $themeTokens);
    }

    public function test_all_roles_render_responsive_shell_and_bottom_sheet_modal_hooks(): void
    {
        $routes = [
            [$this->employeeUser, route('employee.dashboard')],
            [$this->staffUser, route('staff.dashboard')],
            [$this->adminUser, route('admin.dashboard')],
            [$this->superAdminUser, route('super_admin.dashboard')],
        ];

        foreach ($routes as [$user, $url]) {
            $resp = $this->actingAs($user)->get($url);
            $resp->assertOk();
            $html = $resp->getContent();
            $this->assertStringContainsString('width=device-width', $html);
            $this->assertStringContainsString('h-dvh', $html);
            $this->assertStringContainsString('mobile-menu-toggle', $html);
            $this->assertStringContainsString('mobile-top-nav-bar', $html);
            $this->assertStringContainsString('Toggle Theme', $html);
        }

        $confirmModal = file_get_contents(resource_path('views/components/confirm-modal.blade.php'));
        $confirmationModal = file_get_contents(resource_path('views/components/confirmation-modal.blade.php'));
        $this->assertStringContainsString('rounded-t-2xl md:rounded-[20px]', $confirmModal);
        $this->assertStringContainsString('rounded-t-2xl md:rounded-[20px]', $confirmationModal);
    }

    public function test_kpi_grids_use_two_columns_on_mobile(): void
    {
        // Admin dashboard KPI tiles
        $adminResp = $this->actingAs($this->adminUser)->get(route('admin.dashboard'));
        $adminResp->assertStatus(200);
        $this->assertStringContainsString('grid-cols-2', $adminResp->getContent());

        // Staff dashboard KPI count tiles
        $staffResp = $this->actingAs($this->staffUser)->get(route('staff.dashboard'));
        $staffResp->assertStatus(200);
        $this->assertStringContainsString('grid-cols-2', $staffResp->getContent());
    }

    public function test_wide_tables_have_overflow_container_with_min_width_above_520px(): void
    {
        // Check data-table-wrap component has min-w-[520px]
        $dataTableWrap = file_get_contents(resource_path('views/components/data-table-wrap.blade.php'));
        $this->assertStringContainsString('min-w-[520px]', $dataTableWrap);
        $this->assertStringContainsString('overflow-x-auto', $dataTableWrap);

        // Check EPF statutory table has min-width >= 520px
        $epfResp = $this->actingAs($this->superAdminUser)->get(route('admin.finance.epf.index'));
        $epfResp->assertStatus(200);
        $this->assertStringContainsString('min-w-[640px]', $epfResp->getContent());
    }

    public function test_approve_reject_and_primary_buttons_have_at_least_44px_height(): void
    {
        // Admin Leave Requests page
        $leaveResp = $this->actingAs($this->adminUser)->get(route('admin.leave.index'));
        $leaveResp->assertStatus(200);
        $this->assertStringContainsString('min-h-[44px]', $leaveResp->getContent());

        // Admin Extra Work page
        $extraWorkResp = $this->actingAs($this->adminUser)->get(route('admin.extra-work.index'));
        $extraWorkResp->assertStatus(200);
        $this->assertStringContainsString('min-h-[44px]', $extraWorkResp->getContent());

        // Employee Clock Action Button (56px full width)
        $empResp = $this->actingAs($this->employeeUser)->get(route('employee.dashboard'));
        $empResp->assertStatus(200);
        $this->assertStringContainsString('min-h-[56px]', $empResp->getContent());
    }
}
