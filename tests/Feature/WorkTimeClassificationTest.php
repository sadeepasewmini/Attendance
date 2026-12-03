<?php

namespace Tests\Feature;

use App\Models\Shift;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Tests\TestCase;

class WorkTimeClassificationTest extends TestCase
{
    protected WorkTimeClassificationService $classifier;

    protected Shift $dayShift;

    protected function setUp(): void
    {
        parent::setUp();
        $this->classifier = app(WorkTimeClassificationService::class);
        $this->dayShift = Shift::where('type', 'day')->first() ?? Shift::first();
    }

    /**
     * Scenario 1 — Normal Day
     * Check-in: 9:00 AM
     * Check-out: 5:00 PM
     * Location: Office
     * Result: Office Work = 8h, OT = 0h, Night = 0h, Remote = 0h
     */
    public function test_scenario_1_normal_day(): void
    {
        $date = Carbon::parse('2026-10-15');
        $checkIn = $date->copy()->setTime(9, 0, 0);
        $checkOut = $date->copy()->setTime(17, 0, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift);

        $this->assertEquals(8.0, $res['regular_hours']);
        $this->assertEquals(0.0, $res['overtime_hours']);
        $this->assertEquals(0.0, $res['night_hours']);
        $this->assertEquals(0.0, $res['remote_hours']);
        $this->assertEquals(8.0, $res['total_hours']);
    }

    /**
     * Scenario 2 — Late Arrival
     * Check-in: 9:30 AM
     * Check-out: 5:00 PM
     * Location: Office
     * Result: Office Work = 7.5h (actual valid office duration), OT = 0h, Late = 30m
     */
    public function test_scenario_2_late_arrival(): void
    {
        $date = Carbon::parse('2026-10-15');
        $checkIn = $date->copy()->setTime(9, 30, 0);
        $checkOut = $date->copy()->setTime(17, 0, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift);

        $this->assertEquals(7.5, $res['regular_hours']);
        $this->assertEquals(0.0, $res['overtime_hours']);
        $this->assertEquals(0.0, $res['night_hours']);
        $this->assertEquals(0.0, $res['remote_hours']);
        $this->assertEquals(7.5, $res['total_hours']);
        $this->assertEquals(30, $res['late_minutes']);
    }

    /**
     * Scenario 3 — Late + Office OT (Option B: 8-Hour Threshold Rule)
     * Check-in: 9:30 AM (late by 30m)
     * Check-out: 6:30 PM (18:30)
     * Location: Office
     * Result: Under 8-hour threshold rule, employee completes 8 hours at 5:30 PM (making up for late arrival).
     * Office Regular = 8.0h (9:30 AM - 5:30 PM), Office OT = 1.0h (5:30 PM - 6:30 PM)
     */
    public function test_scenario_3_late_plus_office_ot(): void
    {
        $date = Carbon::parse('2026-10-15');
        $checkIn = $date->copy()->setTime(9, 30, 0);
        $checkOut = $date->copy()->setTime(18, 30, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift);

        $this->assertEquals(8.0, $res['regular_hours']);
        $this->assertEquals(1.0, $res['overtime_hours']);
        $this->assertEquals(0.0, $res['night_hours']);
        $this->assertEquals(0.0, $res['remote_hours']);
        $this->assertEquals(9.0, $res['total_hours']);
        $this->assertEquals(30, $res['late_minutes']);
    }

    /**
     * Option B Row 1 — Arrived 11:30 AM (+150m late), Check-out 11:30 PM
     * Completes 8 full working hours at 07:30 PM -> OT from 7:30 PM to 11:30 PM = +4.00h OT
     */
    public function test_option_b_row_1_arrived_1130am_checkout_1130pm(): void
    {
        $date = Carbon::parse('2026-11-13');
        $checkIn = $date->copy()->setTime(11, 30, 0);
        $checkOut = $date->copy()->setTime(23, 30, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift);

        $this->assertEquals(8.00, $res['regular_hours']);
        $this->assertEquals(4.00, $res['overtime_hours']);
        $this->assertEquals(12.00, $res['total_hours']);
        $this->assertEquals(150, $res['late_minutes']);
    }

    /**
     * Option B Row 2 — Arrived 10:45 AM (+105m late), Check-out 05:00 PM
     * Total worked = 6h 15m (6.25h) < 8.00h -> Regular hours = 6.25h, OT = 0.00h
     */
    public function test_option_b_row_2_arrived_1045am_checkout_0500pm(): void
    {
        $date = Carbon::parse('2026-11-13');
        $checkIn = $date->copy()->setTime(10, 45, 0);
        $checkOut = $date->copy()->setTime(17, 0, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift);

        $this->assertEquals(6.25, $res['regular_hours']);
        $this->assertEquals(0.00, $res['overtime_hours']);
        $this->assertEquals(6.25, $res['total_hours']);
        $this->assertEquals(105, $res['late_minutes']);
    }

    /**
     * Option B Row 3 — Arrived 10:30 AM (+90m late), Check-out 11:30 PM
     * Completes 8 full working hours at 06:30 PM -> OT from 6:30 PM to 11:30 PM = +5.00h OT
     */
    public function test_option_b_row_3_arrived_1030am_checkout_1130pm(): void
    {
        $date = Carbon::parse('2026-11-13');
        $checkIn = $date->copy()->setTime(10, 30, 0);
        $checkOut = $date->copy()->setTime(23, 30, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift);

        $this->assertEquals(8.00, $res['regular_hours']);
        $this->assertEquals(5.00, $res['overtime_hours']);
        $this->assertEquals(13.00, $res['total_hours']);
        $this->assertEquals(90, $res['late_minutes']);
    }

    /**
     * Scenario 4 — Office Overtime
     * 9:00 AM → 7:00 PM (19:00)
     * Location: Office
     * Result: Regular Office = 8h, OT = 2h, Night Work = 0h
     */
    public function test_scenario_4_office_overtime(): void
    {
        $date = Carbon::parse('2026-10-15');
        $checkIn = $date->copy()->setTime(9, 0, 0);
        $checkOut = $date->copy()->setTime(19, 0, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift);

        $this->assertEquals(8.0, $res['regular_hours']);
        $this->assertEquals(2.0, $res['overtime_hours']);
        $this->assertEquals(0.0, $res['night_hours']);
        $this->assertEquals(0.0, $res['remote_hours']);
        $this->assertEquals(10.0, $res['total_hours']);
    }

    /**
     * Scenario 5 & 7 — Office Night Work (Night Work Days Rule + Full Overtime)
     * 9:00 AM → 9:00 PM (21:00)
     * Location: Office
     * Result:
     * Regular Office Work = 8h (9:00 AM - 5:00 PM)
     * Overtime = 4h (5:00 PM - 9:00 PM)
     * Night Work Hours = 0h (Night Work Hours must NOT be calculated or displayed)
     * Night Work Days = 1 (Counted when an employee performs work at the office after 7:00 PM)
     * Productive Total = 12h (8h + 4h)
     */
    public function test_scenario_5_and_7_office_night_work_no_double_counting(): void
    {
        $date = Carbon::parse('2026-10-15');
        $checkIn = $date->copy()->setTime(9, 0, 0);
        $checkOut = $date->copy()->setTime(21, 0, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift, null, true);

        $this->assertEquals(8.0, $res['regular_hours']);
        $this->assertEquals(4.0, $res['overtime_hours']);
        $this->assertEquals(0.0, $res['night_hours'], 'Night Work Hours must NOT be calculated or displayed');
        $this->assertEquals(1, $res['night_days']);
        $this->assertTrue($res['is_night_day']);
        $this->assertEquals(0.0, $res['remote_hours']);
        $this->assertEquals(12.0, $res['total_hours']);
    }

    /**
     * Regardless of whether the employee works 30 minutes, 2 hours, or 5 hours after 7:00 PM,
     * it counts as 1 Night Work Day, with 0 Night Work Hours when manually activated.
     */
    public function test_night_work_days_30_minutes_or_5_hours_after_7pm(): void
    {
        $date = Carbon::parse('2026-10-15');

        // Case A: 30 minutes after 7:00 PM (Check-out at 7:30 PM, manually activated)
        $inA = $date->copy()->setTime(9, 0, 0);
        $outA = $date->copy()->setTime(19, 30, 0);
        $resA = $this->classifier->classifyInterval($date, $inA, $outA, 'office', $this->dayShift, null, true);

        $this->assertEquals(1, $resA['night_days']);
        $this->assertEquals(0.0, $resA['night_hours']);

        // Case B: 5 hours after 7:00 PM (Check-out at 12:00 AM midnight, manually activated)
        $inB = $date->copy()->setTime(9, 0, 0);
        $outB = $date->copy()->setTime(24, 0, 0);
        $resB = $this->classifier->classifyInterval($date, $inB, $outB, 'office', $this->dayShift, null, true);

        $this->assertEquals(1, $resB['night_days']);
        $this->assertEquals(0.0, $resB['night_hours']);

        // Case C: Check-out exactly at 7:00 PM (19:00:00, not activated) -> 0 Night Work Days
        $inC = $date->copy()->setTime(9, 0, 0);
        $outC = $date->copy()->setTime(19, 0, 0);
        $resC = $this->classifier->classifyInterval($date, $inC, $outC, 'office', $this->dayShift, null, false);

        $this->assertEquals(0, $resC['night_days']);
        $this->assertEquals(0.0, $resC['night_hours']);
    }

    /**
     * Scenario 6 & 8 — Remote Work After 5:00 PM and After 7:00 PM
     * Section 6: 5:00 PM → 7:00 PM, Location = Home/Remote => Remote Work (NOT OT)
     * Section 7: 7:00 PM → 10:00 PM, Location = Home => Remote Work (NOT Night Work)
     */
    public function test_scenario_6_and_8_remote_work_location_based(): void
    {
        $date = Carbon::parse('2026-10-15');

        // Home 5 PM - 7 PM
        $home5to7Start = $date->copy()->setTime(17, 0, 0);
        $home5to7End = $date->copy()->setTime(19, 0, 0);
        $res5to7 = $this->classifier->classifyInterval($date, $home5to7Start, $home5to7End, 'remote', $this->dayShift);

        $this->assertEquals(0.0, $res5to7['regular_hours']);
        $this->assertEquals(0.0, $res5to7['overtime_hours'], 'Remote work must never be classified as Office OT');
        $this->assertEquals(0.0, $res5to7['night_hours']);
        $this->assertEquals(0, $res5to7['night_days']);
        $this->assertEquals(2.0, $res5to7['remote_hours']);

        // Home 7 PM - 10 PM
        $home7to10Start = $date->copy()->setTime(19, 0, 0);
        $home7to10End = $date->copy()->setTime(22, 0, 0);
        $res7to10 = $this->classifier->classifyInterval($date, $home7to10Start, $home7to10End, 'remote', $this->dayShift);

        $this->assertEquals(0.0, $res7to10['regular_hours']);
        $this->assertEquals(0.0, $res7to10['overtime_hours']);
        $this->assertEquals(0.0, $res7to10['night_hours'], 'Night Work is strictly location-based for Office only');
        $this->assertEquals(0, $res7to10['night_days']);
        $this->assertEquals(3.0, $res7to10['remote_hours']);
    }

    /**
     * Invariant check: Zero Double Counting
     * Productive total_hours must equal regular_hours + overtime_hours + remote_hours.
     * Night work hours must be 0.
     */
    public function test_zero_double_counting_invariant(): void
    {
        $date = Carbon::parse('2026-10-15');
        $start = $date->copy()->setTime(9, 15, 0);
        $end = $date->copy()->setTime(22, 45, 0);

        $resOffice = $this->classifier->classifyInterval($date, $start, $end, 'office', $this->dayShift, null, true);
        $sumOffice = $resOffice['regular_hours'] + $resOffice['overtime_hours'] + $resOffice['remote_hours'];
        $this->assertEquals($sumOffice, $resOffice['total_hours']);
        $this->assertEquals(0.0, $resOffice['night_hours']);
        $this->assertEquals(1, $resOffice['night_days']);

        $resRemote = $this->classifier->classifyInterval($date, $start, $end, 'remote', $this->dayShift, null, true);
        $sumRemote = $resRemote['regular_hours'] + $resRemote['overtime_hours'] + $resRemote['remote_hours'];
        $this->assertEquals($sumRemote, $resRemote['total_hours']);
        $this->assertEquals(0.0, $resRemote['night_hours']);
        $this->assertEquals(0, $resRemote['night_days']);
    }

    /**
     * Example 1: Employee works at the office from 9:00 AM to 9:00 PM.
     * - Regular Office Work: 8 hours
     * - OT: 4 hours (5:00 PM–9:00 PM)
     * - Night Work: 1 day (when manually confirmed)
     * - Night Work Hours: Not calculated
     */
    public function test_example_1_works_office_9am_to_9pm(): void
    {
        $date = Carbon::parse('2026-10-15');
        $checkIn = $date->copy()->setTime(9, 0, 0);
        $checkOut = $date->copy()->setTime(21, 0, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift, null, true);

        $this->assertEquals(8.0, $res['regular_hours']);
        $this->assertEquals(4.0, $res['overtime_hours']);
        $this->assertEquals(1, $res['night_days']);
        $this->assertEquals(0.0, $res['night_hours']);
        $this->assertEquals(12.0, $res['total_hours']);
    }

    /**
     * Example 2: Employee works at the office from 9:00 AM to 11:00 PM.
     * - Regular Office Work: 8 hours
     * - OT: 6 hours (5:00 PM–11:00 PM)
     * - Night Work: 1 day (when manually confirmed)
     */
    public function test_example_2_works_office_9am_to_11pm_includes_full_overtime_and_night_day(): void
    {
        $date = Carbon::parse('2026-10-15');
        $checkIn = $date->copy()->setTime(9, 0, 0);
        $checkOut = $date->copy()->setTime(23, 0, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift, null, true);

        $this->assertEquals(8.0, $res['regular_hours']);
        $this->assertEquals(6.0, $res['overtime_hours'], 'Full 5:00 PM - 11:00 PM overtime must be credited');
        $this->assertEquals(1, $res['night_days']);
        $this->assertEquals(0.0, $res['night_hours']);
        $this->assertEquals(14.0, $res['total_hours']);
    }

    /**
     * User Reported Case: 8:58 AM to 11:02 PM
     * - Regular Office Work: 8.00 hours (9:00 AM - 5:00 PM)
     * - Overtime: 6.03 hours (5:00 PM - 11:02 PM, 362 minutes)
     * - Night Work: 1 day (when manually confirmed)
     */
    public function test_user_case_8_58_am_to_11_02_pm(): void
    {
        $date = Carbon::parse('2026-11-30');
        $checkIn = $date->copy()->setTime(8, 58, 0);
        $checkOut = $date->copy()->setTime(23, 2, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift, null, true);

        $this->assertEquals(8.0, $res['regular_hours']);
        $this->assertEquals(6.03, $res['overtime_hours']);
        $this->assertEquals(1, $res['night_days']);
        $this->assertEquals(0.0, $res['night_hours']);
        $this->assertEquals(14.03, $res['total_hours']);
    }

    /**
     * Example 3: Employee works at the office from 7:30 PM to 10:00 PM.
     * - OT: 0 hours for this interval
     * - Night Work: 1 day (when manually confirmed)
     * - Night Work Hours: Not calculated
     */
    public function test_example_3_works_office_730pm_to_10pm(): void
    {
        $date = Carbon::parse('2026-10-15');
        $checkIn = $date->copy()->setTime(19, 30, 0);
        $checkOut = $date->copy()->setTime(22, 0, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'office', $this->dayShift, null, true);

        $this->assertEquals(0.0, $res['regular_hours']);
        $this->assertEquals(0.0, $res['overtime_hours'], 'OT must be 0 hours for 7:30 PM - 10:00 PM interval');
        $this->assertEquals(1, $res['night_days']);
        $this->assertEquals(0.0, $res['night_hours']);
        $this->assertEquals(0.0, $res['total_hours']);
    }

    /**
     * Section 5: Remote Work Rule
     * Work performed from home after 5:00 PM must be classified as Remote Work, not OT or Night Work.
     * Example: An employee works from home from 7:00 PM to 10:00 PM.
     * - Remote Work: 3 hours
     * - Night Work: 0 days
     * - OT: 0 hours
     */
    public function test_section_5_remote_work_home_7pm_to_10pm(): void
    {
        $date = Carbon::parse('2026-10-15');
        $checkIn = $date->copy()->setTime(19, 0, 0);
        $checkOut = $date->copy()->setTime(22, 0, 0);

        $res = $this->classifier->classifyInterval($date, $checkIn, $checkOut, 'remote', $this->dayShift);

        $this->assertEquals(3.0, $res['remote_hours']);
        $this->assertEquals(0, $res['night_days']);
        $this->assertEquals(0.0, $res['overtime_hours']);
        $this->assertEquals(0.0, $res['regular_hours']);
        $this->assertEquals(0.0, $res['night_hours']);
    }
}
