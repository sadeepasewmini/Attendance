<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Shift;
use App\Models\User;
use App\Services\AttendanceAnalyticsService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EmployeeAttendanceAnalyticsTest extends TestCase
{
    use DatabaseTransactions;

    protected AttendanceAnalyticsService $service;

    protected User $adminUser;

    protected Shift $dayShift;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(AttendanceAnalyticsService::class);

        // Find or create admin
        $this->adminUser = User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);

        // Find or create day shift (09:00 - 17:00)
        $this->dayShift = Shift::where('type', 'day')->first() ?? Shift::create([
            'name' => 'Standard Day Shift',
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'grace_period' => 15,
            'break_duration' => 0,
            'expected_work_hours' => 8.0,
            'status' => 'active',
        ]);

        // Create a dedicated employee to ensure test isolation
        $user = User::factory()->create(['role' => 'employee']);
        $this->employee = Employee::create([
            'user_id' => $user->id,
            'assigned_shift_id' => $this->dayShift->id,
            'full_name' => 'Kasun Perera Analytics',
            'employee_id' => 'EMP-ANALYTICS-'.uniqid(),
            'email' => 'kasun.'.uniqid().'@example.com',
            'job_position' => 'Senior Developer',
            'status' => 'active',
            'joining_date' => '2026-01-01',
        ]);
    }

    protected function tearDown(): void
    {
        if (isset($this->employee) && $this->employee->exists) {
            Attendance::where('employee_id', $this->employee->id)->delete();
            ExtraWork::where('employee_id', $this->employee->id)->delete();
            Overtime::where('employee_id', $this->employee->id)->delete();
            LeaveRequest::where('employee_id', $this->employee->id)->delete();
            $userId = $this->employee->user_id;
            $this->employee->delete();
            if ($userId) {
                User::where('id', $userId)->delete();
            }
        }
        parent::tearDown();
    }

    /**
     * Test October 2026 expected working days and hours calculation (22 working days × 8h = 176h).
     */
    public function test_expected_working_days_and_hours_for_october_2026(): void
    {
        $res = $this->service->calculateMonthlyAnalytics($this->employee, '2026-10');

        $this->assertEquals(22, $res['working_days'], 'October 2026 must have 22 working days (Mon-Fri).');
        $this->assertEquals(9, $res['weekend_days'], 'October 2026 must have 9 weekend days.');
        $this->assertEquals(176.0, $res['expected_regular_hours'], '22 days × 8 hours = 176 hours.');
    }

    /**
     * Test Section 14 scenario:
     * Working Days: 22, Expected: 176h, Regular Office: 160h, Attendance: 90.91%.
     */
    public function test_scenario_attendance_percentage_and_categories_calculation(): void
    {
        $month = '2026-10';

        // Clear existing test records for this month and employee
        Attendance::where('employee_id', $this->employee->id)->whereBetween('attendance_date', ['2026-10-01', '2026-10-31'])->delete();
        ExtraWork::where('employee_id', $this->employee->id)->whereBetween('work_date', ['2026-10-01', '2026-10-31'])->delete();

        // 1. Create 20 days of regular office work (8h each = 160h)
        // From Oct 01 to Oct 28 (weekdays only)
        $cur = Carbon::parse('2026-10-01');
        $daysCreated = 0;
        while ($cur->lte(Carbon::parse('2026-10-31')) && $daysCreated < 20) {
            if (! $cur->isWeekend()) {
                $checkIn = $cur->copy()->setTime(9, 0, 0);
                $checkOut = $cur->copy()->setTime(17, 0, 0);
                $isLate = false;
                $lateMins = 0;

                // Make 3 of these days late (e.g. check-in at 9:30 AM)
                if ($daysCreated < 3) {
                    $checkIn = $cur->copy()->setTime(9, 30, 0);
                    $isLate = true;
                    $lateMins = 30;
                }

                Attendance::create([
                    'employee_id' => $this->employee->id,
                    'shift_id' => $this->dayShift->id,
                    'work_location' => 'office',
                    'attendance_date' => $cur->toDateString(),
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'regular_hours' => $isLate ? 7.5 : 8.0,
                    'working_hours' => $isLate ? 7.5 : 8.0,
                    'overtime_hours' => 0.0,
                    'night_hours' => 0.0,
                    'status' => $isLate ? 'late' : 'present',
                    'late_minutes' => $lateMins,
                ]);
                $daysCreated++;
            }
            $cur->addDay();
        }

        // Adjust one day's regular hours so regular sum is exactly 160h
        $firstAtt = Attendance::where('employee_id', $this->employee->id)->whereBetween('attendance_date', ['2026-10-01', '2026-10-31'])->first();
        Attendance::where('employee_id', $this->employee->id)->whereBetween('attendance_date', ['2026-10-01', '2026-10-31'])->update(['regular_hours' => 8.0]);

        // 2. Add 5 days of OT (total 10h OT)
        $otDates = ['2026-10-05', '2026-10-06', '2026-10-07', '2026-10-08', '2026-10-09'];
        foreach ($otDates as $d) {
            Attendance::where('employee_id', $this->employee->id)
                ->where('attendance_date', $d)
                ->update(['overtime_hours' => 2.0]);
        }

        // 3. Add 4 days of Remote Work (4h each = 16h)
        $remoteDates = ['2026-10-12', '2026-10-13', '2026-10-14', '2026-10-15'];
        foreach ($remoteDates as $rd) {
            ExtraWork::create([
                'employee_id' => $this->employee->id,
                'work_date' => $rd,
                'work_location' => 'remote',
                'work_type' => 'remote_work',
                'start_time' => '17:00:00',
                'end_time' => '21:00:00',
                'duration_hours' => 4.0,
                'reason' => 'Sprint deliverables from home',
                'status' => 'approved',
            ]);
        }

        // 4. Add 2 days of Night Work at office (after 7 PM)
        $nightDates = ['2026-10-19', '2026-10-20'];
        foreach ($nightDates as $nd) {
            Attendance::where('employee_id', $this->employee->id)
                ->where('attendance_date', $nd)
                ->update([
                    'check_out' => Carbon::parse($nd.' 21:00:00'),
                    'night_hours' => 2.0,
                    'is_night_shift' => true,
                ]);
        }

        // Calculate analytics
        $res = $this->service->calculateMonthlyAnalytics($this->employee, $month);

        // Check Attendance %: 160h / 176h * 100 = 90.91%
        $this->assertEquals(160.0, $res['regular_office']['hours']);
        $this->assertEquals(20, $res['regular_office']['days']);
        $this->assertEquals(90.91, $res['attendance_percentage'], 'Attendance must be 90.91% (160 / 176 * 100).');

        // Check Overtime: 5 days, 10h
        $this->assertEquals(5, $res['overtime']['days']);
        $this->assertEquals(10.0, $res['overtime']['hours']);

        // Check Remote Work: 4 days, 16h
        $this->assertEquals(4, $res['remote_work']['days']);
        $this->assertEquals(16.0, $res['remote_work']['hours']);

        // Check Night Work: 2 Days ONLY, NO HOURS
        $this->assertEquals(2, $res['night_work']['days']);
        $this->assertNull($res['night_work']['hours'], 'Night Work hours must NOT be calculated.');
        $this->assertEquals('Not applicable', $res['night_work']['hours_display']);

        // Check Late Days: 3 days, percentage: 3 / 22 = 13.64%
        $this->assertEquals(3, $res['late']['days']);
        $this->assertEquals(13.64, $res['late']['percentage']);

        // Check Mutually Exclusive Categories in Chart: sum of percentages must be 100.0%
        $sumPct = array_sum($res['chart']['percentages']);
        $this->assertEquals(100.0, round($sumPct, 1), 'The 4 mutually exclusive categories must sum to 100%.');
    }

    /**
     * Test Section 4: Night work is counted strictly as DAYS (max 1 per shift date), never hours.
     */
    public function test_night_work_strictly_counts_days_and_never_hours(): void
    {
        $date1 = '2026-10-05';
        $date2 = '2026-10-06';

        // Clear existing
        Attendance::where('employee_id', $this->employee->id)->whereBetween('attendance_date', ['2026-10-01', '2026-10-31'])->delete();
        ExtraWork::where('employee_id', $this->employee->id)->whereBetween('work_date', ['2026-10-01', '2026-10-31'])->delete();

        // Day 1: Office work 7:10 PM - 8:00 PM (1 Night Work Day)
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'work_location' => 'office',
            'attendance_date' => $date1,
            'check_in' => Carbon::parse($date1.' 09:00:00'),
            'check_out' => Carbon::parse($date1.' 20:00:00'),
            'regular_hours' => 8.0,
            'overtime_hours' => 2.0,
            'night_hours' => 1.0,
            'is_night_shift' => true,
            'status' => 'present',
        ]);

        // Day 2: Office work 7:00 PM - 11:00 PM (4 hours night, but still strictly 1 Night Work Day)
        Attendance::create([
            'employee_id' => $this->employee->id,
            'shift_id' => $this->dayShift->id,
            'work_location' => 'office',
            'attendance_date' => $date2,
            'check_in' => Carbon::parse($date2.' 09:00:00'),
            'check_out' => Carbon::parse($date2.' 23:00:00'),
            'regular_hours' => 8.0,
            'overtime_hours' => 2.0,
            'night_hours' => 4.0,
            'is_night_shift' => true,
            'status' => 'present',
        ]);

        $res = $this->service->calculateMonthlyAnalytics($this->employee, '2026-10');

        $this->assertEquals(2, $res['night_work']['days'], 'There must be exactly 2 night work days.');
        $this->assertNull($res['night_work']['hours'], 'Night Work hours must be null.');
    }

    /**
     * Test Section 7: Home/Remote work after 7:00 PM is classified as Remote Work, NEVER Night Work.
     */
    public function test_remote_work_after_7pm_is_never_classified_as_night_work(): void
    {
        $date = '2026-10-08';

        // Clear existing
        Attendance::where('employee_id', $this->employee->id)->whereBetween('attendance_date', ['2026-10-01', '2026-10-31'])->delete();
        ExtraWork::where('employee_id', $this->employee->id)->whereBetween('work_date', ['2026-10-01', '2026-10-31'])->delete();

        // 7:00 PM - 10:00 PM from home
        ExtraWork::create([
            'employee_id' => $this->employee->id,
            'work_date' => $date,
            'work_location' => 'remote',
            'work_type' => 'remote_work',
            'start_time' => '19:00:00',
            'end_time' => '22:00:00',
            'duration_hours' => 3.0,
            'reason' => 'Emergency deployment from home',
            'status' => 'approved',
        ]);

        $res = $this->service->calculateMonthlyAnalytics($this->employee, '2026-10');

        $this->assertEquals(3.0, $res['remote_work']['hours']);
        $this->assertEquals(1, $res['remote_work']['days']);
        $this->assertEquals(0, $res['night_work']['days'], 'Home work after 7 PM must NOT count as night work day.');
    }

    /**
     * Test Admin Analytics HTTP controller route with query parameters and JSON format.
     */
    public function test_admin_analytics_controller_route(): void
    {
        $this->actingAs($this->adminUser);

        // 1. Regular GET request
        $response = $this->get(route('admin.reports.analytics', [
            'employee_id' => $this->employee->id,
            'month' => '10',
            'year' => '2026',
        ]));

        $response->assertStatus(200);
        $response->assertViewIs('admin.reports.analytics');
        $response->assertSee('Employee Attendance Analytics');
        $response->assertSee($this->employee->full_name);
        $response->assertSee('Monthly Work &amp; Attendance Breakdown', false);

        // 2. JSON request
        $jsonResponse = $this->getJson(route('admin.reports.analytics', [
            'employee_id' => $this->employee->id,
            'month' => '2026-10',
        ]));

        $jsonResponse->assertStatus(200);
        $jsonResponse->assertJsonStructure([
            'success',
            'employee' => ['id', 'full_name', 'employee_id'],
            'analytics' => [
                'working_days',
                'expected_regular_hours',
                'attendance_percentage',
                'regular_office' => ['days', 'hours', 'percentage'],
                'overtime' => ['days', 'hours', 'percentage'],
                'remote_work' => ['days', 'hours', 'percentage'],
                'leave' => ['days', 'percentage'],
                'late' => ['days', 'percentage'],
                'night_work' => ['days'],
                'chart' => ['labels', 'data', 'percentages'],
            ],
        ]);
    }
}
