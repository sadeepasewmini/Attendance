<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Finance\AccountingPeriod;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\Payroll;
use App\Models\Finance\PayrollItem;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\Finance\PayrollCalculationService;
use App\Services\HolidayService;
use App\Services\LeaveAttendanceSynchronizationService;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HolidayManagementModuleTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $superAdmin;

    protected User $staff;

    protected User $employeeUser;

    protected Employee $employee;

    protected Shift $shift;

    protected LeaveType $leaveType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Holiday Test Admin',
            'email' => 'holiday_admin_'.uniqid().'@attendance.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->superAdmin = User::create([
            'name' => 'Holiday Test Super Admin',
            'email' => 'holiday_superadmin_'.uniqid().'@attendance.test',
            'password' => bcrypt('password'),
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        $this->staff = User::create([
            'name' => 'Holiday Test Staff',
            'email' => 'holiday_staff_'.uniqid().'@attendance.test',
            'password' => bcrypt('password'),
            'role' => 'staff',
            'status' => 'active',
        ]);

        $this->employeeUser = User::create([
            'name' => 'Holiday Test Employee',
            'email' => 'holiday_emp_'.uniqid().'@attendance.test',
            'password' => bcrypt('password'),
            'role' => 'employee',
            'status' => 'active',
        ]);

        $this->shift = Shift::create([
            'name' => 'Holiday Standard Shift '.uniqid(),
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'grace_period' => 15,
            'break_duration' => 0,
            'status' => 'active',
        ]);

        $this->employee = Employee::create([
            'user_id' => $this->employeeUser->id,
            'employee_id' => 'EMP-HOL-'.random_int(1000, 9999),
            'full_name' => 'Nimali Perera',
            'email' => $this->employeeUser->email,
            'phone' => '0770001112',
            'job_position' => 'Systems Analyst',
            'joining_date' => '2025-01-01',
            'assigned_shift_id' => $this->shift->id,
            'status' => 'active',
            'annual_leave_quota' => 14,
            'sick_leave_quota' => 10,
            'casual_leave_quota' => 7,
        ]);

        $this->leaveType = LeaveType::firstOrCreate(
            ['name' => 'Annual Holiday Sync Leave'],
            [
                'days_allowed' => 14,
                'color' => '#2563EB',
                'status' => 'active',
            ]
        );

        // WAMP test DB uses MyISAM tables where SQL transactions do not roll back;
        // guarantee clean 2027+ fixture state before each test runs.
        $this->purgeTestDomainRows();
    }

    protected function tearDown(): void
    {
        $this->purgeTestDomainRows();

        if (isset($this->employee)) {
            Attendance::where('employee_id', $this->employee->id)->delete();
            LeaveRequest::where('employee_id', $this->employee->id)->delete();
            EmployeeSalary::where('employee_id', $this->employee->id)->delete();
            PayrollItem::where('employee_id', $this->employee->id)->delete();
            Employee::where('id', $this->employee->id)->delete();
        }

        if (isset($this->shift)) {
            Shift::where('id', $this->shift->id)->delete();
        }

        $userIds = array_filter([
            $this->admin->id ?? null,
            $this->superAdmin->id ?? null,
            $this->staff->id ?? null,
            $this->employeeUser->id ?? null,
        ]);

        if (! empty($userIds)) {
            DB::table('system_notifications')->whereIn('user_id', $userIds)->delete();
            User::whereIn('id', $userIds)->delete();
        }

        parent::tearDown();
    }

    protected function purgeTestDomainRows(): void
    {
        Holiday::where('start_date', '>=', '2027-01-01')->delete();
        $payrollIds = Payroll::where('payroll_month', '>=', '2027-01-01')->pluck('id');
        if ($payrollIds->isNotEmpty()) {
            PayrollItem::whereIn('payroll_id', $payrollIds)->delete();
            Payroll::whereIn('id', $payrollIds)->delete();
        }
        AccountingPeriod::where('year', '>=', 2027)->delete();
        DB::table('finance_audit_logs')->where('module', 'holidays')->delete();
        DB::table('system_notifications')->where('type', 'holiday_announcement')->delete();
        Attendance::where('attendance_date', '>=', '2027-01-01')->delete();
        LeaveRequest::where('start_date', '>=', '2027-01-01')->delete();
    }

    public function test_admin_can_create_single_day_holiday_and_broadcast_notification(): void
    {
        $this->travelTo(Carbon::parse('2027-01-10 09:00:00'));

        $response = $this->actingAs($this->admin)->post(route('admin.holidays.store'), [
            'name' => 'Christmas Day',
            'type' => 'public',
            'start_date' => '2027-12-25',
            'end_date' => '2027-12-25',
            'description' => 'Annual Christmas public holiday',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('admin.holidays.index', ['year' => 2027]));

        $holiday = Holiday::where('name', 'Christmas Day')
            ->whereDate('start_date', '2027-12-25')
            ->first();

        $this->assertNotNull($holiday);
        $this->assertSame('2027-12-25', $holiday->start_date->toDateString());
        $this->assertSame('2027-12-25', $holiday->end_date->toDateString());
        $this->assertSame('2027-12-25', $holiday->date->toDateString());
        $this->assertSame(1, $holiday->duration);
        $this->assertSame('public', $holiday->type);
        $this->assertSame('active', $holiday->status);
        $this->assertSame($this->admin->id, $holiday->created_by);

        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->employeeUser->id,
            'type' => 'holiday_announcement',
            'title' => 'Upcoming Holiday Announcement',
        ]);
    }

    public function test_admin_can_create_multi_day_holiday_period_and_expand_all_dates(): void
    {
        $this->travelTo(Carbon::parse('2027-03-01 09:00:00'));

        $response = $this->actingAs($this->admin)->post(route('admin.holidays.store'), [
            'name' => 'Sinhala & Hindu New Year',
            'type' => 'public',
            'start_date' => '2027-04-11',
            'end_date' => '2027-04-16',
            'description' => 'Traditional New Year holiday week',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('admin.holidays.index', ['year' => 2027]));

        $holiday = Holiday::where('name', 'Sinhala & Hindu New Year')->first();
        $this->assertNotNull($holiday);
        $this->assertSame(6, $holiday->duration);

        $dates = Holiday::getActiveHolidayDatesInRange('2027-04-01', '2027-04-30');
        $this->assertSame([
            '2027-04-11',
            '2027-04-12',
            '2027-04-13',
            '2027-04-14',
            '2027-04-15',
            '2027-04-16',
        ], $dates);

        $this->assertTrue(Holiday::isHoliday('2027-04-13'));
        $this->assertFalse(Holiday::isHoliday('2027-04-17'));
        $this->assertSame('Sinhala & Hindu New Year', Holiday::getHolidayForDate('2027-04-15')?->name);

        // April 2027: 30 total days (8 weekend Sat/Sun + 22 weekdays).
        // 11 Apr 2027 is Sunday (weekend, not double-counted); 12-16 Apr are 5 weekdays.
        $calc = app(HolidayService::class)->calculateWorkingDaysAndHours('2027-04-01', '2027-04-30');
        $this->assertSame(30, $calc['total_days']);
        $this->assertSame(8, $calc['weekend_days']);
        $this->assertSame(6, $calc['holiday_days']);
        $this->assertSame(5, $calc['holiday_weekdays']);
        $this->assertSame(17, $calc['working_days']);
        $this->assertSame(136.0, $calc['expected_hours']);
    }

    public function test_validation_rejects_invalid_date_order_and_exact_duplicate_holidays(): void
    {
        $invalidOrder = $this->actingAs($this->admin)->post(route('admin.holidays.store'), [
            'name' => 'Backwards Holiday',
            'type' => 'company',
            'start_date' => '2027-07-20',
            'end_date' => '2027-07-18',
            'status' => 'active',
        ]);

        $invalidOrder->assertSessionHasErrors('end_date');
        $this->assertDatabaseMissing('holidays', ['name' => 'Backwards Holiday']);

        Holiday::create([
            'name' => 'Company Retreat',
            'type' => 'company',
            'start_date' => '2027-07-15',
            'end_date' => '2027-07-16',
            'status' => 'active',
        ]);

        $duplicate = $this->actingAs($this->admin)->post(route('admin.holidays.store'), [
            'name' => '  company retreat ',
            'type' => 'company',
            'start_date' => '2027-07-15',
            'end_date' => '2027-07-16',
            'status' => 'active',
        ]);

        $duplicate->assertSessionHasErrors('name');
        $this->assertSame(1, Holiday::where('name', 'Company Retreat')->count());
    }

    public function test_validation_warns_on_overlapping_holidays_and_allows_explicit_confirmation(): void
    {
        Holiday::create([
            'name' => 'Vesak Break',
            'type' => 'public',
            'start_date' => '2027-08-10',
            'end_date' => '2027-08-14',
            'status' => 'active',
        ]);

        $blocked = $this->actingAs($this->admin)->post(route('admin.holidays.store'), [
            'name' => 'Special Founders Day',
            'type' => 'special',
            'start_date' => '2027-08-13',
            'end_date' => '2027-08-15',
            'status' => 'active',
        ]);

        $blocked->assertSessionHasErrors(['start_date', 'overlap_detected']);
        $this->assertDatabaseMissing('holidays', ['name' => 'Special Founders Day']);

        $confirmed = $this->actingAs($this->admin)->post(route('admin.holidays.store'), [
            'name' => 'Special Founders Day',
            'type' => 'special',
            'start_date' => '2027-08-13',
            'end_date' => '2027-08-15',
            'status' => 'active',
            'confirm_overlap' => '1',
        ]);

        $confirmed->assertRedirect(route('admin.holidays.index', ['year' => 2027]));
        $this->assertDatabaseHas('holidays', ['name' => 'Special Founders Day']);
    }

    public function test_admin_can_update_holiday_and_inactive_holidays_restore_working_days(): void
    {
        $this->travelTo(Carbon::parse('2027-05-01 09:00:00'));

        $holiday = Holiday::create([
            'name' => 'Poson Special Day',
            'type' => 'special',
            'start_date' => '2027-06-07', // Monday
            'end_date' => '2027-06-07',
            'status' => 'active',
        ]);

        $service = app(HolidayService::class);
        $beforeUpdate = $service->calculateWorkingDaysAndHours('2027-06-01', '2027-06-30');
        // June 2027 has 22 weekdays; minus 1 active Monday holiday = 21
        $this->assertSame(21, $beforeUpdate['working_days']);
        $this->assertSame(1, $beforeUpdate['holiday_weekdays']);

        $response = $this->actingAs($this->admin)->put(route('admin.holidays.update', $holiday), [
            'name' => 'Poson Special Day (Deferred)',
            'type' => 'company',
            'start_date' => '2027-06-07',
            'end_date' => '2027-06-07',
            'description' => 'Marked inactive for rescheduling',
            'status' => 'inactive',
        ]);

        $response->assertRedirect(route('admin.holidays.index', ['year' => 2027]));

        $holiday->refresh();
        $this->assertSame('inactive', $holiday->status);
        $this->assertFalse(Holiday::isHoliday('2027-06-07'));

        $afterInactive = $service->calculateWorkingDaysAndHours('2027-06-01', '2027-06-30');
        $this->assertSame(22, $afterInactive['working_days']);
        $this->assertSame(0, $afterInactive['holiday_weekdays']);

        // Calling notification broadcaster repeatedly for unchanged active holiday must not duplicate rows
        $holiday->update(['status' => 'active']);
        $service->notifyEmployeesForHoliday($holiday, 'updated');
        $service->notifyEmployeesForHoliday($holiday, 'updated');

        $notifCount = DB::table('system_notifications')
            ->where('user_id', $this->employeeUser->id)
            ->where('type', 'holiday_announcement')
            ->where('message', 'like', '%Poson Special Day (Deferred)%')
            ->count();
        $this->assertSame(1, $notifCount);
    }

    public function test_dashboard_filters_search_and_calendar_events_json_work_properly(): void
    {
        $this->travelTo(Carbon::parse('2027-03-01 09:00:00'));

        Holiday::create([
            'name' => 'Sinhala & Hindu New Year',
            'type' => 'public',
            'start_date' => '2027-04-11',
            'end_date' => '2027-04-16',
            'status' => 'active',
        ]);

        Holiday::create([
            'name' => 'Annual Company Shutdown',
            'type' => 'company',
            'start_date' => '2027-12-28',
            'end_date' => '2027-12-30',
            'status' => 'active',
        ]);

        Holiday::create([
            'name' => 'Inactive Special Observance',
            'type' => 'special',
            'start_date' => '2027-04-20',
            'end_date' => '2027-04-20',
            'status' => 'inactive',
        ]);

        $indexResp = $this->actingAs($this->admin)->get(route('admin.holidays.index', [
            'year' => 2027,
            'type' => 'public',
            'search' => 'New Year',
        ]));

        $indexResp->assertOk();
        $indexResp->assertSee('Sinhala &amp; Hindu New Year', false);
        $indexResp->assertViewHas('holidays', function ($holidays): bool {
            $names = $holidays->pluck('name');

            return $names->contains('Sinhala & Hindu New Year')
                && ! $names->contains('Annual Company Shutdown')
                && ! $names->contains('Inactive Special Observance');
        });

        $eventsResp = $this->actingAs($this->admin)->getJson(route('admin.holidays.events', [
            'year' => 2027,
            'month' => 4,
        ]));

        $eventsResp->assertOk();
        $eventsResp->assertJsonCount(1);
        $eventsResp->assertJsonFragment([
            'title' => 'Sinhala & Hindu New Year',
            'start' => '2027-04-11',
            'end' => '2027-04-17',
            'display_end' => '2027-04-16',
            'duration' => 6,
            'type' => 'public',
        ]);
    }

    public function test_attendance_service_and_ledger_recognize_holidays_and_preserve_genuine_attendance(): void
    {
        Holiday::create([
            'name' => 'September Public Break',
            'type' => 'public',
            'start_date' => '2027-09-06', // Monday
            'end_date' => '2027-09-07',   // Tuesday
            'status' => 'active',
        ]);

        $attendanceService = app(AttendanceService::class);
        $this->assertFalse($attendanceService->isWorkingDay('2027-09-06'));
        $this->assertFalse($attendanceService->isWorkingDay('2027-09-07'));
        $this->assertTrue($attendanceService->isWorkingDay('2027-09-08')); // Wednesday

        // Running absent filler on a holiday must NOT mark employees absent
        $attendanceService->ensureDailyAttendanceRecords('2027-09-06');
        $this->assertDatabaseMissing('attendance', [
            'employee_id' => $this->employee->id,
            'attendance_date' => '2027-09-06',
            'status' => 'absent',
        ]);

        // If an employee genuinely works on a holiday, preserve the attendance record
        $workedAtt = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => '2027-09-06',
            'check_in' => Carbon::parse('2027-09-06 09:00:00'),
            'check_out' => Carbon::parse('2027-09-06 17:00:00'),
            'working_hours' => 8.00,
            'regular_hours' => 8.00,
            'status' => 'present',
        ]);

        $ledgerResponse = $this->actingAs($this->admin)->get(route('admin.attendance.index', [
            'date' => '2027-09-06',
            'search' => $this->employee->full_name,
        ]));

        $ledgerResponse->assertOk();
        $ledgerResponse->assertSee('Holiday Period Active: September Public Break');
        $ledgerResponse->assertSee('September Public Break');
        $ledgerResponse->assertSee('Present');
        $ledgerResponse->assertSee('HOLIDAY WORK');

        $workedAtt->refresh();
        $this->assertSame('present', $workedAtt->status);
    }

    public function test_cross_month_holiday_splits_cleanly_in_monthly_work_summaries_and_leave_sync(): void
    {
        // Spans 30 April 2027 (Fri) through 3 May 2027 (Mon):
        // April receives 1 weekday holiday (Apr 30) -> working_days drops 22 -> 21.
        // May 2027 normally has 21 Mon-Fri weekdays (May 1 Sat & May 2 Sun are already weekend);
        // May receives 1 weekday holiday (May 3 Mon) -> working_days drops 21 -> 20 without double-counting May 1/2.
        Holiday::create([
            'name' => 'Cross Month Labor Festival',
            'type' => 'public',
            'start_date' => '2027-04-30',
            'end_date' => '2027-05-03',
            'status' => 'active',
        ]);

        $classifier = app(WorkTimeClassificationService::class);
        $aprilSummary = $classifier->getMonthlySummaryForEmployee($this->employee, '2027-04');
        $maySummary = $classifier->getMonthlySummaryForEmployee($this->employee, '2027-05');

        $this->assertSame(1, $aprilSummary['total_holidays']);
        $this->assertSame(1, $aprilSummary['holiday_weekdays']);
        $this->assertSame(21, $aprilSummary['working_days']);
        $this->assertSame(168.0, (float) $aprilSummary['expected_hours']);

        $this->assertSame(3, $maySummary['total_holidays']); // May 1, 2, 3
        $this->assertSame(1, $maySummary['holiday_weekdays']); // Only May 3 Mon
        $this->assertSame(10, $maySummary['weekend_days']);
        $this->assertSame(20, $maySummary['working_days']);
        $this->assertSame(160.0, (float) $maySummary['expected_hours']);

        // Approved leave across 29 Apr (Thu) - 4 May (Tue) should count ONLY Apr 29 & May 4 (2 days),
        // excluding Sat/Sun AND active holidays (Apr 30 & May 3).
        $leaveSync = app(LeaveAttendanceSynchronizationService::class);
        $this->assertSame(2, $leaveSync->calculateWorkingDays('2027-04-29', '2027-05-04'));

        $leave = LeaveRequest::create([
            'employee_id' => $this->employee->id,
            'leave_type_id' => $this->leaveType->id,
            'start_date' => '2027-04-29',
            'end_date' => '2027-05-04',
            'days' => 2,
            'reason' => 'Personal travel',
            'status' => 'approved',
        ]);
        $leaveSync->syncApprovedLeave($leave);

        $this->assertDatabaseHas('attendance', [
            'employee_id' => $this->employee->id,
            'attendance_date' => '2027-04-29',
            'status' => 'leave',
        ]);
        $this->assertDatabaseHas('attendance', [
            'employee_id' => $this->employee->id,
            'attendance_date' => '2027-05-04',
            'status' => 'leave',
        ]);
        $this->assertDatabaseMissing('attendance', [
            'employee_id' => $this->employee->id,
            'attendance_date' => '2027-04-30',
            'status' => 'leave',
        ]);
        $this->assertDatabaseMissing('attendance', [
            'employee_id' => $this->employee->id,
            'attendance_date' => '2027-05-03',
            'status' => 'leave',
        ]);

        // Monthly report views for Admin, Staff, and Employee render without errors and show holiday off text
        $adminReport = $this->actingAs($this->admin)->get(route('admin.reports.monthly', ['month' => '2027-05']));
        $adminReport->assertOk();
        $adminReport->assertSee('1 Holiday Off');

        $staffReport = $this->actingAs($this->staff)->get(route('staff.reports.monthly', ['month' => '2027-05']));
        $staffReport->assertOk();
        $staffReport->assertSee('1 Holiday Off');
    }

    public function test_employee_dashboard_and_monthly_summary_calendar_render_holidays_read_only(): void
    {
        $this->travelTo(Carbon::parse('2027-04-05 09:30:00'));

        Holiday::create([
            'name' => 'Sinhala & Hindu New Year',
            'type' => 'public',
            'start_date' => '2027-04-11',
            'end_date' => '2027-04-16',
            'status' => 'active',
        ]);

        $dashboard = $this->actingAs($this->employeeUser)->get(route('employee.dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Upcoming Holidays');
        $dashboard->assertSee('Sinhala &amp; Hindu New Year', false);
        $dashboard->assertSee('6 Days');
        $dashboard->assertDontSee(route('admin.holidays.create'));

        $monthlySummary = $this->actingAs($this->employeeUser)->get(route('employee.attendance.monthlySummary', [
            'month' => '2027-04',
        ]));
        $monthlySummary->assertOk();
        $monthlySummary->assertSee('17 Workdays Completed');
        $monthlySummary->assertSee('5 Holiday Off');
        $monthlySummary->assertSee('HOLIDAY');
        $monthlySummary->assertSee('Sinhala &amp; Hindu New Year', false);
    }

    public function test_holiday_deletion_protects_finalized_payroll_and_recalculates_unlocked_draft(): void
    {
        // 1. Approved payroll blocks deletion in Feb 2028
        $blockedHoliday = Holiday::create([
            'name' => 'February Independence Day',
            'type' => 'public',
            'start_date' => '2028-02-04',
            'end_date' => '2028-02-04',
            'status' => 'active',
        ]);

        Payroll::create([
            'payroll_month' => '2028-02-01',
            'title' => 'February 2028 Payroll',
            'status' => 'approved',
        ]);

        $blockedResponse = $this->actingAs($this->admin)->delete(route('admin.holidays.destroy', $blockedHoliday));
        $blockedResponse->assertSessionHasErrors('holiday');
        $this->assertModelExists($blockedHoliday);

        // 2. Locked accounting period blocks deletion in Apr 2028
        $lockedHoliday = Holiday::create([
            'name' => 'April Locked Holiday',
            'type' => 'public',
            'start_date' => '2028-04-14',
            'end_date' => '2028-04-14',
            'status' => 'active',
        ]);

        AccountingPeriod::create([
            'year' => 2028,
            'month' => 4,
            'period_key' => '2028-04',
            'is_locked' => true,
            'locked_at' => now(),
            'locked_by' => $this->admin->id,
        ]);

        $lockedResponse = $this->actingAs($this->admin)->delete(route('admin.holidays.destroy', $lockedHoliday));
        $lockedResponse->assertSessionHasErrors('holiday');
        $this->assertModelExists($lockedHoliday);

        // 3. Draft unlocked payroll in Mar 2028 recalculates safely while preserving basic_salary and attendance
        EmployeeSalary::create([
            'employee_id' => $this->employee->id,
            'basic_salary' => 120000.00,
            'ot_hourly_rate' => 750.00,
            'weekend_daily_rate' => 5000.00,
            'wfh_daily_allowance' => 2000.00,
            'overnight_hourly_rate' => 900.00,
            'payment_method' => 'bank_transfer',
            'is_active' => true,
        ]);

        $draftHoliday = Holiday::create([
            'name' => 'March Test Holiday',
            'type' => 'company',
            'start_date' => '2028-03-15', // Wednesday
            'end_date' => '2028-03-15',
            'status' => 'active',
        ]);

        $existingAttendance = Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->shift->id,
            'attendance_date' => '2028-03-15',
            'check_in' => Carbon::parse('2028-03-15 09:05:00'),
            'check_out' => Carbon::parse('2028-03-15 17:05:00'),
            'working_hours' => 8.00,
            'regular_hours' => 8.00,
            'status' => 'present',
        ]);

        $payrollService = app(PayrollCalculationService::class);
        $draftPayroll = $payrollService->calculateForMonth('2028-03');
        $itemBefore = PayrollItem::where('payroll_id', $draftPayroll->id)
            ->where('employee_id', $this->employee->id)
            ->first();

        $this->assertNotNull($itemBefore);
        $requiredHoursBefore = (float) $itemBefore->required_office_hours;

        $deleteResponse = $this->actingAs($this->admin)->delete(route('admin.holidays.destroy', $draftHoliday));
        $deleteResponse->assertRedirect(route('admin.holidays.index'));
        $this->assertModelMissing($draftHoliday);

        // Genuine attendance record and employee protected basic salary remain untouched
        $this->assertModelExists($existingAttendance);
        $itemAfter = PayrollItem::where('payroll_id', $draftPayroll->id)
            ->where('employee_id', $this->employee->id)
            ->first();

        $this->assertNotNull($itemAfter);
        $this->assertSame('120000.00', (string) $itemAfter->basic_salary);
        // Deleting a weekday holiday restores 1 weekday (+8 required office hours in Mar 2028)
        $this->assertGreaterThan($requiredHoursBefore, (float) $itemAfter->required_office_hours);
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function nonAdminRolesProvider(): array
    {
        return [
            'employee' => ['employee'],
            'staff' => ['staff'],
            'super_admin' => ['super_admin'],
        ];
    }

    #[DataProvider('nonAdminRolesProvider')]
    public function test_non_admin_roles_cannot_create_edit_or_delete_holidays(string $role): void
    {
        $holiday = Holiday::create([
            'name' => 'Permission Guard Holiday',
            'type' => 'public',
            'start_date' => '2027-10-12',
            'end_date' => '2027-10-12',
            'status' => 'active',
        ]);

        $user = match ($role) {
            'super_admin' => $this->superAdmin,
            'staff' => $this->staff,
            default => $this->employeeUser,
        };

        $this->assertFalse(Gate::forUser($user)->allows('create', Holiday::class));
        $this->assertFalse(Gate::forUser($user)->allows('update', $holiday));
        $this->assertFalse(Gate::forUser($user)->allows('delete', $holiday));
        $this->assertTrue(Gate::forUser($user)->allows('viewAny', Holiday::class));

        if ($role === 'super_admin') {
            $adminView = $this->actingAs($user)->get(route('admin.holidays.index', ['year' => 2027]));
            $adminView->assertOk();
            $adminView->assertSee('Permission Guard Holiday');
            $adminView->assertDontSee('Add Holiday');
            $adminView->assertDontSee('Delete Holiday');
        } else {
            $this->actingAs($user)->get(route('admin.holidays.index'))->assertForbidden();
        }
        $this->actingAs($user)->get(route('admin.holidays.create'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.holidays.store'), [
            'name' => 'Unauthorized Holiday',
            'type' => 'public',
            'start_date' => '2027-10-20',
            'end_date' => '2027-10-20',
            'status' => 'active',
        ])->assertForbidden();
        $this->actingAs($user)->get(route('admin.holidays.edit', $holiday))->assertForbidden();
        $this->actingAs($user)->put(route('admin.holidays.update', $holiday), [
            'name' => 'Unauthorized Update',
            'type' => 'public',
            'start_date' => '2027-10-12',
            'end_date' => '2027-10-12',
            'status' => 'active',
        ])->assertForbidden();
        $this->actingAs($user)->delete(route('admin.holidays.destroy', $holiday))->assertForbidden();

        // Own read-only routes succeed with no management controls rendered
        $readRoute = match ($role) {
            'super_admin' => 'super_admin.holidays.index',
            'staff' => 'staff.holidays.index',
            default => 'employee.holidays.index',
        };
        $readEventsRoute = match ($role) {
            'super_admin' => 'super_admin.holidays.events',
            'staff' => 'staff.holidays.events',
            default => 'employee.holidays.events',
        };
        $readShowRoute = match ($role) {
            'super_admin' => 'super_admin.holidays.show',
            'staff' => 'staff.holidays.show',
            default => 'employee.holidays.show',
        };

        $readView = $this->actingAs($user)->get(route($readRoute, ['year' => 2027]));
        $readView->assertOk();
        $readView->assertSee('Permission Guard Holiday');
        $readView->assertDontSee('Add Holiday');
        $readView->assertDontSee('Delete Holiday');

        $this->actingAs($user)->getJson(route($readEventsRoute, ['year' => 2027, 'month' => 10]))->assertOk();
        $this->actingAs($user)->get(route($readShowRoute, $holiday))->assertOk();
    }

    public function test_unauthenticated_user_is_redirected_from_holiday_routes(): void
    {
        $this->get(route('admin.holidays.index'))->assertRedirect(route('login'));
        $this->post(route('admin.holidays.store'), [])->assertRedirect(route('login'));
        $this->get(route('employee.holidays.index'))->assertRedirect(route('login'));
    }
}
