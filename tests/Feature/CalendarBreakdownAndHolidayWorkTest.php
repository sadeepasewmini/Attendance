<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Holiday;
use App\Models\Shift;
use App\Models\User;
use App\Services\MonthlySummaryPdfService;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CalendarBreakdownAndHolidayWorkTest extends TestCase
{
    use DatabaseTransactions;

    protected WorkTimeClassificationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(WorkTimeClassificationService::class);
    }

    public function test_cross_month_oct_25_to_nov_25_breakdown_with_weekend_and_weekday_holidays(): void
    {
        // Oct 25, 2026 (Sun) and Nov 8, 2026 (Sun) are weekend holidays; Nov 24, 2026 (Tue) is a weekday holiday
        foreach (['2026-10-25', '2026-11-08', '2026-11-24'] as $d) {
            Holiday::create([
                'name' => 'Holiday '.$d,
                'start_date' => $d,
                'end_date' => $d,
                'date' => $d,
                'type' => Holiday::TYPE_PUBLIC,
                'status' => Holiday::STATUS_ACTIVE,
            ]);
        }

        $start = Carbon::parse('2026-10-25');
        $end = Carbon::parse('2026-11-25');

        $breakdown = $this->service->buildCalendarBreakdown($start, $end);
        $pdfPayload = app(MonthlySummaryPdfService::class)->build($start, $end, 'Custom Range');

        $this->assertSame(32, $breakdown['total_calendar_days']);
        $this->assertSame(22, $breakdown['working_days']);
        $this->assertSame(9, $breakdown['weekend_days']);
        $this->assertSame(7, $breakdown['non_holiday_weekends']);
        $this->assertSame(1, $breakdown['holiday_weekdays']);
        $this->assertSame(2, $breakdown['weekend_holidays']);
        $this->assertSame(3, $breakdown['total_holidays']);
        $this->assertSame(
            $breakdown['total_calendar_days'],
            $breakdown['working_days'] + $breakdown['weekend_days'] + $breakdown['holiday_weekdays']
        );

        // PDF service shares exact same breakdown
        $this->assertSame(22, $pdfPayload['current']['working_days']);
        $this->assertSame(9, $pdfPayload['current']['weekend_days']);
        $this->assertSame(1, $pdfPayload['current']['holiday_weekdays']);
        $this->assertSame(10, $pdfPayload['current']['off_days']);
        $this->assertSame(32, $pdfPayload['current']['days_in_range']);
    }

    public function test_multiple_employees_working_same_holiday_distinguishes_unique_dates_vs_records(): void
    {
        $shift = Shift::first() ?? Shift::create([
            'name' => 'Day Shift',
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'status' => 'active',
        ]);

        $holidayDate = '2026-12-15'; // Tuesday
        Holiday::create([
            'name' => 'Public Holiday',
            'start_date' => $holidayDate,
            'end_date' => $holidayDate,
            'date' => $holidayDate,
            'type' => Holiday::TYPE_PUBLIC,
            'status' => Holiday::STATUS_ACTIVE,
        ]);

        $tag = 'HolGroup'.uniqid();
        for ($i = 1; $i <= 2; $i++) {
            $u = User::factory()->create(['role' => 'employee', 'status' => 'active']);
            $emp = Employee::create([
                'user_id' => $u->id,
                'employee_id' => 'EMP-HOL-'.$i.'-'.uniqid(),
                'full_name' => $tag.' Staff '.$i,
                'email' => $u->email,
                'assigned_shift_id' => $shift->id,
                'status' => 'active',
                'joining_date' => '2026-01-01',
                'job_position' => 'Engineer',
            ]);

            Attendance::create([
                'employee_id' => $emp->id,
                'shift_id' => $shift->id,
                'attendance_date' => $holidayDate,
                'check_in' => $holidayDate.' 09:00:00',
                'check_out' => $holidayDate.' 17:00:00',
                'status' => 'present',
                'work_location' => 'office',
                'regular_hours' => 8.0,
                'working_hours' => 8.0,
                'overtime_hours' => 0.0,
                'night_hours' => 0.0,
            ]);
        }

        $wf = $this->service->getWorkforceSummaryForDateRange(
            Carbon::parse($holidayDate),
            Carbon::parse($holidayDate),
            $tag
        );

        // 1 calendar day (holiday), 0 normal working days, 1 unique off-day worked, 2 employee records
        $this->assertSame(1, $wf['total_calendar_days']);
        $this->assertSame(0, $wf['working_days']);
        $this->assertSame(1, $wf['holiday_weekdays']);
        $this->assertSame(1, $wf['unique_off_days_worked']);
        $this->assertSame(2, $wf['total_off_days_worked_all']);
        $this->assertSame(2, $wf['total_holiday_days_worked_all']);
    }

    public function test_deduplicates_same_shift_and_preserves_multiple_legitimate_shifts_on_off_day(): void
    {
        $dayShift = Shift::where('type', 'day')->first() ?? Shift::create([
            'name' => 'Day Shift',
            'type' => 'day',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'status' => 'active',
        ]);
        $nightShift = Shift::where('type', 'night')->first() ?? Shift::create([
            'name' => 'Night Shift',
            'type' => 'night',
            'start_time' => '19:00:00',
            'end_time' => '03:00:00',
            'status' => 'active',
        ]);

        $u = User::factory()->create(['role' => 'employee', 'status' => 'active']);
        $emp = Employee::create([
            'user_id' => $u->id,
            'employee_id' => 'EMP-SHIFT-'.uniqid(),
            'full_name' => 'Multi Shift Staff',
            'email' => $u->email,
            'assigned_shift_id' => $dayShift->id,
            'status' => 'active',
            'joining_date' => '2026-01-01',
            'job_position' => 'Engineer',
        ]);

        $offDate = '2026-12-19'; // Saturday

        // Primary shift via Attendance
        Attendance::create([
            'employee_id' => $emp->id,
            'shift_id' => $dayShift->id,
            'attendance_date' => $offDate,
            'check_in' => $offDate.' 09:00:00',
            'check_out' => $offDate.' 13:00:00',
            'status' => 'present',
            'work_location' => 'office',
            'regular_hours' => 4.0,
            'working_hours' => 4.0,
        ]);

        // Second legitimate shift on the same off-day via approved ExtraWork
        ExtraWork::create([
            'employee_id' => $emp->id,
            'work_date' => $offDate,
            'work_type' => 'overtime',
            'work_location' => 'office',
            'start_time' => '19:00:00',
            'end_time' => '23:00:00',
            'duration_hours' => 4.0,
            'status' => 'approved',
            'reason' => 'Evening off-day shift',
        ]);

        $summary = $this->service->getSummaryForEmployeeDateRange(
            $emp,
            Carbon::parse($offDate),
            Carbon::parse($offDate)
        );

        $this->assertSame(1, $summary['off_days_worked']);
        $this->assertSame(2, $summary['off_day_work_records']);
        $this->assertSame(8.0, $summary['off_day_hours']);
    }
}
