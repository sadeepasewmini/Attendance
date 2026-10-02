<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Tests\TestCase;

class PunchTimeRulesTest extends TestCase
{
    protected AttendanceService $attendanceService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->attendanceService = app(AttendanceService::class);
    }

    public function test_punch_in_between_9am_and_10am_records_as_9am(): void
    {
        $employee = Employee::where('full_name', 'Ravindu')->first();
        $shift = $employee->shift;
        $testDate = Carbon::parse('2026-10-15');

        // Test 09:00 AM
        $time900 = $testDate->copy()->setTime(9, 0, 0);
        $adjusted900 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time900);
        $this->assertEquals('09:00:00', $adjusted900->format('H:i:s'));

        // Test 09:25 AM
        $time925 = $testDate->copy()->setTime(9, 25, 0);
        $adjusted925 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time925);
        $this->assertEquals('09:00:00', $adjusted925->format('H:i:s'));

        // Test 09:59 AM
        $time959 = $testDate->copy()->setTime(9, 59, 30);
        $adjusted959 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time959);
        $this->assertEquals('09:00:00', $adjusted959->format('H:i:s'));

        // Test 10:00 AM exactly
        $time1000 = $testDate->copy()->setTime(10, 0, 0);
        $adjusted1000 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time1000);
        $this->assertEquals('09:00:00', $adjusted1000->format('H:i:s'));
    }

    public function test_punch_in_before_9am_records_as_9am(): void
    {
        $employee = Employee::where('full_name', 'Ravindu')->first();
        $shift = $employee->shift;
        $testDate = Carbon::parse('2026-10-15');

        // Test 08:30 AM
        $time830 = $testDate->copy()->setTime(8, 30, 0);
        $adjusted830 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time830);
        $this->assertEquals('09:00:00', $adjusted830->format('H:i:s'));

        // Test 08:55 AM
        $time855 = $testDate->copy()->setTime(8, 55, 0);
        $adjusted855 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time855);
        $this->assertEquals('09:00:00', $adjusted855->format('H:i:s'));
    }

    public function test_punch_in_after_10am_records_actual_time_and_marks_late(): void
    {
        $employee = Employee::where('full_name', 'Ravindu')->first();
        $shift = $employee->shift;
        $testDate = Carbon::parse('2026-10-15');

        // Test 10:01 AM
        $time1001 = $testDate->copy()->setTime(10, 1, 0);
        $adjusted1001 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time1001);
        $this->assertEquals('10:01:00', $adjusted1001->format('H:i:s'));

        // Test 10:35 AM
        $time1035 = $testDate->copy()->setTime(10, 35, 0);
        $adjusted1035 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time1035);
        $this->assertEquals('10:35:00', $adjusted1035->format('H:i:s'));

        // Verify metrics for 10:35 AM arrival
        $metrics = $this->attendanceService->calculateMetrics($shift, $testDate, $adjusted1035, null);
        $this->assertEquals('late', $metrics['status']);
        $this->assertEquals(95, $metrics['late_minutes']); // 10:35 - 09:00 = 95 minutes
    }

    public function test_punch_out_between_4pm_and_5pm_records_as_5pm(): void
    {
        $employee = Employee::where('full_name', 'Ravindu')->first();
        $shift = $employee->shift;
        $testDate = Carbon::parse('2026-10-15');

        // Test 04:00 PM (16:00:00)
        $time1600 = $testDate->copy()->setTime(16, 0, 0);
        $adjusted1600 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time1600);
        $this->assertEquals('17:00:00', $adjusted1600->format('H:i:s'));

        // Test 04:30 PM (16:30:00)
        $time1630 = $testDate->copy()->setTime(16, 30, 0);
        $adjusted1630 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time1630);
        $this->assertEquals('17:00:00', $adjusted1630->format('H:i:s'));

        // Test 05:00 PM (17:00:00)
        $time1700 = $testDate->copy()->setTime(17, 0, 0);
        $adjusted1700 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time1700);
        $this->assertEquals('17:00:00', $adjusted1700->format('H:i:s'));
    }

    public function test_punch_out_after_5pm_records_as_5pm(): void
    {
        $employee = Employee::where('full_name', 'Ravindu')->first();
        $shift = $employee->shift;
        $testDate = Carbon::parse('2026-10-15');

        // Test 05:30 PM (17:30:00)
        $time1730 = $testDate->copy()->setTime(17, 30, 0);
        $adjusted1730 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time1730);
        $this->assertEquals('17:00:00', $adjusted1730->format('H:i:s'));

        // Test 06:15 PM (18:15:00)
        $time1815 = $testDate->copy()->setTime(18, 15, 0);
        $adjusted1815 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time1815);
        $this->assertEquals('17:00:00', $adjusted1815->format('H:i:s'));
    }

    public function test_punch_out_before_4pm_records_actual_time(): void
    {
        $employee = Employee::where('full_name', 'Ravindu')->first();
        $shift = $employee->shift;
        $testDate = Carbon::parse('2026-10-15');

        // Test 03:30 PM (15:30:00)
        $time1530 = $testDate->copy()->setTime(15, 30, 0);
        $adjusted1530 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time1530);
        $this->assertEquals('15:30:00', $adjusted1530->format('H:i:s'));

        // Early departure should be 90 minutes
        $checkIn = $testDate->copy()->setTime(9, 0, 0);
        $metrics = $this->attendanceService->calculateMetrics($shift, $testDate, $checkIn, $adjusted1530);
        $this->assertEquals(90, $metrics['early_departure_minutes']);
    }

    public function test_night_shift_is_not_modified_by_day_shift_rules(): void
    {
        $nightShift = Shift::where('type', 'night')->first();
        $testDate = Carbon::parse('2026-10-15');

        $time915 = $testDate->copy()->setTime(9, 15, 0);
        $adjustedIn = $this->attendanceService->adjustPunchInTime($nightShift, $testDate, $time915);
        $this->assertEquals('09:15:00', $adjustedIn->format('H:i:s'));

        $time1630 = $testDate->copy()->setTime(16, 30, 0);
        $adjustedOut = $this->attendanceService->adjustPunchOutTime($nightShift, $testDate, $time1630);
        $this->assertEquals('16:30:00', $adjustedOut->format('H:i:s'));
    }

    public function test_record_check_in_and_check_out_end_to_end(): void
    {
        $employee = Employee::where('full_name', 'Ravindu')->first();
        $testDate = Carbon::parse('2026-10-20');

        // Clean any existing record for this date
        Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', $testDate->toDateString())
            ->delete();

        // Check in at 09:40 AM
        $checkInTime = $testDate->copy()->setTime(9, 40, 0);
        $att = $this->attendanceService->recordCheckIn($employee, $checkInTime);

        $this->assertEquals('2026-10-20 09:00:00', Carbon::parse($att->check_in)->format('Y-m-d H:i:s'));
        $this->assertEquals('present', $att->status);
        $this->assertEquals(0, $att->late_minutes);

        // Check out at 04:25 PM (16:25:00)
        $checkOutTime = $testDate->copy()->setTime(16, 25, 0);
        $attOut = $this->attendanceService->recordCheckOut($employee, $checkOutTime, null, $att);

        $this->assertEquals('2026-10-20 17:00:00', Carbon::parse($attOut->check_out)->format('Y-m-d H:i:s'));
        $this->assertEquals(8.00, (float) $attOut->working_hours);
        $this->assertEquals(0, $attOut->early_departure_minutes);
        $this->assertEquals('present', $attOut->status);

        // Cleanup
        $attOut->delete();
    }
}
