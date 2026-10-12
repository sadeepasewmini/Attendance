<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Tests\TestCase;

class SingleSheetMonthlyWorkSummaryTest extends TestCase
{
    public function test_admin_can_view_single_sheet_monthly_work_summary(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->assertNotNull($admin);

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['month' => '2026-10']));

        $response->assertStatus(200);
        $response->assertSee('Monthly Work Summary');
        $response->assertSee('End of Month Work Summary');
        $response->assertSee('October 2026');

        // Verify Top 8 Summary Cards headers
        $response->assertSee('Total Employees');
        $response->assertSee('Working Days');
        $response->assertSee('Expected Hours');
        $response->assertSee('Worked Days');
        $response->assertSee('Worked Hours');
        $response->assertSee('Late Days');
        $response->assertSee('Absent Days');
        $response->assertSee('Leave Days');

        // Verify Table Column Headers
        $response->assertSee('Employee');
        $response->assertSee('Shift');
        $response->assertSee('Remote');
        $response->assertSee('Overtime');
        $response->assertSee('Action');

        // Verify Dynamic Total Row exists
        $response->assertSee('TOTAL');

        // Verify All active employees are displayed in one sheet
        $employees = Employee::where('status', 'active')->get();
        foreach ($employees as $employee) {
            $response->assertSee($employee->full_name);
            $response->assertSee($employee->employee_id);
        }
    }

    public function test_weekend_days_are_excluded_from_working_days(): void
    {
        $admin = User::where('role', 'admin')->first();

        // October 2026 has 31 days: 22 weekdays (Mon-Fri) and 9 weekend days (Sat-Sun: Oct 3,4, 10,11, 17,18, 24,25, 31)
        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['month' => '2026-10']));

        $response->assertStatus(200);
        $response->assertSee('22 Working Days');
        $response->assertSee('Weekend Off');
    }

    public function test_expected_hours_calculation_uses_shift_duration(): void
    {
        $dayShift = Shift::where('type', 'day')->first();
        $this->assertNotNull($dayShift);
        // Day shift: 09:00 - 17:00 (8 hours)
        $this->assertEquals(8.0, (float) $dayShift->expected_work_hours);

        $nightShift = Shift::where('type', 'night')->first();
        $this->assertNotNull($nightShift);
        // Night shift: 20:00 - 05:00 (9h - 1h break = 8 hours)
        $this->assertEquals(8.0, (float) $nightShift->expected_work_hours);
    }

    public function test_remote_and_overtime_remain_separate_columns(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['month' => '2026-10']));

        $response->assertStatus(200);
        // Check that separate columns and summary banner badges are present
        $response->assertSee('Regular Office:');
        $response->assertSee('Overtime (OT):');
        $response->assertSee('Night Work:');
        $response->assertSee('Remote Work:');
    }

    public function test_admin_can_export_monthly_work_summary_csv(): void
    {
        $admin = User::where('role', 'admin')->first();

        $response = $this->actingAs($admin)->get(route('admin.reports.monthly.export', ['month' => '2026-10']));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $content = $response->streamedContent();
        $this->assertStringContainsString('Employee ID', $content);
        $this->assertStringContainsString('Employee Name', $content);
        $this->assertStringContainsString('Shift', $content);
        $this->assertStringContainsString('Working Days', $content);
        $this->assertStringContainsString('Expected Hours', $content);
        $this->assertStringContainsString('Worked Days', $content);
        $this->assertStringContainsString('Regular Office Hours', $content);
        $this->assertStringContainsString('Overtime (OT) Hours', $content);
        $this->assertStringContainsString('Night Work (Days)', $content);
        $this->assertStringContainsString('Remote Work Hours', $content);
        $this->assertStringContainsString('Combined Productive Hours', $content);
    }

    public function test_staff_can_view_single_sheet_monthly_work_summary_in_read_only(): void
    {
        $staff = User::where('role', 'staff')->first();
        $this->assertNotNull($staff);

        $response = $this->actingAs($staff)->get(route('staff.reports.monthly', ['month' => '2026-10']));

        $response->assertStatus(200);
        $response->assertSee('Monthly Work Summary');
        $response->assertSee('READ-ONLY');
        $response->assertSee('Total Employees');
        $response->assertSee('Working Days');
        $response->assertSee('Expected Hours');
        $response->assertSee('Worked Days');
        $response->assertSee('Worked Hours');
        $response->assertSee('TOTAL');
    }
}
