<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Database\Seeders\RolesAndUsersSeeder;
use Tests\TestCase;

class AttendanceSystemTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (Employee::whereIn('full_name', ['Ravindu', 'Tharun', 'Jerry', 'Saduka', 'Sadeepa'])->count() < 5) {
            $this->seed(RolesAndUsersSeeder::class);
        }
    }

    /**
     * Test Admin can view admin dashboard.
     */
    public function test_admin_can_access_admin_dashboard(): void
    {
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Admin Analytics');
    }

    /**
     * Test exact spreadsheet data is loaded and displayed.
     */
    public function test_seeded_spreadsheet_attendance_data(): void
    {
        $this->assertGreaterThanOrEqual(5, Employee::count());

        $names = ['Ravindu', 'Tharun', 'Jerry', 'Saduka', 'Sadeepa'];
        foreach ($names as $name) {
            $this->assertTrue(Employee::where('full_name', $name)->exists(), "Employee $name does not exist");
        }

        // Check 28/09/2026 records
        $sep28 = Attendance::where('attendance_date', '2026-09-28')->get();
        $this->assertGreaterThanOrEqual(5, $sep28->count());

        $tharun28 = Attendance::where('attendance_date', '2026-09-28')
            ->whereHas('employee', fn ($q) => $q->where('full_name', 'Tharun'))
            ->first();
        $this->assertEquals('late', $tharun28->status);
        $this->assertEquals('12:30 PM', $tharun28->formatted_check_in);
        $this->assertEquals('05:00 PM', $tharun28->formatted_check_out);

        // Check 29/09/2026 records
        $sep29 = Attendance::where('attendance_date', '2026-09-29')->get();
        $this->assertGreaterThanOrEqual(5, $sep29->count());

        $jerry29 = Attendance::where('attendance_date', '2026-09-29')
            ->whereHas('employee', fn ($q) => $q->where('full_name', 'Jerry'))
            ->first();
        $this->assertEquals('late', $jerry29->status);
        $this->assertEquals('10:50 AM', $jerry29->formatted_check_in);
        $this->assertEquals('05:00 PM', $jerry29->formatted_check_out);

        $tharun29 = Attendance::where('attendance_date', '2026-09-29')
            ->whereHas('employee', fn ($q) => $q->where('full_name', 'Tharun'))
            ->first();
        $this->assertEquals('late', $tharun29->status);
        $this->assertEquals('11:58 AM', $tharun29->formatted_check_in);
        $this->assertEquals('05:00 PM', $tharun29->formatted_check_out);

        // Check Job Positions
        $this->assertEquals('Fullstack Dev', Employee::where('full_name', 'Jerry')->value('job_position'));
        $this->assertEquals('Fullstack Dev', Employee::where('full_name', 'Ravindu')->value('job_position'));
        $this->assertEquals('Fullstack Dev', Employee::where('full_name', 'Saduka')->value('job_position'));
        $this->assertEquals('Web Dev', Employee::where('full_name', 'Sadeepa')->value('job_position'));
        $this->assertEquals('Web Dev', Employee::where('full_name', 'Tharun')->value('job_position'));

        // Verify Admin Dashboard renders employee names
        $admin = User::where('role', 'admin')->first();
        $res = $this->actingAs($admin)->get('/admin/dashboard?date=2026-09-29');
        $res->assertStatus(200);
        $res->assertSee('Ravindu');
        $res->assertSee('Tharun');
        $res->assertSee('Jerry');
        $res->assertSee('Saduka');
        $res->assertSee('Sadeepa');
    }

    /**
     * Test Staff can view staff dashboard.
     */
    public function test_staff_can_access_staff_dashboard(): void
    {
        $staff = User::where('role', 'staff')->first();
        $response = $this->actingAs($staff)->get('/staff/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Staff Monitoring Dashboard');
    }

    /**
     * Test Staff CANNOT access admin dashboard (403 Forbidden).
     */
    public function test_staff_cannot_access_admin_dashboard(): void
    {
        $staff = User::where('role', 'staff')->first();
        $response = $this->actingAs($staff)->get('/admin/dashboard');
        $response->assertStatus(403);
    }

    /**
     * Test Employee can access employee dashboard.
     */
    public function test_employee_can_access_employee_dashboard(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();
        $response = $this->actingAs($employeeUser)->get('/employee/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Employee Portal');
    }

    /**
     * Test Employee CANNOT access admin or staff dashboards (403 Forbidden).
     */
    public function test_employee_cannot_access_admin_or_staff_dashboards(): void
    {
        $employeeUser = User::where('role', 'employee')->whereHas('employee')->first();

        $adminRes = $this->actingAs($employeeUser)->get('/admin/dashboard');
        $adminRes->assertStatus(403);

        $staffRes = $this->actingAs($employeeUser)->get('/staff/dashboard');
        $staffRes->assertStatus(403);
    }

    /**
     * Test ReadOnlyStaffMiddleware rejects mutating requests from Staff (403 Forbidden).
     */
    public function test_staff_cannot_create_or_mutate_data(): void
    {
        $staff = User::where('role', 'staff')->first();

        // Attempting to post to an admin endpoint
        $response = $this->actingAs($staff)->post('/admin/attendance', [
            'shift_id' => 1,
            'attendance_date' => '2026-09-29',
        ]);
        $response->assertStatus(403);
    }

    /**
     * Test Night Shift cross-midnight date resolution and calculations.
     */
    public function test_night_shift_cross_midnight_calculation(): void
    {
        $service = app(AttendanceService::class);

        $nightShift = Shift::where('type', 'night')->first();
        $this->assertNotNull($nightShift);
        $this->assertTrue($nightShift->crossesMidnight());

        // Shift starts on shiftDate at nightShift start_time, check-out next morning at end_time
        $shiftDate = Carbon::parse('2026-09-29');
        $checkIn = $shiftDate->copy()->setTimeFromTimeString($nightShift->start_time); // On-time check-in
        $checkOut = $shiftDate->copy()->addDay()->setTimeFromTimeString($nightShift->end_time); // Next morning at end_time

        $metrics = $service->calculateMetrics($nightShift, $shiftDate, $checkIn, $checkOut, $nightShift->break_duration ?? 60);

        $this->assertEquals('present', $metrics['status']);
        $this->assertEquals(0, $metrics['late_minutes']);
        $this->assertGreaterThan(0, $metrics['working_hours']);
    }

    /**
     * Test Late calculation when arrival exceeds grace period.
     */
    public function test_late_arrival_calculation(): void
    {
        $service = app(AttendanceService::class);
        $dayShift = Shift::where('type', 'day')->first();

        // Shift start time + 35 mins (grace period is 15 mins) -> late by 35 mins
        $date = Carbon::parse('2026-09-29');
        $checkIn = Carbon::parse('2026-09-29 '.$dayShift->start_time)->addMinutes(35);
        $checkOut = Carbon::parse('2026-09-29 '.$dayShift->end_time);

        $metrics = $service->calculateMetrics($dayShift, $date, $checkIn, $checkOut, 0);

        $this->assertEquals('late', $metrics['status']);
        $this->assertEquals(35, $metrics['late_minutes']);
    }

    /**
     * Test Admin can export reports as CSV.
     */
    public function test_admin_can_export_csv_report(): void
    {
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get('/admin/reports/export?type=attendance');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    /**
     * Test Admin can approve a leave request.
     */
    public function test_admin_can_approve_leave_request(): void
    {
        $admin = User::where('role', 'admin')->first();
        $leave = LeaveRequest::where('status', 'pending')->first();

        if ($leave) {
            $response = $this->actingAs($admin)->patch('/admin/leave/'.$leave->id.'/status', [
                'status' => 'approved',
                'admin_notes' => 'Approved in automated feature test',
            ]);
            $response->assertSessionHas('success');
            $this->assertEquals('approved', $leave->fresh()->status);
        }
    }

    /**
     * Test Admin can view all employees in Monthly Work Summary.
     */
    public function test_admin_can_view_all_employees_in_monthly_summary(): void
    {
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get('/admin/reports/monthly?month=2026-09');
        $response->assertStatus(200);
        $response->assertSee('End of Month Work Summary');
        $response->assertSee('Ravindu');
        $response->assertSee('Tharun');
        $response->assertSee('Jerry');
        $response->assertSee('Saduka');
        $response->assertSee('Sadeepa');
        $response->assertSee('Days Worked');
        $response->assertSee('Total Hours Worked');
    }

    /**
     * Test Admin can export Monthly Work Summary as CSV.
     */
    public function test_admin_can_export_monthly_summary_csv(): void
    {
        $admin = User::where('role', 'admin')->first();
        $response = $this->actingAs($admin)->get('/admin/reports/monthly/export?month=2026-09');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    /**
     * Test Staff can view all employees in Monthly Work Summary.
     */
    public function test_staff_can_view_all_employees_in_monthly_summary(): void
    {
        $staff = User::where('role', 'staff')->first();
        $response = $this->actingAs($staff)->get('/staff/reports/monthly?month=2026-09');
        $response->assertStatus(200);
        $response->assertSee('READ-ONLY');
        $response->assertSee('Ravindu');
        $response->assertSee('Tharun');
        $response->assertSee('Jerry');
        $response->assertSee('Saduka');
        $response->assertSee('Sadeepa');
    }

    /**
     * Test Employee can view their own monthly summary.
     */
    public function test_employee_can_view_own_monthly_summary(): void
    {
        $ravinduUser = User::where('email', 'ravindu@attendance.com')->first();
        $response = $this->actingAs($ravinduUser)->get('/employee/monthly-summary?month=2026-09');
        $response->assertStatus(200);
        $response->assertSee('Personal Work Summary');
        $response->assertSee('Ravindu');
        $response->assertSee('Days Worked');
        $response->assertSee('Total Hours');
        // Employee should NOT see other employees' records
        $response->assertDontSee('Tharun');
    }

    /**
     * Test Employee CANNOT access Admin or Staff monthly summary (403 Forbidden).
     */
    public function test_employee_cannot_access_admin_or_staff_monthly_summary(): void
    {
        $ravinduUser = User::where('email', 'ravindu@attendance.com')->first();

        $adminRes = $this->actingAs($ravinduUser)->get('/admin/reports/monthly');
        $adminRes->assertStatus(403);

        $staffRes = $this->actingAs($ravinduUser)->get('/staff/reports/monthly');
        $staffRes->assertStatus(403);
    }

    /**
     * Test Admin CAN mark attendance for employees.
     */
    public function test_only_admin_can_mark_attendance(): void
    {
        $admin = User::where('role', 'admin')->first();

        // Clean up any stale test user
        User::where('email', 'tempworker@attendance.com')->delete();

        // Create temporary test user & employee to avoid mutating seeded spreadsheet data
        $testUser = User::create([
            'name' => 'Temp Attendance Worker',
            'email' => 'tempworker@attendance.com',
            'password' => bcrypt('password'),
            'role' => 'employee',
        ]);
        $defaultShift = Shift::first();
        $testEmp = Employee::create([
            'user_id' => $testUser->id,
            'employee_id' => 'EMP-TEST-CLOCK',
            'full_name' => 'Temp Attendance Worker',
            'email' => 'tempworker@attendance.com',
            'job_position' => 'Test Specialist',
            'joining_date' => '2026-01-01',
            'assigned_shift_id' => $defaultShift->id,
            'status' => 'active',
        ]);

        // Admin marks clock-in for test employee
        $response = $this->actingAs($admin)->post('/admin/attendance/quick-clock', [
            'employee_id' => $testEmp->id,
            'action' => 'clock_in',
        ]);
        $response->assertSessionHas('success');

        // Admin marks clock-out for test employee
        $outResponse = $this->actingAs($admin)->post('/admin/attendance/quick-clock', [
            'employee_id' => $testEmp->id,
            'action' => 'clock_out',
        ]);
        $outResponse->assertSessionHas('success');

        // Clean up test employee
        Attendance::where('employee_id', $testEmp->id)->delete();
        $testEmp->delete();
        $testUser->delete();
    }

    /**
     * Test Employee CANNOT mark attendance (403 Forbidden).
     */
    public function test_employee_cannot_mark_attendance(): void
    {
        $ravinduUser = User::where('email', 'ravindu@attendance.com')->first() ?? User::where('role', 'employee')->first();
        $tharun = Employee::where('full_name', 'Tharun')->first() ?? Employee::first();

        // Employee attempting self clock-in
        $resSelf = $this->actingAs($ravinduUser)->post('/employee/clock-in');
        $resSelf->assertStatus(403);

        // Employee attempting admin clock endpoint
        $resAdminEndpoint = $this->actingAs($ravinduUser)->post('/admin/attendance/quick-clock', [
            'employee_id' => $tharun->id,
            'action' => 'clock_in',
        ]);
        $resAdminEndpoint->assertStatus(403);
    }

    /**
     * Test Staff CANNOT mark attendance (403 Forbidden).
     */
    public function test_staff_cannot_mark_attendance(): void
    {
        $staff = User::where('role', 'staff')->first() ?? User::where('email', 'staff@attendance.com')->first();
        $tharun = Employee::where('full_name', 'Tharun')->first() ?? Employee::first();

        $response = $this->actingAs($staff)->post('/admin/attendance/quick-clock', [
            'employee_id' => $tharun->id,
            'action' => 'clock_in',
        ]);
        $response->assertStatus(403);
    }

    /**
     * Test Admin CAN undo an accidental punch out and resume active shift.
     */
    public function test_admin_can_undo_accidental_punch_out(): void
    {
        $admin = User::where('role', 'admin')->first();

        // Create temporary test employee
        User::where('email', 'accidental_undo@attendance.com')->delete();
        $testUser = User::create([
            'name' => 'Mistake Punch Test',
            'email' => 'accidental_undo@attendance.com',
            'password' => bcrypt('password'),
            'role' => 'employee',
        ]);
        $defaultShift = Shift::first();
        $testEmp = Employee::create([
            'user_id' => $testUser->id,
            'employee_id' => 'EMP-TEST-UNDO',
            'full_name' => 'Mistake Punch Test',
            'email' => 'accidental_undo@attendance.com',
            'job_position' => 'Tester',
            'joining_date' => '2026-01-01',
            'assigned_shift_id' => $defaultShift->id,
            'status' => 'active',
        ]);

        // 1. Clock in
        $this->actingAs($admin)->post('/admin/attendance/quick-clock', [
            'employee_id' => $testEmp->id,
            'action' => 'clock_in',
        ]);

        // 2. Accidentally clock out
        $outResponse = $this->actingAs($admin)->post('/admin/attendance/quick-clock', [
            'employee_id' => $testEmp->id,
            'action' => 'clock_out',
        ]);
        $outResponse->assertSessionHas('success');

        $att = Attendance::where('employee_id', $testEmp->id)->latest()->first();
        $this->assertNotNull($att->check_out, 'Check out should be recorded');

        // 3. Admin clicks Undo Punch Out
        $undoResponse = $this->actingAs($admin)->post('/admin/attendance/quick-clock', [
            'employee_id' => $testEmp->id,
            'attendance_id' => $att->id,
            'action' => 'undo_clock_out',
        ]);
        $undoResponse->assertSessionHas('success');

        // 4. Verify check_out is reverted to null and shift is active
        $freshAtt = $att->fresh();
        $this->assertNull($freshAtt->check_out, 'Check out should be cleared back to null');
        $this->assertEquals(0, $freshAtt->working_hours, 'Working hours should be reset to 0 in progress');
        $this->assertStringContainsString('undone by admin', $freshAtt->notes);

        // Clean up test data
        Attendance::where('employee_id', $testEmp->id)->delete();
        $testEmp->delete();
        $testUser->delete();
    }

    /**
     * Test Admin Dashboard always defaults to today's date and shows all active employees.
     */
    public function test_admin_dashboard_always_displays_today_and_shows_all_employees(): void
    {
        $admin = User::where('role', 'admin')->first();
        $todayStr = Carbon::today()->toDateString();

        // 1. Visiting dashboard without date parameter must display today's attendance
        $response = $this->actingAs($admin)->get('/admin/dashboard');
        $response->assertStatus(200);

        // Header and date picker must show today's date
        $response->assertSee(Carbon::now()->format('l, M d, Y'));
        $response->assertSee('value="'.$todayStr.'"', false);

        // 2. All 5 active employees must be displayed in the live attendance table
        $response->assertSee('Ravindu');
        $response->assertSee('Tharun');
        $response->assertSee('Jerry');
        $response->assertSee('Saduka');
        $response->assertSee('Sadeepa');

        // 3. Verify attendance records exist in the database for active employees for today
        $todayAttendances = Attendance::where('attendance_date', $todayStr)->get();
        $this->assertGreaterThanOrEqual(5, $todayAttendances->count());

        // 4. Live attendance entries are present for clocked-in active employees
        $response->assertSee('Quick Clock');
    }

    /**
     * Test Saturday and Sunday in all months are recognized as non-working off_days.
     */
    public function test_saturday_and_sunday_are_marked_as_weekend_off(): void
    {
        $admin = User::where('role', 'admin')->first();
        $service = app(AttendanceService::class);

        // 1. Verify helper methods
        $this->assertTrue($service->isWeekend('2026-09-26')); // Saturday
        $this->assertTrue($service->isWeekend('2026-09-27')); // Sunday
        $this->assertFalse($service->isWeekend('2026-09-28')); // Monday
        $this->assertTrue($service->isWorkingDay('2026-09-28')); // Monday
        $this->assertFalse($service->isWorkingDay('2026-09-26')); // Saturday

        // 2. Check seeded weekend records for Sep 26 (Saturday) and Sep 27 (Sunday)
        $satRecords = Attendance::where('attendance_date', '2026-09-26')->get();
        $this->assertGreaterThanOrEqual(5, $satRecords->count());
        foreach ($satRecords as $att) {
            $this->assertEquals('off_day', $att->status);
            $this->assertEquals('Weekend Off', $att->status_badge['label']);
            $this->assertStringContainsString('Weekend', $att->notes);
        }

        // 3. Test ensureDailyAttendanceRecords for future Saturday in October (2026-10-03)
        $octSat = '2026-10-03';
        Attendance::where('attendance_date', $octSat)->delete();
        $service->ensureDailyAttendanceRecords($octSat);

        $octSatRecords = Attendance::where('attendance_date', $octSat)->get();
        $this->assertGreaterThanOrEqual(5, $octSatRecords->count());
        foreach ($octSatRecords as $att) {
            $this->assertEquals('off_day', $att->status);
            $this->assertNull($att->check_in);
            $this->assertEquals('Weekend Off', $att->status_badge['label']);
        }

        // 4. Admin Dashboard on a weekend displays Weekend Off and 0 expected workforce
        $res = $this->actingAs($admin)->get('/admin/dashboard?date=2026-10-03');
        $res->assertStatus(200);
        $res->assertSee('Weekend Off');
        $res->assertSee('Non-Working Weekend');
    }

    /**
     * Test Leave Requests exclude weekend days (Saturday & Sunday) from deducted quota.
     */
    public function test_leave_request_excludes_weekends_from_days_calculation(): void
    {
        $admin = User::where('role', 'admin')->first();
        $employee = Employee::first();
        $leaveType = LeaveType::first();

        // Friday 2026-10-02 to Monday 2026-10-05: 4 calendar days, but only 2 working days (Friday & Monday)
        $response = $this->actingAs($admin)->post('/admin/leave', [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => '2026-10-02',
            'end_date' => '2026-10-05',
            'reason' => 'Weekend spanning leave test',
            'status' => 'approved',
        ]);
        $response->assertSessionHas('success');

        $leave = LeaveRequest::where('employee_id', $employee->id)
            ->where('reason', 'Weekend spanning leave test')
            ->first();

        $this->assertNotNull($leave);
        $this->assertEquals(2, $leave->days, 'Leave duration spanning Friday to Monday should count only 2 working days');

        // Clean up
        $leave->delete();
    }

    /**
     * Test Monthly Report calculates working days excluding Saturdays and Sundays.
     */
    public function test_monthly_report_calculates_working_days_excluding_weekends(): void
    {
        $admin = User::where('role', 'admin')->first();

        // September 2026 has 30 days: exactly 22 weekdays (Monday - Friday) and 8 weekend days (4 Saturdays, 4 Sundays)
        $response = $this->actingAs($admin)->get('/admin/reports/monthly?month=2026-09');
        $response->assertStatus(200);
        $response->assertSee('22 Working Days');
        $response->assertSee('8 Weekend Off');
        $response->assertSee('Weekend Off');
    }

    /**
     * Test Admin and Staff can access attendance index pages without errors.
     */
    public function test_admin_and_staff_can_view_attendance_index_pages(): void
    {
        $admin = User::where('role', 'admin')->first();
        $staff = User::where('role', 'staff')->first();

        $adminRes = $this->actingAs($admin)->get('/admin/attendance');
        $adminRes->assertStatus(200);
        $adminRes->assertSee('Attendance Records');

        $staffRes = $this->actingAs($staff)->get('/staff/attendance');
        $staffRes->assertStatus(200);
        $staffRes->assertSee('All Attendance Monitoring');
    }
}
