<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ExtraWork;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\Payroll;
use App\Models\Shift;
use App\Models\User;
use App\Services\Finance\PayrollCalculationService;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class RemoteWorkCategoriesSeparationTest extends TestCase
{
    use DatabaseTransactions;

    private function cleanEmployeeDateRange($employeeId, string $start, string $end): void
    {
        Attendance::where('employee_id', $employeeId)
            ->whereBetween('attendance_date', [$start, $end])
            ->delete();
        ExtraWork::where('employee_id', $employeeId)
            ->whereBetween('work_date', [$start, $end])
            ->delete();
    }

    public function test_a_full_day_wfh_syncs_and_stays_in_wfh_module(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();

        $date = Carbon::parse('2027-03-01'); // Monday
        $this->cleanEmployeeDateRange($employee->id, '2027-03-01', '2027-03-31');

        $this->actingAs($employeeUser)->post(route('work-from-home.store'), [
            'work_date' => $date->toDateString(),
            'wfh_mode' => 'full_day',
            'day_type' => 'full_day',
            'work_location' => 'remote',
            'start_time' => '11:00',
            'end_time' => '14:00',
            'reason' => 'Full-day WFH sprint',
        ])->assertRedirect();

        $wfh = ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', $date)->firstOrFail();
        $this->assertEquals('remote_work', $wfh->work_type);
        $this->assertEquals('full_day', $wfh->day_type);
        $this->assertEquals('09:00:00', substr((string) $wfh->start_time, 0, 8));
        $this->assertEquals('17:00:00', substr((string) $wfh->end_time, 0, 8));
        $this->assertEquals(8.0, (float) $wfh->duration_hours);
        $this->assertEquals('pending', $wfh->status);

        // Pending WFH is not yet in approved totals
        $svc = app(WorkTimeClassificationService::class);
        $pendingSummary = $svc->getMonthlySummaryForEmployee($employee, '2027-03');
        $this->assertEquals(0.0, $pendingSummary['scheduled_remote_hours']);

        // Admin approves
        $this->actingAs($admin)->patch(route('work-from-home.updateStatus', $wfh), [
            'status' => 'approved',
        ])->assertRedirect();

        $att = Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', $date)->firstOrFail();
        $this->assertEquals('wfh', $att->status);

        $approvedSummary = $svc->getMonthlySummaryForEmployee($employee, '2027-03');
        $this->assertEquals(8.0, $approvedSummary['scheduled_remote_hours']);
        $this->assertEquals(1, $approvedSummary['full_day_wfh_days']);
        $this->assertEquals(0, $approvedSummary['days_absent']);

        // Appears in WFH module, not in Extra Work module
        $this->actingAs($admin)->get(route('work-from-home.index', ['employee_id' => $employee->id, 'date' => $date->toDateString()]))
            ->assertOk()
            ->assertSee('Full-day WFH sprint');
        $this->actingAs($admin)->get(route('admin.extra-work.index', ['employee_id' => $employee->id, 'date' => $date->toDateString()]))
            ->assertOk()
            ->assertDontSee('Full-day WFH sprint');
    }

    public function test_b_hybrid_work_splits_office_and_remote_hours_without_double_counting(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();
        $shiftId = $employee->assigned_shift_id ?? Shift::value('id');

        $date = Carbon::parse('2027-03-02'); // Tuesday
        $this->cleanEmployeeDateRange($employee->id, '2027-03-01', '2027-03-31');

        // 09:00 - 13:00 Office
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => $date->toDateString(),
            'work_location' => 'office_remote',
            'status' => 'hybrid',
            'check_in' => '2027-03-02 09:00:00',
            'check_out' => '2027-03-02 13:00:00',
            'break_duration' => 0,
            'regular_hours' => 4.00,
            'working_hours' => 4.00,
        ]);

        // 13:00 - 17:00 Remote via WFH module
        $this->actingAs($admin)->post(route('work-from-home.store'), [
            'employee_id' => $employee->id,
            'work_date' => $date->toDateString(),
            'wfh_mode' => 'hybrid',
            'day_type' => 'half_day',
            'work_location' => 'office_remote',
            'start_time' => '13:00',
            'end_time' => '17:00',
            'status' => 'approved',
            'reason' => 'Hybrid afternoon from home',
        ])->assertRedirect();

        $svc = app(WorkTimeClassificationService::class);
        $summary = $svc->getMonthlySummaryForEmployee($employee, '2027-03');

        $this->assertEquals(4.0, $summary['regular_office_hours']);
        $this->assertEquals(4.0, $summary['scheduled_remote_hours']);
        $this->assertEquals(8.0, $summary['grand_total_hours']);
        $this->assertEquals(1, $summary['hybrid_days']);
    }

    public function test_c_d_e_f_additional_work_categories_stay_separated_and_preserve_present_status(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();
        $shiftId = $employee->assigned_shift_id ?? Shift::value('id');

        $this->cleanEmployeeDateRange($employee->id, '2027-03-01', '2027-03-31');

        // Test C: Wednesday 2027-03-03 -> Office 09:00-17:00 + AHR 19:00-22:00 (3h)
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2027-03-03',
            'work_location' => 'office',
            'status' => 'present',
            'check_in' => '2027-03-03 09:00:00',
            'check_out' => '2027-03-03 17:00:00',
            'break_duration' => 0,
            'regular_hours' => 8.00,
            'working_hours' => 8.00,
        ]);
        $this->actingAs($admin)->post(route('admin.extra-work.store'), [
            'employee_id' => $employee->id,
            'work_date' => '2027-03-03',
            'work_location' => 'remote',
            'work_type' => 'after_hours_remote',
            'start_time' => '19:00',
            'end_time' => '22:00',
            'reason' => 'AHR deployment monitoring',
            'status' => 'approved',
        ])->assertRedirect();

        // Test D: Thursday 2027-03-04 -> Office 09:00-17:00 + AHO 17:30-19:30 (2h)
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2027-03-04',
            'work_location' => 'office',
            'status' => 'present',
            'check_in' => '2027-03-04 09:00:00',
            'check_out' => '2027-03-04 17:00:00',
            'break_duration' => 0,
            'regular_hours' => 8.00,
            'working_hours' => 8.00,
        ]);
        $this->actingAs($admin)->post(route('admin.extra-work.store'), [
            'employee_id' => $employee->id,
            'work_date' => '2027-03-04',
            'work_location' => 'office',
            'work_type' => 'overtime',
            'start_time' => '17:30',
            'end_time' => '19:30',
            'reason' => 'OT server maintenance',
            'status' => 'approved',
        ])->assertRedirect();

        // Test E: Sunday 2027-03-07 -> WR 09:00-13:00 (4h)
        $this->actingAs($admin)->post(route('admin.extra-work.store'), [
            'employee_id' => $employee->id,
            'work_date' => '2027-03-07',
            'work_location' => 'remote',
            'work_type' => 'weekend_remote',
            'start_time' => '09:00',
            'end_time' => '13:00',
            'reason' => 'WR Sunday hotfix',
            'status' => 'approved',
        ])->assertRedirect();

        // Test F: Saturday 2027-03-06 -> WO 09:00-14:00 (5h)
        $this->actingAs($admin)->post(route('admin.extra-work.store'), [
            'employee_id' => $employee->id,
            'work_date' => '2027-03-06',
            'work_location' => 'office',
            'work_type' => 'weekend_office',
            'start_time' => '09:00',
            'end_time' => '14:00',
            'reason' => 'WO hardware setup',
            'status' => 'approved',
        ])->assertRedirect();

        $svc = app(WorkTimeClassificationService::class);
        $summary = $svc->getMonthlySummaryForEmployee($employee, '2027-03');

        // Present preserved on Wed & Thu
        $this->assertEquals('present', Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', '2027-03-03')->value('status'));
        $this->assertEquals(16.0, $summary['regular_office_hours']);
        // AHR: 3h, NOT in OT, NOT in Night Work, NOT in Scheduled Remote
        $this->assertEquals(3.0, $summary['ahr_hours']);
        $this->assertEquals(0, $summary['night_days']);
        $this->assertEquals(0.0, $summary['scheduled_remote_hours']);
        // Weekday office after 5 PM (OT): 2h
        $this->assertEquals(2.0, $summary['overtime_hours']);
        // WR + WO: 4h + 5h = 9h off-day work
        $this->assertEquals(4.0, $summary['wr_hours']);
        $this->assertEquals(5.0, $summary['wo_hours']);
        $this->assertEquals(9.0, $summary['off_day_hours']);
        // Grand total = 16 + 2 + 3 + 9 = 30h (no double counting)
        $this->assertEquals(30.0, $summary['grand_total_hours']);

        // Does NOT appear in WFH module
        $this->actingAs($admin)->get(route('work-from-home.index', ['employee_id' => $employee->id]))
            ->assertOk()
            ->assertDontSee('AHR deployment monitoring')
            ->assertDontSee('WR Sunday hotfix');
    }

    public function test_g_validation_overlap_and_role_permissions(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();
        $staff = User::where('role', 'staff')->first() ?? User::factory()->create(['role' => 'staff']);
        $shiftId = $employee->assigned_shift_id ?? Shift::value('id');

        $testDate = now()->subDays(2)->isWeekend()
            ? now()->subDays(2)->previousWeekday()->toDateString()
            : now()->subDays(2)->toDateString();
        $this->cleanEmployeeDateRange($employee->id, $testDate, $testDate);

        // Office attendance 09:00-17:00
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => $testDate,
            'work_location' => 'office',
            'status' => 'present',
            'check_in' => $testDate.' 09:00:00',
            'check_out' => $testDate.' 17:00:00',
            'break_duration' => 0,
            'regular_hours' => 8.00,
            'working_hours' => 8.00,
        ]);

        // Overlapping AHR 15:00-18:00 must be rejected
        $this->actingAs($employeeUser)->post(route('employee.extra-work.store'), [
            'work_date' => $testDate,
            'work_type' => 'after_hours_remote',
            'start_time' => '15:00',
            'end_time' => '18:00',
            'reason' => 'Overlap test',
        ])->assertSessionHasErrors('start_time');

        // Valid AHR 18:00-20:00 succeeds as pending
        $this->actingAs($employeeUser)->post(route('employee.extra-work.store'), [
            'work_date' => $testDate,
            'work_type' => 'after_hours_remote',
            'start_time' => '18:00',
            'end_time' => '20:00',
            'reason' => 'Valid evening remote',
        ])->assertRedirect();

        $ew = ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', $testDate)->firstOrFail();

        // Employee and Staff cannot approve/reject Extra Work
        $this->actingAs($employeeUser)->patch(route('admin.extra-work.updateStatus', $ew), ['status' => 'approved'])->assertStatus(403);
        $this->actingAs($staff)->patch(route('admin.extra-work.updateStatus', $ew), ['status' => 'approved'])->assertStatus(403);

        // Admin rejection without reason fails validation
        $this->actingAs($admin)->patch(route('admin.extra-work.updateStatus', $ew), ['status' => 'rejected', 'admin_notes' => ''])
            ->assertSessionHasErrors('admin_notes');
    }

    public function test_h_payroll_compatibility_does_not_double_count_or_misclassify_ahr(): void
    {
        $employee = User::where('role', 'employee')->whereHas('employee')->firstOrFail()->employee;
        $shiftId = $employee->assigned_shift_id ?? Shift::value('id');
        $superAdmin = User::where('role', 'super_admin')->orWhere('is_super_admin', true)->firstOrFail();

        $this->cleanEmployeeDateRange($employee->id, '2027-04-01', '2027-04-30');

        EmployeeSalary::updateOrCreate(
            ['employee_id' => $employee->id],
            [
                'basic_salary' => 100000,
                'ot_hourly_rate' => 1000,
                'weekend_daily_rate' => 5000,
                'wfh_daily_allowance' => 2000,
                'overnight_hourly_rate' => 750,
                'is_epf_eligible' => true,
                'is_etf_eligible' => true,
            ]
        );

        // 1. Hybrid day (2027-04-01): Attendance hybrid + ExtraWork hybrid -> should count as 1 WFH day, NOT 2
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2027-04-01',
            'work_location' => 'office_remote',
            'status' => 'hybrid',
            'regular_hours' => 4.00,
            'working_hours' => 4.00,
        ]);
        ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => '2027-04-01',
            'work_type' => 'hybrid',
            'day_type' => 'hybrid',
            'work_location' => 'office_remote',
            'start_time' => '13:00',
            'end_time' => '17:00',
            'duration_hours' => 4.00,
            'reason' => 'Hybrid remote',
            'status' => 'approved',
        ]);

        // 2. AHR day (2027-04-02): must NOT add WFH day or OT hours
        ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => '2027-04-02',
            'work_type' => 'after_hours_remote',
            'work_location' => 'remote',
            'start_time' => '19:00',
            'end_time' => '22:00',
            'duration_hours' => 3.00,
            'reason' => 'AHR work',
            'status' => 'approved',
        ]);

        // 3. AHO day (2027-04-05): 2h -> included in OT hours
        ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => '2027-04-05',
            'work_type' => 'after_hours_office',
            'work_location' => 'office',
            'start_time' => '17:30',
            'end_time' => '19:30',
            'duration_hours' => 2.00,
            'reason' => 'AHO work',
            'status' => 'approved',
        ]);

        // 4. WR day (2027-04-04 Sunday): 1 weekend day
        ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => '2027-04-04',
            'work_type' => 'weekend_remote',
            'work_location' => 'remote',
            'start_time' => '09:00',
            'end_time' => '13:00',
            'duration_hours' => 4.00,
            'reason' => 'WR work',
            'status' => 'approved',
        ]);

        Payroll::whereDate('payroll_month', '2027-04-01')->delete();
        $calcService = app(PayrollCalculationService::class);
        $payroll = $calcService->calculateForMonth('2027-04', true);
        $item = $payroll->items()->where('employee_id', $employee->id)->firstOrFail();

        $this->assertEquals(1.0, (float) $item->wfh_days);
        $this->assertEquals(2.0, (float) $item->ot_hours);
        $this->assertEquals(1.0, (float) $item->weekend_days);
        $this->assertEquals(0.0, (float) $item->overnight_hours);
    }

    public function test_rejected_wfh_is_excluded_and_employee_dashboard_shows_wfh_section(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();

        $date = Carbon::parse('2027-05-03'); // Monday
        $this->cleanEmployeeDateRange($employee->id, '2027-05-01', '2027-05-31');

        $this->actingAs($employeeUser)->post(route('work-from-home.store'), [
            'work_date' => $date->toDateString(),
            'wfh_mode' => 'full_day',
            'day_type' => 'full_day',
            'work_location' => 'remote',
            'start_time' => '09:00',
            'end_time' => '17:00',
        ])->assertRedirect();

        $wfh = ExtraWork::where('employee_id', $employee->id)->whereDate('work_date', $date)->firstOrFail();

        $this->actingAs($admin)->patch(route('work-from-home.updateStatus', $wfh), [
            'status' => 'rejected',
            'admin_notes' => 'On-site meeting required',
        ])->assertRedirect();

        $svc = app(WorkTimeClassificationService::class);
        $summary = $svc->getMonthlySummaryForEmployee($employee, '2027-05');
        $this->assertEquals(0.0, $summary['scheduled_remote_hours']);
        $this->assertEquals(0, $summary['full_day_wfh_days']);
        $this->assertNull(Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', $date)->first());

        $this->actingAs($employeeUser)->get(route('work-from-home.index'))
            ->assertOk()
            ->assertSee('Work From Home (WFH)')
            ->assertSee('Submit WFH Request');
    }

    public function test_aho_is_rejected_for_new_requests_and_night_work_requires_admin_authorisation(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->firstOrFail();
        $employee = $employeeUser->employee;
        $admin = User::where('role', 'admin')->where('is_super_admin', false)->firstOrFail();
        $this->cleanEmployeeDateRange($employee->id, '2026-12-10', '2026-12-14');

        // New AHO submissions are rejected for both employee and admin
        $this->actingAs($employeeUser)->post(route('employee.extra-work.store'), [
            'work_date' => '2026-12-14',
            'work_type' => 'after_hours_office',
            'start_time' => '17:30',
            'end_time' => '19:30',
            'reason' => 'Legacy AHO attempt',
        ])->assertSessionHasErrors('work_type');

        $this->actingAs($admin)->post(route('admin.extra-work.store'), [
            'employee_id' => $employee->id,
            'work_date' => '2026-12-14',
            'work_type' => 'after_hours_office',
            'start_time' => '17:30',
            'end_time' => '19:30',
            'reason' => 'Legacy AHO attempt',
            'status' => 'approved',
        ])->assertSessionHasErrors('work_type');

        // Employees cannot self-submit night_work
        $this->actingAs($employeeUser)->post(route('employee.extra-work.store'), [
            'work_date' => '2026-12-14',
            'work_type' => 'night_work',
            'start_time' => '19:00',
            'end_time' => '22:00',
            'reason' => 'Self night work attempt',
        ])->assertSessionHasErrors('work_type');

        // Weekday OT cannot be submitted on a weekend
        $this->actingAs($employeeUser)->post(route('employee.extra-work.store'), [
            'work_date' => '2026-12-12', // Saturday
            'work_type' => 'overtime',
            'start_time' => '09:00',
            'end_time' => '13:00',
            'reason' => 'Weekend OT attempt',
        ])->assertSessionHasErrors('work_date');

        // Historical AHO records remain preserved and appear under OT filter
        $historicalAho = ExtraWork::create([
            'employee_id' => $employee->id,
            'work_date' => '2026-12-10',
            'work_type' => 'after_hours_office',
            'work_location' => 'office',
            'day_type' => 'after_hours',
            'start_time' => '17:30',
            'end_time' => '19:30',
            'duration_hours' => 2.00,
            'reason' => 'Historical AHO record',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)->get(route('admin.extra-work.index', ['work_type' => 'overtime']))
            ->assertOk()
            ->assertSee('Historical AHO record')
            ->assertDontSee('Overtime (Legacy)');
        $this->assertDatabaseHas('extra_works', ['id' => $historicalAho->id, 'work_type' => 'after_hours_office']);
    }
}
