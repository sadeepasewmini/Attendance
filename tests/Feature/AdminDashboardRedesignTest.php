<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class AdminDashboardRedesignTest extends TestCase
{
    /**
     * Test admin operations dashboard loads with the redesigned identity and components.
     */
    public function test_admin_operations_dashboard_renders_with_redesigned_layout_and_kpis(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('data-role="admin"', false);
        $response->assertSee('Operations dashboard');
        $response->assertSee('Log attendance');
        $response->assertSee('Admin Analytics');

        // Five KPI tiles
        $response->assertSee('Present of total');
        $response->assertSee('Late past grace');
        $response->assertSee('Absent (no leave)');
        $response->assertSee('On leave');
        $response->assertSee('On night shift');

        // Chart & Approval Queue
        $response->assertSee('Attendance, last 7 days');
        $response->assertSee('attendanceTrendChart');
        $response->assertSee('Waiting for you');
        $response->assertSee('Rejecting asks you for a reason, which the employee can see.');

        // Live Attendance table & filters
        $response->assertSee('Live attendance');

        // Remote & Extra Work Ledger (Dual Work Tracking)
        $response->assertSee('Remote &amp; Extra Work Ledger', false);
        $response->assertSee('Dual Work Tracking');
        $response->assertSee('Manage Extra Work');

        // Sidebar groups and items (Admin - Operations reference)
        $response->assertSee('Main');
        $response->assertSee('Attendance Ledger');
        $response->assertSee('Day &amp; Night Shifts', false);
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
        $response->assertSee('Settings');
        $response->assertSee('System Settings');

        // User card & footer
        $response->assertSee('System Admin');
        $response->assertSee('Account Profile');
        $response->assertSee('Sign Out');
    }

    /**
     * Test super_admin sees the finance portal link in the admin sidebar.
     */
    public function test_super_admin_sees_finance_portal_link_in_sidebar(): void
    {
        $superAdmin = User::where('role', 'super_admin')->first();
        if (! $superAdmin) {
            $superAdmin = User::create([
                'name' => 'Test Super Admin',
                'email' => 'super_admin_test_redesign@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_active' => true,
            ]);
        }

        $response = $this->actingAs($superAdmin)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Finance Portal');
    }

    /**
     * Test standard admin does NOT see the finance portal link in the admin sidebar.
     */
    public function test_standard_admin_does_not_see_finance_portal_link(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertDontSee('Finance Portal');
    }

    /**
     * Test admin CRUD pages load cleanly with 200 OK.
     */
    public function test_admin_crud_pages_load_cleanly(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $routes = [
            route('admin.attendance.index'),
            route('admin.employees.index'),
            route('admin.staff.index'),
            route('admin.shifts.index'),
            route('admin.users.index'),
            route('admin.leave.index'),
            route('admin.overtime.index'),
            route('admin.extra-work.index'),
            route('admin.reports.index'),
            route('admin.settings.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->actingAs($admin)->get($url);
            $response->assertStatus(200);
            $response->assertSee('data-role="admin"', false);
        }
    }
}
