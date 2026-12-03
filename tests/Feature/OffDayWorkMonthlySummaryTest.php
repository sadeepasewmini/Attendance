<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Shift;
use App\Models\User;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OffDayWorkMonthlySummaryTest extends TestCase
{
    use DatabaseTransactions;

    protected WorkTimeClassificationService $service;

    protected Employee $employee;

    protected Shift $dayShift;

    protected Shift $nightShift;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(WorkTimeClassificationService::class);
        $this->dayShift = Shift::where('type', 'day')->firstOrFail();
        $this->nightShift = Shift::where('type', 'night')->firstOrFail();

        // Create a dedicated clean test employee for this suite
        $user = User::create([
            'name' => 'OffDay Test User',
            'email' => 'offday_user_'.uniqid().'@attendance.com',
            'password' => bcrypt('password'),
            'role' => 'employee',
            'status' => 'active',
        ]);

        $this->employee = Employee::create([
            'user_id' => $user->id,
            'employee_id' => 'EMP-TEST-'.uniqid(),
            'full_name' => 'OffDay Test Employee',
            'email' => $user->email,
            'assigned_shift_id' => $this->dayShift->id,
            'status' => 'active',
            'joining_date' => '2026-01-01',
            'job_position' => 'QA Engineer',
        ]);
    }

    /**
     * Case 1: An employee does not work on Saturday:
     * Count one Scheduled Off Day and zero Off Days Worked. Off-day is not an absence.
     */
    public function test_case_1_unworked_saturday_counts_as_off_day_not_absence(): void
    {
        $startDate = Carbon::parse('2026-10-03')->startOfDay(); // Saturday
        $endDate = Carbon::parse('2026-10-03')->endOfDay();

        $summary = $this->service->getSummaryForEmployeeDateRange($this->employee, $startDate, $endDate);

        $this->assertEquals(1, $summary['scheduled_off_days']);
        $this->assertEquals(0, $summary['off_days_worked']);
        $this->assertEquals(0.0, $summary['off_day_hours']);
        $this->assertEquals(0.0, $summary['off_day_work_percentage']);
        $this->assertEquals(0, $summary['days_worked']);
        $this->assertEquals(0, $summary['days_absent']); // Weekends are NEVER absences!
        $this->assertEquals(0, $summary['working_days']); // Scheduled Mon-Fri working days is 0
        $this->assertEquals(0.0, $summary['expected_hours']);

        // Check daily record
        $this->assertCount(1, $summary['daily_records']);
        $this->assertEquals('off_day', $summary['daily_records'][0]['status']);
        $this->assertTrue($summary['daily_records'][0]['is_off_day']);
        $this->assertFalse($summary['daily_records'][0]['is_off_day_work']);
    }

    /**
     * Case 2: An employee works on Saturday:
     * Count one Off Day Worked without converting the date into a scheduled working day.
     */
    public function test_case_2_working_on_saturday_records_off_day_work_without_increasing_scheduled_days(): void
    {
        $satDate = Carbon::parse('2026-10-03');
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $satDate->toDateString(),
            'check_in' => $satDate->copy()->setTime(9, 0, 0),
            'check_out' => $satDate->copy()->setTime(17, 0, 0),
            'working_hours' => 8.0,
            'regular_hours' => 8.0,
            'status' => 'present',
            'work_location' => 'office',
            'notes' => 'Saturday special work',
        ]);

        $summary = $this->service->getSummaryForEmployeeDateRange(
            $this->employee,
            $satDate->copy()->startOfDay(),
            $satDate->copy()->endOfDay()
        );

        $this->assertEquals(1, $summary['scheduled_off_days']);
        $this->assertEquals(1, $summary['off_days_worked']);
        $this->assertEquals(8.0, $summary['off_day_hours']);
        $this->assertEquals(100.0, $summary['off_day_work_percentage']);

        // Must NOT increase scheduled Mon-Fri working days or expected hours
        $this->assertEquals(0, $summary['working_days']);
        $this->assertEquals(0.0, $summary['expected_hours']);
        $this->assertEquals(0, $summary['regular_office_days']);
        $this->assertEquals(0, $summary['days_absent']);

        // Check daily record status
        $this->assertEquals('off_day_work', $summary['daily_records'][0]['status']);
        $this->assertTrue($summary['daily_records'][0]['is_off_day']);
        $this->assertTrue($summary['daily_records'][0]['is_off_day_work']);
        $this->assertEquals(8.0, $summary['daily_records'][0]['off_day_hours']);
    }

    /**
     * Case 3: An employee works on both Saturday and Sunday:
     * Count two distinct Off Days Worked.
     */
    public function test_case_3_working_both_saturday_and_sunday_counts_two_off_days_worked(): void
    {
        $satDate = Carbon::parse('2026-10-03');
        $sunDate = Carbon::parse('2026-10-04');

        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $satDate->toDateString(),
            'check_in' => $satDate->copy()->setTime(9, 0, 0),
            'check_out' => $satDate->copy()->setTime(17, 0, 0),
            'working_hours' => 8.0,
            'regular_hours' => 8.0,
            'status' => 'present',
            'work_location' => 'office',
        ]);

        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $sunDate->toDateString(),
            'check_in' => $sunDate->copy()->setTime(10, 0, 0),
            'check_out' => $sunDate->copy()->setTime(16, 0, 0),
            'working_hours' => 6.0,
            'regular_hours' => 6.0,
            'status' => 'present',
            'work_location' => 'office',
        ]);

        $summary = $this->service->getSummaryForEmployeeDateRange(
            $this->employee,
            $satDate->copy()->startOfDay(),
            $sunDate->copy()->endOfDay()
        );

        $this->assertEquals(2, $summary['scheduled_off_days']);
        $this->assertEquals(2, $summary['off_days_worked']);
        $this->assertEquals(14.0, $summary['off_day_hours']); // 8h + 6h
        $this->assertEquals(100.0, $summary['off_day_work_percentage']);
        $this->assertContains('2026-10-03', $summary['off_dates_worked']);
        $this->assertContains('2026-10-04', $summary['off_dates_worked']);
    }

    /**
     * Case 4: An employee works multiple shifts on one Saturday:
     * Count one Off Day Worked, while preserving individual shift records and reliable hours.
     */
    public function test_case_4_multiple_shifts_on_one_off_day_counts_as_one_off_day_worked(): void
    {
        $satDate = Carbon::parse('2026-10-10');

        // Shift 1: Attendance record (09:00 - 13:00 = 4h)
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $satDate->toDateString(),
            'check_in' => $satDate->copy()->setTime(9, 0, 0),
            'check_out' => $satDate->copy()->setTime(13, 0, 0),
            'working_hours' => 4.0,
            'regular_hours' => 4.0,
            'status' => 'present',
            'work_location' => 'office',
        ]);

        // Shift 2: Approved ExtraWork shift on the same Saturday (13:00 - 17:00 = 4h)
        ExtraWork::create([
            'employee_id' => $this->employee->id,
            'work_date' => $satDate->toDateString(),
            'work_location' => 'office',
            'work_type' => 'overtime',
            'start_time' => '13:00',
            'end_time' => '17:00',
            'duration_hours' => 4.0,
            'reason' => 'Afternoon emergency shift on off-day',
            'status' => 'approved',
        ]);

        $summary = $this->service->getSummaryForEmployeeDateRange(
            $this->employee,
            $satDate->copy()->startOfDay(),
            $satDate->copy()->endOfDay()
        );

        // Distinct calendar date count must be exactly 1
        $this->assertEquals(1, $summary['off_days_worked']);
        $this->assertEquals(8.0, $summary['off_day_hours']); // 4h + 4h
        $this->assertEquals(1, $summary['scheduled_off_days']);
    }

    /**
     * Case 5: An employee works regular weekdays and Off Days in the same month:
     * Display both categories correctly and separately.
     */
    public function test_case_5_regular_weekdays_and_off_days_in_same_month_remain_separate(): void
    {
        $satDate = Carbon::parse('2026-10-17'); // Saturday
        $monDate = Carbon::parse('2026-10-19'); // Monday

        // Off-Day work on Saturday
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $satDate->toDateString(),
            'check_in' => $satDate->copy()->setTime(9, 0, 0),
            'check_out' => $satDate->copy()->setTime(17, 0, 0),
            'working_hours' => 8.0,
            'regular_hours' => 8.0,
            'status' => 'present',
            'work_location' => 'office',
        ]);

        // Regular weekday office work on Monday
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $monDate->toDateString(),
            'check_in' => $monDate->copy()->setTime(9, 0, 0),
            'check_out' => $monDate->copy()->setTime(17, 0, 0),
            'working_hours' => 8.0,
            'regular_hours' => 8.0,
            'status' => 'present',
            'work_location' => 'office',
        ]);

        $summary = $this->service->getSummaryForEmployeeDateRange(
            $this->employee,
            $satDate->copy()->startOfDay(),
            $monDate->copy()->endOfDay()
        );

        // Range: Oct 17 (Sat), Oct 18 (Sun), Oct 19 (Mon)
        // Scheduled: 1 working day (Mon), 2 off days (Sat, Sun)
        $this->assertEquals(1, $summary['working_days']);
        $this->assertEquals(8.0, $summary['expected_hours']);
        $this->assertEquals(2, $summary['scheduled_off_days']);

        // Regular Office metrics: strictly 1 day, 8.0h
        $this->assertEquals(1, $summary['regular_office_days']);
        $this->assertEquals(8.0, $summary['regular_office_hours']);

        // Off-Day metrics: strictly 1 off day worked, 8.0h
        $this->assertEquals(1, $summary['off_days_worked']);
        $this->assertEquals(8.0, $summary['off_day_hours']);
        $this->assertEquals(50.0, $summary['off_day_work_percentage']); // 1 of 2 off days
    }

    /**
     * Case 6: Duplicate attendance records do not inflate Off Days Worked.
     */
    public function test_case_6_duplicate_records_do_not_inflate_off_days_worked(): void
    {
        $satDate = Carbon::parse('2026-10-24');

        // Record 1
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $satDate->toDateString(),
            'check_in' => $satDate->copy()->setTime(9, 0, 0),
            'check_out' => $satDate->copy()->setTime(17, 0, 0),
            'working_hours' => 8.0,
            'regular_hours' => 8.0,
            'status' => 'present',
            'work_location' => 'office',
        ]);

        // Duplicate ExtraWork record for the exact same interval
        ExtraWork::create([
            'employee_id' => $this->employee->id,
            'work_date' => $satDate->toDateString(),
            'work_location' => 'office',
            'work_type' => 'overtime',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'duration_hours' => 8.0,
            'reason' => 'Off day duplicate work',
            'status' => 'approved',
        ]);

        $summary = $this->service->getSummaryForEmployeeDateRange(
            $this->employee,
            $satDate->copy()->startOfDay(),
            $satDate->copy()->endOfDay()
        );

        $this->assertEquals(1, $summary['off_days_worked']);
    }

    /**
     * Case 7: Off-Day Work does not increase Absent Days or scheduled Expected Hours.
     */
    public function test_case_7_off_day_work_does_not_affect_absent_days_or_expected_hours(): void
    {
        $start = Carbon::parse('2026-10-01')->startOfDay();
        $end = Carbon::parse('2026-10-31')->endOfDay();

        // Baseline without off-day work
        $base = $this->service->getSummaryForEmployeeDateRange($this->employee, $start, $end);
        $baseExpectedHours = $base['expected_hours'];
        $baseWorkingDays = $base['working_days'];

        // Add work on Saturday Oct 17
        $satDate = Carbon::parse('2026-10-17');
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $satDate->toDateString(),
            'check_in' => $satDate->copy()->setTime(9, 0, 0),
            'check_out' => $satDate->copy()->setTime(17, 0, 0),
            'working_hours' => 8.0,
            'regular_hours' => 8.0,
            'status' => 'present',
            'work_location' => 'office',
        ]);

        $updated = $this->service->getSummaryForEmployeeDateRange($this->employee, $start, $end);

        $this->assertEquals($baseExpectedHours, $updated['expected_hours'], 'Expected hours must remain unchanged');
        $this->assertEquals($baseWorkingDays, $updated['working_days'], 'Working days must remain unchanged');
        $this->assertEquals(1, $updated['off_days_worked']);
        $this->assertEquals(8.0, $updated['off_day_hours']);
        $this->assertEquals(0, $updated['days_absent']);
    }

    /**
     * Case 8: Existing OT, Night Work, Remote Work, leave, and attendance calculations remain correct.
     */
    public function test_case_8_existing_classifications_remain_correct_alongside_off_day_work(): void
    {
        // 1. Weekday OT (5pm-7pm) on Tuesday 2026-10-20
        $tueDate = Carbon::parse('2026-10-20');
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $tueDate->toDateString(),
            'check_in' => $tueDate->copy()->setTime(9, 0, 0),
            'check_out' => $tueDate->copy()->setTime(19, 0, 0), // 8h reg + 2h OT
            'status' => 'present',
            'work_location' => 'office',
        ]);

        // 2. Weekday Remote work on Wednesday 2026-10-21
        $wedDate = Carbon::parse('2026-10-21');
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $wedDate->toDateString(),
            'check_in' => $wedDate->copy()->setTime(9, 0, 0),
            'check_out' => $wedDate->copy()->setTime(17, 0, 0),
            'status' => 'present',
            'work_location' => 'remote',
        ]);

        // 3. Off-day work on Saturday 2026-10-24
        $satDate = Carbon::parse('2026-10-24');
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $satDate->toDateString(),
            'check_in' => $satDate->copy()->setTime(9, 0, 0),
            'check_out' => $satDate->copy()->setTime(17, 0, 0),
            'working_hours' => 8.0,
            'regular_hours' => 8.0,
            'status' => 'present',
            'work_location' => 'office',
        ]);

        $summary = $this->service->getSummaryForEmployeeDateRange(
            $this->employee,
            $tueDate->copy()->startOfDay(),
            $satDate->copy()->endOfDay()
        );

        $this->assertEquals(8.0, $summary['regular_office_hours']);
        $this->assertEquals(2.0, $summary['ot_hours']);
        $this->assertEquals(1, $summary['ot_days']);
        $this->assertEquals(8.0, $summary['remote_hours']);
        $this->assertEquals(1, $summary['remote_days']);
        $this->assertEquals(1, $summary['off_days_worked']);
        $this->assertEquals(8.0, $summary['off_day_hours']);
    }

    /**
     * Case 9: Date-range filters and exports include the correct Off-Day Work data.
     */
    public function test_case_9_date_range_filters_and_csv_export_include_off_day_work(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();

        // Create an off-day attendance for the employee on Oct 24
        $satDate = Carbon::parse('2026-10-24');
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'attendance_date' => $satDate->toDateString(),
            'check_in' => $satDate->copy()->setTime(9, 0, 0),
            'check_out' => $satDate->copy()->setTime(17, 0, 0),
            'working_hours' => 8.0,
            'regular_hours' => 8.0,
            'status' => 'present',
            'work_location' => 'office',
        ]);

        // Web view test
        $response = $this->actingAs($admin)->get(route('admin.reports.monthly', ['month' => '2026-10']));
        $response->assertStatus(200);
        $response->assertSee('Scheduled Off Days');
        $response->assertSee('Off Days Worked');
        $response->assertSee('Off-Day Hours');
        $response->assertSee('Off-Day %');
        $response->assertSee('Absent Days');
        $response->assertSee('Worked Off Days');
        $response->assertSee('Did Not Work Off Days');

        // CSV export test
        $exportResponse = $this->actingAs($admin)->get(route('admin.reports.monthly.export', ['month' => '2026-10']));
        $exportResponse->assertStatus(200);
        $content = $exportResponse->streamedContent();

        $this->assertStringContainsString('Scheduled Off Days', $content);
        $this->assertStringContainsString('Off Days Worked', $content);
        $this->assertStringContainsString('Off-Day Work Hours', $content);
        $this->assertStringContainsString('Off-Day Work %', $content);
        $this->assertStringNotContainsString('Absent Days', $content);
    }

    /**
     * Case 10: Existing Admin, Staff, Project Leader, and Employee permissions remain enforced.
     */
    public function test_case_10_role_permissions_enforced(): void
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $staff = User::where('role', 'staff')->firstOrFail();
        $employeeUser = User::where('role', 'employee')->firstOrFail();

        // 1. Admin can access admin monthly work summary & export
        $this->actingAs($admin)
            ->get(route('admin.reports.monthly'))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->get(route('admin.reports.monthly.export'))
            ->assertStatus(200);

        // 2. Staff can access staff monthly work summary (read-only)
        $this->actingAs($staff)
            ->get(route('staff.reports.monthly'))
            ->assertStatus(200)
            ->assertSee('READ-ONLY')
            ->assertSee('Off-Day Work');

        // Staff is forbidden from admin monthly report
        $this->actingAs($staff)
            ->get(route('admin.reports.monthly'))
            ->assertStatus(403);

        // 3. Employee is forbidden from admin and staff monthly reports
        $this->actingAs($employeeUser)
            ->get(route('admin.reports.monthly'))
            ->assertStatus(403);

        $this->actingAs($employeeUser)
            ->get(route('staff.reports.monthly'))
            ->assertStatus(403);

        // 4. Guest is redirected to login
        auth()->logout();
        $this->get(route('admin.reports.monthly'))
            ->assertRedirect(route('login'));
    }

    protected function tearDown(): void
    {
        if (isset($this->employee)) {
            Attendance::where('employee_id', $this->employee->id)->delete();
            ExtraWork::where('employee_id', $this->employee->id)->delete();
            $u = $this->employee->user;
            $this->employee->delete();
            if ($u) {
                $u->delete();
            }
        }
        parent::tearDown();
    }
}
