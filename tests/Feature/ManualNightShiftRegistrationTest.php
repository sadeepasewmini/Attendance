<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Finance\AccountingPeriod;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\Payroll;
use App\Models\NightShiftAuditLog;
use App\Models\Shift;
use App\Models\User;
use App\Services\Finance\PayrollCalculationService;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ManualNightShiftRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $admin;

    protected User $staff;

    protected User $employeeUser;

    protected Employee $employee;

    protected Shift $dayShift;

    protected Shift $nightShift;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dayShift = Shift::firstOrCreate(
            ['name' => 'Day Shift'],
            [
                'type' => 'day',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'grace_period' => 15,
                'break_duration' => 0,
                'status' => 'active',
            ]
        );

        $this->nightShift = Shift::firstOrCreate(
            ['name' => 'Night Shift'],
            [
                'type' => 'night',
                'start_time' => '20:00:00',
                'end_time' => '05:00:00',
                'grace_period' => 15,
                'break_duration' => 60,
                'status' => 'active',
            ]
        );

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'test_superadmin@attendance.com'],
            [
                'name' => 'Test Super Admin',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        $this->admin = User::firstOrCreate(
            ['email' => 'test_admin@attendance.com'],
            [
                'name' => 'Test Admin',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        $this->staff = User::firstOrCreate(
            ['email' => 'test_staff@attendance.com'],
            [
                'name' => 'Test Staff',
                'password' => bcrypt('password'),
                'role' => 'staff',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        $this->employeeUser = User::firstOrCreate(
            ['email' => 'test_employee@attendance.com'],
            [
                'name' => 'Test Employee',
                'password' => bcrypt('password'),
                'role' => 'employee',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        $this->employee = Employee::firstOrCreate(
            ['user_id' => $this->employeeUser->id],
            [
                'employee_id' => 'EMP-TEST-99',
                'full_name' => 'Test Employee',
                'email' => 'test_employee@attendance.com',
                'job_position' => 'Software Engineer',
                'assigned_shift_id' => $this->dayShift->id,
                'joining_date' => '2026-01-01',
                'status' => 'active',
            ]
        );

        EmployeeSalary::updateOrCreate(
            ['employee_id' => $this->employee->id],
            [
                'basic_salary' => 100000.00,
                'ot_hourly_rate' => 650.00,
                'overnight_hourly_rate' => 750.00,
                'weekend_daily_rate' => 5000.00,
                'wfh_daily_allowance' => 2000.00,
                'is_active' => true,
            ]
        );

        AccountingPeriod::where('period_key', '2026-11')->update(['is_locked' => false]);
        Payroll::where('payroll_month', '2026-11-01')->update(['status' => 'draft']);
    }

    /**
     * Scenario 1: Employee checks out at 5:00 PM – Night Shift remains OFF.
     */
    public function test_scenario_1_checkout_at_5pm_night_shift_remains_off(): void
    {
        $date = Carbon::parse('2026-11-02'); // Monday
        $att = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => $date->toDateString()],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => $date->copy()->setTime(9, 0, 0),
                'check_out' => $date->copy()->setTime(17, 0, 0),
                'working_hours' => 8.00,
                'regular_hours' => 8.00,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'is_night_shift' => false,
                'worked_night_shift' => false,
                'status' => 'present',
            ]
        );

        $this->assertFalse($att->is_night_shift);
        $this->assertEquals(0, $att->night_days);
        $this->assertFalse($att->is_night_day);
        $this->assertEquals(8.00, (float) $att->working_hours);
        $this->assertEquals(0.00, (float) $att->overtime_hours);
    }

    /**
     * Scenario 2: Employee checks out at 11:30 PM – Night Shift remains OFF unless manually activated.
     */
    public function test_scenario_2_checkout_at_1130pm_night_shift_remains_off_without_manual_activation(): void
    {
        $date = Carbon::parse('2026-11-03'); // Tuesday
        $service = app(WorkTimeClassificationService::class);
        $metrics = $service->classifyInterval(
            $date,
            $date->copy()->setTime(9, 0, 0),
            $date->copy()->setTime(23, 30, 0),
            'office',
            $this->dayShift
        );

        // Verification of metrics from classification service
        $this->assertEquals(8.00, $metrics['regular_hours']);
        $this->assertEquals(6.50, $metrics['overtime_hours']);
        $this->assertEquals(0, $metrics['night_days']);
        $this->assertFalse($metrics['is_night_day']);

        $att = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => $date->toDateString()],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => $date->copy()->setTime(9, 0, 0),
                'check_out' => $date->copy()->setTime(23, 30, 0),
                'working_hours' => 8.00,
                'regular_hours' => 8.00,
                'overtime_hours' => 6.50,
                'night_hours' => 0.00,
                'is_night_shift' => false,
                'worked_night_shift' => false,
                'status' => 'present',
            ]
        );

        $this->assertFalse($att->is_night_shift);
        $this->assertEquals(0, $att->night_days);
        $this->assertFalse($att->is_night_day);
        $this->assertEquals(6.50, (float) $att->overtime_hours);
    }

    /**
     * Scenario 3: Employee works past midnight – Night Shift remains OFF unless manually activated.
     */
    public function test_scenario_3_work_past_midnight_night_shift_remains_off(): void
    {
        $date = Carbon::parse('2026-11-04'); // Wednesday
        $att = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => $date->toDateString()],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => $date->copy()->setTime(9, 0, 0),
                'check_out' => $date->copy()->addDay()->setTime(1, 0, 0), // 1:00 AM next day
                'working_hours' => 8.00,
                'regular_hours' => 8.00,
                'overtime_hours' => 8.00,
                'night_hours' => 0.00,
                'is_night_shift' => false,
                'worked_night_shift' => false,
                'status' => 'present',
            ]
        );

        $this->assertFalse($att->is_night_shift);
        $this->assertEquals(0, $att->night_days);
        $this->assertFalse($att->is_night_day);
    }

    /**
     * Scenario 4: Admin clicks the Night button – Night Shift becomes ACTIVE and audit log is recorded.
     */
    public function test_scenario_4_admin_clicks_night_button_becomes_active_and_audited(): void
    {
        $date = Carbon::parse('2026-11-05');
        $att = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => $date->toDateString()],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => $date->copy()->setTime(9, 0, 0),
                'check_out' => $date->copy()->setTime(23, 30, 0),
                'working_hours' => 8.00,
                'regular_hours' => 8.00,
                'overtime_hours' => 6.50,
                'is_night_shift' => false,
                'worked_night_shift' => false,
                'status' => 'present',
            ]
        );

        $response = $this->actingAs($this->admin)->post(route('admin.attendance.toggleNightShift', $att));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $att->refresh();
        $this->assertTrue($att->is_night_shift);
        $this->assertTrue($att->worked_night_shift);
        $this->assertEquals($this->admin->id, $att->night_shift_marked_by);
        $this->assertNotNull($att->night_shift_marked_at);
        $this->assertEquals(1, $att->night_days);
        $this->assertTrue($att->is_night_day);

        // Audit log check
        $log = NightShiftAuditLog::where('attendance_id', $att->id)->latest()->first();
        $this->assertNotNull($log);
        $this->assertEquals($this->employee->id, $log->employee_id);
        $this->assertFalse((bool) $log->previous_status);
        $this->assertTrue((bool) $log->new_status);
        $this->assertEquals('activated', $log->action);
        $this->assertEquals($this->admin->id, $log->user_id);
    }

    /**
     * Scenario 5: Super Admin clicks the Night button – Night Shift becomes ACTIVE.
     */
    public function test_scenario_5_super_admin_clicks_night_button_becomes_active(): void
    {
        $date = Carbon::parse('2026-11-06');
        $att = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => $date->toDateString()],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => $date->copy()->setTime(9, 0, 0),
                'check_out' => $date->copy()->setTime(17, 0, 0),
                'working_hours' => 8.00,
                'regular_hours' => 8.00,
                'overtime_hours' => 0.00,
                'is_night_shift' => false,
                'worked_night_shift' => false,
                'status' => 'present',
            ]
        );

        $response = $this->actingAs($this->superAdmin)->post(route('admin.attendance.toggleNightShift', $att));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $att->refresh();
        $this->assertTrue($att->is_night_shift);
        $this->assertEquals($this->superAdmin->id, $att->night_shift_marked_by);

        $log = NightShiftAuditLog::where('attendance_id', $att->id)->latest()->first();
        $this->assertNotNull($log);
        $this->assertEquals($this->superAdmin->id, $log->user_id);
        $this->assertEquals('activated', $log->action);
    }

    /**
     * Scenario 6: Employee or Staff attempts to activate Night Shift – access must be denied (403 Forbidden).
     */
    public function test_scenario_6_employee_or_staff_access_denied(): void
    {
        $date = Carbon::parse('2026-11-09');
        $att = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => $date->toDateString()],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => $date->copy()->setTime(9, 0, 0),
                'check_out' => $date->copy()->setTime(23, 0, 0),
                'is_night_shift' => false,
                'status' => 'present',
            ]
        );

        // Staff attempt
        $responseStaff = $this->actingAs($this->staff)->post(route('admin.attendance.toggleNightShift', $att));
        $responseStaff->assertForbidden();

        // Employee attempt
        $responseEmp = $this->actingAs($this->employeeUser)->post(route('admin.attendance.toggleNightShift', $att));
        $responseEmp->assertForbidden();

        $att->refresh();
        $this->assertFalse($att->is_night_shift);
    }

    /**
     * Scenario 7: Admin deactivates Night Shift – the record returns to NOT MARKED, subject to payroll locking rules.
     */
    public function test_scenario_7_admin_deactivates_night_shift_and_checks_locking_rules(): void
    {
        $date = Carbon::parse('2026-11-10');
        $att = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => $date->toDateString()],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => $date->copy()->setTime(9, 0, 0),
                'check_out' => $date->copy()->setTime(23, 0, 0),
                'is_night_shift' => true,
                'worked_night_shift' => true,
                'status' => 'present',
            ]
        );

        // Deactivate
        $response = $this->actingAs($this->admin)->post(route('admin.attendance.toggleNightShift', $att));
        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $att->refresh();
        $this->assertFalse($att->is_night_shift);
        $this->assertEquals(0, $att->night_days);
        $this->assertNull($att->night_shift_marked_by);

        // Deactivation audit log
        $log = NightShiftAuditLog::where('attendance_id', $att->id)->latest()->first();
        $this->assertEquals('deactivated', $log->action);
        $this->assertFalse((bool) $log->new_status);

        // Test payroll locking rule
        AccountingPeriod::updateOrCreate(
            ['period_key' => '2026-11'],
            ['year' => 2026, 'month' => 11, 'is_locked' => true]
        );

        $responseLocked = $this->actingAs($this->admin)->post(route('admin.attendance.toggleNightShift', $att));
        $responseLocked->assertSessionHasErrors('night_shift');

        // Unlocked period for cleanup
        AccountingPeriod::where('period_key', '2026-11')->update(['is_locked' => false]);
    }

    /**
     * Scenario 8: Payroll only considers manually activated Night Shift records.
     */
    public function test_scenario_8_payroll_only_considers_manually_activated_records(): void
    {
        Attendance::where('employee_id', $this->employee->id)
            ->whereYear('attendance_date', 2026)
            ->whereMonth('attendance_date', 12)
            ->delete();

        // Day 1: Worked until 11:30 PM, but NOT manually marked as night shift
        Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => '2026-12-16'],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => Carbon::parse('2026-12-16 09:00:00'),
                'check_out' => Carbon::parse('2026-12-16 23:30:00'),
                'working_hours' => 8.00,
                'regular_hours' => 8.00,
                'overtime_hours' => 6.50,
                'is_night_shift' => false,
                'worked_night_shift' => false,
                'status' => 'present',
            ]
        );

        // Day 2: Worked until 11:00 PM, MANUALLY ACTIVATED as night shift
        Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => '2026-12-17'],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => Carbon::parse('2026-12-17 09:00:00'),
                'check_out' => Carbon::parse('2026-12-17 23:00:00'),
                'working_hours' => 8.00,
                'regular_hours' => 8.00,
                'overtime_hours' => 6.00,
                'is_night_shift' => true,
                'worked_night_shift' => true,
                'night_shift_marked_by' => $this->admin->id,
                'night_shift_marked_at' => now(),
                'status' => 'present',
            ]
        );

        $payrollService = app(PayrollCalculationService::class);
        $payroll = $payrollService->calculateForMonth('2026-12');

        $empItem = $payroll->items->firstWhere('employee_id', $this->employee->id);
        $this->assertNotNull($empItem);

        // Exactly 1 night day should be calculated (from Day 2 only, Day 1 must NOT be counted)
        $this->assertEquals(1.0, (float) $empItem->overnight_hours);
        $this->assertEquals(750.00, (float) $empItem->calculated_overnight_amount);
    }

    /**
     * Scenario 9: Existing attendance duration and overtime calculations remain unchanged.
     */
    public function test_scenario_9_existing_duration_and_overtime_remain_unchanged(): void
    {
        $date = Carbon::parse('2026-11-18');
        $att = Attendance::updateOrCreate(
            ['employee_id' => $this->employee->id, 'attendance_date' => $date->toDateString()],
            [
                'shift_id' => $this->dayShift->id,
                'check_in' => $date->copy()->setTime(9, 0, 0),
                'check_out' => $date->copy()->setTime(23, 30, 0),
                'working_hours' => 8.00,
                'regular_hours' => 8.00,
                'overtime_hours' => 6.50,
                'is_night_shift' => false,
                'worked_night_shift' => false,
                'status' => 'present',
            ]
        );

        $this->assertEquals('8h 00m', $att->formatted_duration);
        $this->assertEquals(6.50, (float) $att->overtime_hours);

        // Now activate night shift
        $this->actingAs($this->admin)->post(route('admin.attendance.toggleNightShift', $att));

        $att->refresh();
        $this->assertTrue($att->is_night_shift);
        $this->assertEquals('8h 00m', $att->formatted_duration);
        $this->assertEquals(6.50, (float) $att->overtime_hours);
        $this->assertEquals(1, $att->night_days);
    }
}
