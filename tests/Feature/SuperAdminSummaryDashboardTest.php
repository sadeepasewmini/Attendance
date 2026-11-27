<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SuperAdminSummaryDashboardTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $systemAdmin;

    protected function setUp(): void
    {
        parent::setUp();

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
            $superAdmin->status = 'active';
            $superAdmin->save();
        }
        $this->superAdmin = $superAdmin;

        $systemAdmin = User::where('email', 'admin@attendance.com')->first();
        if (! $systemAdmin) {
            $systemAdmin = User::create([
                'name' => 'System Admin',
                'email' => 'admin@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]);
        } else {
            $systemAdmin->is_super_admin = false;
            $systemAdmin->role = 'admin';
            $systemAdmin->status = 'active';
            $systemAdmin->save();
        }
        $this->systemAdmin = $systemAdmin;
    }

    /**
     * Test 1: Super Admin summary dashboard renders with all 11 core KPI figures and UI components.
     */
    public function test_super_admin_summary_dashboard_renders_with_11_kpis_and_charts(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('super_admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Super Admin &bull; Summary Dashboard', false);
        $response->assertSee('Read-Only Operational View');
        $response->assertSee('Executive Operations Summary');

        // Verify the 11 Core KPIs
        $response->assertSee('Total Employees');
        $response->assertSee('Total Staff');
        $response->assertSee('Present Today');
        $response->assertSee('Employees on Leave');
        $response->assertSee('Pending Leaves');
        $response->assertSee('Pending Extra Work');
        $response->assertSee('Active Projects');
        $response->assertSee('Total Tasks');
        $response->assertSee('Completed Tasks');
        $response->assertSee('Pending Tasks');

        // Charts & Shift Allocation
        $response->assertSee('7-Day Attendance Trend');
        $response->assertSee('superAdminTrendChart');
        $response->assertSee('Shift Allocation Today');
        $response->assertSee('Day Shift');
        $response->assertSee('Night Shift');

        // Recent Requests Snapshots
        $response->assertSee('Recent Leave Requests');
        $response->assertSee('Recent Extra Work Logs');

        // Signature System Admin Red Banner & Sidebar Finance Portal Link (Header button removed)
        $response->assertSee('from-[#E4262A] via-[#C91F23] to-[#B91C1C]', false);
        $response->assertDontSee('Full-Featured Corporate Finance Portal');
        $response->assertDontSee('rounded-xl bg-white hover:bg-[#F4F6F8] text-[#C71D21]', false);
        $response->assertSee('Finance Portal (Full Access)');
        $response->assertSee(route('admin.finance.dashboard'));
    }

    /**
     * Test 2: Super Admin can access all 8 dedicated summary modules.
     */
    public function test_super_admin_can_access_all_eight_summary_modules(): void
    {
        $summaryRoutes = [
            'super_admin.dashboard',
            'super_admin.attendance.summary',
            'super_admin.workforce.summary',
            'super_admin.leaves_extra_work.summary',
            'super_admin.audits_reports.summary',
            'super_admin.tasks.summary',
            'super_admin.projects.summary',
            'super_admin.settings.overview',
        ];

        foreach ($summaryRoutes as $route) {
            $res = $this->actingAs($this->superAdmin)->get(route($route));
            $res->assertStatus(200);
        }
    }

    /**
     * Test 3: Super Admin is strictly prevented from mutating operational records via backend middleware (HTTP 403).
     */
    public function test_super_admin_cannot_mutate_operational_records_via_http_verbs(): void
    {
        $this->actingAs($this->superAdmin);

        // 1. Clocking / Attendance
        $resClock = $this->post('/admin/attendance/quick-clock', ['employee_id' => 1, 'action' => 'clock_in']);
        $resClock->assertStatus(403);

        // 2. Employee CRUD
        $resEmpPost = $this->post('/admin/employees', ['full_name' => 'Demo User']);
        $resEmpPost->assertStatus(403);

        $resEmpPut = $this->put('/admin/employees/1', ['full_name' => 'Updated User']);
        $resEmpPut->assertStatus(403);

        $resEmpDel = $this->delete('/admin/employees/1');
        $resEmpDel->assertStatus(403);

        // 3. Shift Management
        $resShift = $this->post('/admin/shifts', ['name' => 'Night Shift 2']);
        $resShift->assertStatus(403);

        // 4. Leave Approval
        $resLeave = $this->patch('/admin/leave/1/status', ['status' => 'approved']);
        $resLeave->assertStatus(403);

        // 5. Extra Work Approval
        $resExtra = $this->patch('/admin/extra-work/1/status', ['status' => 'approved']);
        $resExtra->assertStatus(403);

        // 6. Project & Task Creation
        $resProj = $this->post('/tasks/projects', ['name' => 'New Project']);
        $resProj->assertStatus(403);

        $resTask = $this->post('/tasks/items', ['title' => 'New Task']);
        $resTask->assertStatus(403);
    }

    /**
     * Test 4: Direct URL access to creation & edit forms is blocked for Super Admin (HTTP 403).
     */
    public function test_super_admin_cannot_access_operational_forms_directly(): void
    {
        $this->actingAs($this->superAdmin);

        $this->get('/admin/employees/create')->assertStatus(403);
        $this->get('/admin/attendance/create')->assertStatus(403);
        $this->get('/tasks/projects/create')->assertStatus(403);
        $this->get('/tasks/items/create')->assertStatus(403);
    }

    /**
     * Test 5: Super Admin retains full, unrestricted access to the Finance Portal,
     * and operational attendance/workforce navigation is NOT visible in Finance Portal.
     */
    public function test_super_admin_retains_full_access_to_finance_portal(): void
    {
        $this->actingAs($this->superAdmin);

        $resDashboard = $this->get(route('admin.finance.dashboard'));
        $resDashboard->assertStatus(200);

        // Operational navigation items must NOT be visible when in Finance Portal
        $resDashboard->assertDontSee('Attendance Ledger');
        $resDashboard->assertDontSee('Day &amp; Night Shifts', false);
        $resDashboard->assertDontSee('Staff Supervisors');
        $resDashboard->assertDontSee('Leave Requests');
        $resDashboard->assertDontSee('Overtime Tracker');
        $resDashboard->assertDontSee('Task Tracker');

        // Dedicated Finance Portal navigation items MUST be visible
        $resDashboard->assertSee('Finance Dashboard');
        $resDashboard->assertSee('Monthly Payroll');
        $resDashboard->assertSee('EPF');
        $resDashboard->assertSee('Profit and loss');
        $resDashboard->assertSee('Income');
        $resDashboard->assertSee('Expenses');
        $resDashboard->assertSee('Operations Summary');

        $resSalaries = $this->get(route('admin.finance.salaries.index'));
        $resSalaries->assertStatus(200);

        $resPayroll = $this->get(route('admin.finance.payroll.index'));
        $resPayroll->assertStatus(200);
    }

    /**
     * Test 6: Regular Admin retains full operational CRUD access and cannot access Finance Portal.
     */
    public function test_regular_admin_retains_full_operational_access_and_cannot_access_finance(): void
    {
        $this->actingAs($this->systemAdmin);

        // Operational routes remain 200 OK
        $this->get(route('admin.dashboard'))->assertStatus(200);
        $this->get(route('admin.attendance.index'))->assertStatus(200);
        $this->get(route('admin.employees.index'))->assertStatus(200);
        $this->get(route('admin.employees.create'))->assertStatus(200);

        // Finance portal is strictly 403 Forbidden for regular Admin
        $this->get(route('admin.finance.dashboard'))->assertStatus(403);
    }

    /**
     * Test 7: DashboardRoute method redirects Super Admin to super admin dashboard and Admin to admin dashboard.
     */
    public function test_dashboard_route_resolution_for_roles(): void
    {
        $this->assertEquals(route('super_admin.dashboard'), $this->superAdmin->dashboardRoute());
        $this->assertEquals(route('admin.dashboard'), $this->systemAdmin->dashboardRoute());
    }

    /**
     * Test 8: Leaves and Extra Work summary displays actual data without hardcoded fallbacks.
     */
    public function test_leaves_and_extra_work_summary_renders_accurate_database_values(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('super_admin.leaves_extra_work.summary'));
        $response->assertStatus(200);

        // Check that multi-day leaves render their actual total days (e.g. 3 day(s) or 2 day(s))
        $response->assertSee('day(s)');
        // Ensure remote work displays formatted title instead of snake_case Remote_work
        $response->assertDontSee('Remote_work');
        // Ensure fallback string is not displayed when genuine task details exist
        $response->assertDontSee('Off-site technical tasks');
    }
}
