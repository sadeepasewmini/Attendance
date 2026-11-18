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

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();
        $this->attendanceService = app(AttendanceService::class);

        $shift = Shift::firstOrCreate(
            ['type' => 'day'],
            [
                'name' => 'Day Shift',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'grace_period' => 15,
                'break_duration' => 0,
                'status' => 'active',
            ]
        );

        $this->employee = Employee::first() ?? Employee::create([
            'employee_id' => 'EMP-001',
            'full_name' => 'Ravindu',
            'assigned_shift_id' => $shift->id,
            'status' => 'active',
        ]);

        $this->employee->assigned_shift_id = $shift->id;
        $this->employee->save();
        $this->employee->refresh();
    }

    public function test_punch_in_before_or_at_9am_records_as_9am(): void
    {
        $employee = $this->employee;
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

        // Test 09:00 AM exactly
        $time900 = $testDate->copy()->setTime(9, 0, 0);
        $adjusted900 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time900);
        $this->assertEquals('09:00:00', $adjusted900->format('H:i:s'));
    }

    public function test_punch_in_after_9am_preserves_late_minutes(): void
    {
        $employee = $this->employee;
        $shift = $employee->shift;
        $testDate = Carbon::parse('2026-10-15');

        // Test 09:30 AM (late arrival per Section 2: Expected 9:00 AM, Actual 9:30 AM => Late 30 min)
        $time930 = $testDate->copy()->setTime(9, 30, 0);
        $adjusted930 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time930);
        $this->assertEquals('09:30:00', $adjusted930->format('H:i:s'));

        $metrics930 = $this->attendanceService->calculateMetrics($shift, $testDate, $adjusted930, null);
        $this->assertEquals('late', $metrics930['status']);
        $this->assertEquals(30, $metrics930['late_minutes']);

        // Test 10:35 AM
        $time1035 = $testDate->copy()->setTime(10, 35, 0);
        $adjusted1035 = $this->attendanceService->adjustPunchInTime($shift, $testDate, $time1035);
        $this->assertEquals('10:35:00', $adjusted1035->format('H:i:s'));

        $metrics1035 = $this->attendanceService->calculateMetrics($shift, $testDate, $adjusted1035, null);
        $this->assertEquals('late', $metrics1035['status']);
        $this->assertEquals(95, $metrics1035['late_minutes']);
    }

    public function test_punch_out_near_5pm_snaps_to_5pm(): void
    {
        $employee = $this->employee;
        $shift = $employee->shift;
        $testDate = Carbon::parse('2026-10-15');

        // Test 04:50 PM (16:50:00)
        $time1650 = $testDate->copy()->setTime(16, 50, 0);
        $adjusted1650 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time1650);
        $this->assertEquals('17:00:00', $adjusted1650->format('H:i:s'));

        // Test 05:00 PM (17:00:00)
        $time1700 = $testDate->copy()->setTime(17, 0, 0);
        $adjusted1700 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time1700);
        $this->assertEquals('17:00:00', $adjusted1700->format('H:i:s'));
    }

    public function test_punch_out_after_5pm_preserves_overtime_and_night_work(): void
    {
        $employee = $this->employee;
        $shift = $employee->shift;
        $testDate = Carbon::parse('2026-10-15');

        // Test 05:30 PM (17:30:00) - Overtime preserved per Section 2 & 3
        $time1730 = $testDate->copy()->setTime(17, 30, 0);
        $adjusted1730 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time1730);
        $this->assertEquals('17:30:00', $adjusted1730->format('H:i:s'));

        // Test 07:00 PM (19:00:00) - 2 hours OT
        $time1900 = $testDate->copy()->setTime(19, 0, 0);
        $adjusted1900 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time1900);
        $this->assertEquals('19:00:00', $adjusted1900->format('H:i:s'));

        // Test 09:00 PM (21:00:00) - 2 hours OT
        $time2100 = $testDate->copy()->setTime(21, 0, 0);
        $adjusted2100 = $this->attendanceService->adjustPunchOutTime($shift, $testDate, $time2100);
        $this->assertEquals('21:00:00', $adjusted2100->format('H:i:s'));
    }

    public function test_punch_out_before_445pm_records_actual_time(): void
    {
        $employee = $this->employee;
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
        if (! $nightShift) {
            $this->markTestSkipped('Night shift not found in test database.');
        }

        $testDate = Carbon::parse('2026-10-15');

        $time915 = $testDate->copy()->setTime(9, 15, 0);
        $adjustedIn = $this->attendanceService->adjustPunchInTime($nightShift, $testDate, $time915);
        $this->assertEquals('09:15:00', $adjustedIn->format('H:i:s'));

        $time1630 = $testDate->copy()->setTime(16, 30, 0);
        $adjustedOut = $this->attendanceService->adjustPunchOutTime($nightShift, $testDate, $time1630);
        $this->assertEquals('16:30:00', $adjustedOut->format('H:i:s'));
    }

    public function test_record_check_in_and_check_out_end_to_end_with_classification(): void
    {
        $employee = $this->employee;
        $testDate = Carbon::parse('2026-10-20');

        // Clean any existing record for this date
        Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', $testDate->toDateString())
            ->delete();

        // Check in at 08:50 AM (early arrival -> 09:00:00)
        $checkInTime = $testDate->copy()->setTime(8, 50, 0);
        $att = $this->attendanceService->recordCheckIn($employee, $checkInTime);

        $this->assertEquals('2026-10-20 09:00:00', Carbon::parse($att->check_in)->format('Y-m-d H:i:s'));
        $this->assertEquals('present', $att->status);
        $this->assertEquals(0, $att->late_minutes);

        // Check out at 09:00 PM (21:00:00) -> 8h regular office, 4h OT, 0h Night Work Hours, 0 Night Work Day (unless manually activated)
        $checkOutTime = $testDate->copy()->setTime(21, 0, 0);
        $attOut = $this->attendanceService->recordCheckOut($employee, $checkOutTime, null, $att);

        $this->assertEquals('2026-10-20 21:00:00', Carbon::parse($attOut->check_out)->format('Y-m-d H:i:s'));
        $this->assertEquals(8.00, (float) $attOut->regular_hours);
        $this->assertEquals(8.00, (float) $attOut->working_hours);
        $this->assertEquals(4.00, (float) $attOut->overtime_hours);
        $this->assertEquals(0.00, (float) $attOut->night_hours);
        // Under manual night shift rules, late checkout does not automatically register as night shift
        $this->assertEquals(0, $attOut->night_days);
        $this->assertEquals('present', $attOut->status);

        // Cleanup
        $attOut->delete();
    }
}
