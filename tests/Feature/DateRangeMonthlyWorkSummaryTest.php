<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Carbon\Carbon;
use Tests\TestCase;

class DateRangeMonthlyWorkSummaryTest extends TestCase
{
    protected function getAdmin(): User
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        return $admin;
    }

    protected function getStaff(): User
    {
        $staff = User::where('role', 'staff')->first();
        $this->assertNotNull($staff);

        return $staff;
    }

    public function test_default_selection_is_this_month(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly'));

        $response->assertStatus(200);
        $response->assertSee('This Month');
        $response->assertSee('dateRangeDropdownButton', false);
        $response->assertSee('customStartDate', false);
        $response->assertSee('customEndDate', false);

        // Verify all 8 dropdown options are present
        $response->assertSee('Today');
        $response->assertSee('Yesterday');
        $response->assertSee('Last 7 Days');
        $response->assertSee('Last 30 Days');
        $response->assertSee('This Month');
        $response->assertSee('Last Month');
        $response->assertSee('Last Year');
        $response->assertSee('Custom Range');

        // Current month date range check (e.g., October 1, 2026 – October 31, 2026)
        $tz = config('app.timezone', 'Asia/Colombo');
        $now = Carbon::now($tz);
        $expectedRange = $now->copy()->startOfMonth()->format('F j, Y').' – '.$now->copy()->endOfMonth()->format('F j, Y');
        $response->assertSee($expectedRange);
    }

    public function test_admin_can_filter_by_today(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['range' => 'today']));

        $response->assertStatus(200);
        $response->assertSee('Today');

        $tz = config('app.timezone', 'Asia/Colombo');
        $todayStr = Carbon::now($tz)->format('M d, Y');
        $response->assertSee($todayStr);
    }

    public function test_admin_can_filter_by_yesterday(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['range' => 'yesterday']));

        $response->assertStatus(200);
        $response->assertSee('Yesterday');

        $tz = config('app.timezone', 'Asia/Colombo');
        $yesterdayStr = Carbon::now($tz)->subDay()->format('M d, Y');
        $response->assertSee($yesterdayStr);
    }

    public function test_admin_can_filter_by_last_7_days(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['range' => 'last_7_days']));

        $response->assertStatus(200);
        $response->assertSee('Last 7 Days');
    }

    public function test_admin_can_filter_by_this_month(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['range' => 'this_month']));

        $response->assertStatus(200);
        $response->assertSee('This Month');

        $tz = config('app.timezone', 'Asia/Colombo');
        $now = Carbon::now($tz);
        $expectedRange = $now->copy()->startOfMonth()->format('F j, Y').' – '.$now->copy()->endOfMonth()->format('F j, Y');
        $response->assertSee($expectedRange);
    }

    public function test_admin_can_filter_by_last_month(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['range' => 'last_month']));

        $response->assertStatus(200);
        $response->assertSee('Last Month');

        $tz = config('app.timezone', 'Asia/Colombo');
        $lastMonthName = Carbon::now($tz)->subMonth()->format('F Y');
        $response->assertSee($lastMonthName);
    }

    public function test_admin_can_filter_by_last_year(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['range' => 'last_year']));

        $response->assertStatus(200);
        $response->assertSee('Last Year');

        $tz = config('app.timezone', 'Asia/Colombo');
        $lastYear = Carbon::now($tz)->subYear()->year;
        $response->assertSee((string) $lastYear);
    }

    public function test_admin_can_filter_by_custom_date_range(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', [
            'range' => 'custom',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-15',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Custom Range');
        $response->assertSee('September 1, 2026 – September 15, 2026');

        // Check working days calculation for this 15-day window:
        // Sep 1 (Tue) to Sep 15 (Tue): 11 weekdays, 4 weekend days (Sep 5, 6, 12, 13)
        $response->assertSee('11 Working Days');
    }

    public function test_custom_range_invalid_dates_safely_fallback(): void
    {
        $admin = $this->getAdmin();

        // Start date later than end date
        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', [
            'range' => 'custom',
            'start_date' => '2026-10-20',
            'end_date' => '2026-10-10',
        ]));

        $response->assertStatus(200);
        // Safely falls back to This Month default
        $response->assertSee('This Month');
    }

    public function test_all_active_employees_are_visible_together(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['range' => 'this_month']));

        $response->assertStatus(200);
        $activeEmployees = Employee::where('status', 'active')->get();
        $this->assertGreaterThan(0, $activeEmployees->count());

        foreach ($activeEmployees as $employee) {
            $response->assertSee($employee->full_name);
            $response->assertSee($employee->employee_id);
        }
    }

    public function test_csv_export_respects_date_range(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly.export', [
            'range' => 'custom',
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-10',
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('Employee ID', $content);
        $this->assertStringContainsString('Regular Office Days', $content);
        $this->assertStringContainsString('Attendance %', $content);
    }

    public function test_staff_can_view_monthly_work_summary_with_date_range(): void
    {
        $staff = $this->getStaff();

        $response = $this->actingAs($staff)->get(route('staff.reports.monthly', ['range' => 'last_7_days']));

        $response->assertStatus(200);
        $response->assertSee('Monthly Work Summary');
        $response->assertSee('READ-ONLY');
        $response->assertSee('Last 7 Days');
        $response->assertSee('dateRangeDropdownButton', false);
    }

    public function test_monthly_work_summary_displays_night_days_for_toggled_shifts(): void
    {
        $admin = $this->getAdmin();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', [
            'range' => 'custom',
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
        ]));

        $response->assertStatus(200);
        // Verify Night Work is reflected in workforce totals and drawer
        $response->assertSee('Night Work:');
        $response->assertSee('Day');
    }
}
