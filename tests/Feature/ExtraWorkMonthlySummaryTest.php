<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class ExtraWorkMonthlySummaryTest extends TestCase
{
    public function test_admin_can_view_extra_work_registry(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get('/admin/extra-work');
        $response->assertStatus(200);
        $response->assertSee('Remote & Extra Work Registry', false);
        $response->assertSee('Dual Ledger');
    }

    public function test_staff_can_view_extra_work_monitoring(): void
    {
        $staff = User::where('role', 'staff')->first();
        if (! $staff) {
            $staff = User::create([
                'name' => 'Test Staff',
                'email' => 'staff_test@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'staff',
            ]);
        }

        $response = $this->actingAs($staff)->get('/staff/extra-work');
        $response->assertStatus(200);
        $response->assertSee('Remote & Extra Work Logs', false);
        $response->assertSee('Read-Only Monitoring');
    }

    public function test_employee_can_view_personal_monthly_work_summary_in_extra_work(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        $response = $this->actingAs($employeeUser)->get('/employee/extra-work?month=2026-10');
        $response->assertStatus(200);
        $response->assertSee('Remote Work & Overtime Records', false);
        $response->assertSee('Submitted Extra Work History');
    }

    public function test_admin_monthly_report_includes_remote_and_extra_work(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['month' => '2026-09']));
        $response->assertStatus(200);
        $response->assertSee('Office Hours');
        $response->assertSee('Total Productive Hours');
        $response->assertSee('Remote & Extra', false);
        $response->assertSee('Card Grid');
        $response->assertSee("viewMode === 'grid'", false);
    }

    public function test_staff_monthly_report_includes_remote_and_extra_work(): void
    {
        $staff = User::where('role', 'staff')->first();
        if (! $staff) {
            $staff = User::create([
                'name' => 'Test Staff',
                'email' => 'staff_test@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'staff',
            ]);
        }

        $response = $this->actingAs($staff)->get(route('staff.reports.monthly', ['month' => '2026-09']));
        $response->assertStatus(200);
        $response->assertSee('Office Hours');
        $response->assertSee('Total Productive Hours');
        $response->assertSee('Remote & Extra', false);
        $response->assertSee('Card Grid');
        $response->assertSee("viewMode === 'grid'", false);
    }

    public function test_employee_monthly_summary_includes_remote_and_extra_work(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        $response = $this->actingAs($employeeUser)->get(route('employee.attendance.monthlySummary', ['month' => '2026-09']));
        $response->assertStatus(200);
        $response->assertSee('Monthly Productive Hours Completion');
        $response->assertSee('Remote &amp; Extra', false);
    }

    public function test_admin_monthly_csv_export_contains_extra_work_headers(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly.export', ['month' => '2026-09']));
        $response->assertStatus(200);
        $content = $response->streamedContent();
        $this->assertStringContainsString('Regular Office Hours', $content);
        $this->assertStringContainsString('Overtime (OT) Hours', $content);
        $this->assertStringContainsString('Night Work (Days)', $content);
        $this->assertStringContainsString('Remote Work Hours', $content);
        $this->assertStringContainsString('Combined Productive Hours', $content);
    }

    public function test_admin_dashboard_loads_cleanly(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertDontSee('Workforce Monthly Summary', false);
        $response->assertSee('Monthly Summary', false);
    }

    public function test_staff_dashboard_displays_monthly_work_summary_for_current_month(): void
    {
        $staff = User::where('role', 'staff')->first();
        if (! $staff) {
            $staff = User::create([
                'name' => 'Test Staff',
                'email' => 'staff_test@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'staff',
            ]);
        }

        $currentMonthLabel = Carbon::now()->format('F Y');
        $response = $this->actingAs($staff)->get('/staff/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Workforce Monthly Summary', false);
        $response->assertSee($currentMonthLabel, false);
    }

    public function test_employee_dashboard_displays_personal_monthly_work_summary_for_current_month(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        $currentMonthLabel = Carbon::now()->format('F Y');
        $response = $this->actingAs($employeeUser)->get('/employee/dashboard');

        $response->assertStatus(200);
        $response->assertSee('My Monthly Work Summary', false);
        $response->assertSee($currentMonthLabel, false);
        $response->assertSee('Grand Total Productive', false);
    }

    public function test_reports_default_to_current_month_without_query_param(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        $currentMonthLabel = Carbon::now()->format('F Y');

        $adminResponse = $this->actingAs($admin)->get('/admin/reports/monthly');
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee($currentMonthLabel, false);

        $employeeResponse = $this->actingAs($employeeUser)->get('/employee/monthly-summary');
        $employeeResponse->assertStatus(200);
        $employeeResponse->assertSee($currentMonthLabel, false);
        $employeeResponse->assertSee('Personal Work Summary', false);
        $employeeResponse->assertSee('Punctuality Score', false);
        $employeeResponse->assertSee('Regular Office', false);
        $employeeResponse->assertSee('Office Overtime (OT)', false);
        $employeeResponse->assertSee('Night Work', false);
        $employeeResponse->assertSee('Remote Work', false);
        $employeeResponse->assertSee('Worked Days', false);
        $employeeResponse->assertSee('Monthly Calendar Grid', false);
        $employeeResponse->assertSee('Detailed Shift Ledger', false);
        $employeeResponse->assertSee('Remote &amp; Extra Work', false);
    }

    public function test_employee_extra_work_page_renders_mobile_responsive_elements(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        $response = $this->actingAs($employeeUser)->get(route('employee.extra-work.index'));
        $response->assertStatus(200);

        // Responsive Cards & Table switcher
        $response->assertSee("viewMode: 'cards'", false);
        $response->assertSee('Cards', false);
        $response->assertSee('Table', false);

        // Mobile responsive classes and swipe hint
        $response->assertSee('Swipe table horizontally to inspect all details', false);
        $response->assertSee('overscroll-x-contain', false);

        // Modal touch-friendly and vertical stacking indicators
        $response->assertSee('id="submitExtraWorkModal"', false);
        $response->assertSee('min-h-[44px]', false);
        $response->assertSee('Submit for Review', false);
    }

    public function test_employee_extra_work_form_validation_shows_errors_without_overlap(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        // 1. Submit without reason (standard request validation)
        $response = $this->actingAs($employeeUser)
            ->from(route('employee.extra-work.index'))
            ->post(route('employee.extra-work.store'), [
                'work_date' => Carbon::today()->toDateString(),
                'work_type' => 'remote_work',
                'work_location' => 'remote',
                'start_time' => '18:00',
                'end_time' => '20:00',
                'reason' => '',
            ]);

        $response->assertSessionHasErrors(['reason']);

        // 2. Submit with same end time as start time (duration calculation failure)
        $response2 = $this->actingAs($employeeUser)
            ->from(route('employee.extra-work.index'))
            ->post(route('employee.extra-work.store'), [
                'work_date' => Carbon::today()->toDateString(),
                'work_type' => 'remote_work',
                'work_location' => 'remote',
                'start_time' => '18:00',
                'end_time' => '18:00',
                'reason' => 'Completed task after hours',
            ]);

        $response2->assertSessionHasErrors(['end_time']);
    }

    public function test_employee_can_submit_valid_remote_extra_work(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $this->assertNotNull($employeeUser);

        $response = $this->actingAs($employeeUser)
            ->from(route('employee.extra-work.index'))
            ->post(route('employee.extra-work.store'), [
                'work_date' => Carbon::today()->toDateString(),
                'work_type' => 'remote_work',
                'work_location' => 'remote',
                'start_time' => '18:00',
                'end_time' => '20:00',
                'reason' => 'Emergency deployment and database indexing support from home',
            ]);

        $response->assertRedirect(route('employee.extra-work.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('extra_works', [
            'employee_id' => $employeeUser->employee->id,
            'work_date' => Carbon::today()->toDateString(),
            'work_type' => 'remote_work',
            'work_location' => 'remote',
            'duration_hours' => 2.00,
            'status' => 'pending',
        ]);
    }
}
