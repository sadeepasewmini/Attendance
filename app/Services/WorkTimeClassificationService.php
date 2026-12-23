<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class WorkTimeClassificationService
{
    public const DEFAULT_START_TIME = '09:00:00';

    public const DEFAULT_REGULAR_END_TIME = '17:00:00';

    public const DEFAULT_OT_END_TIME = '19:00:00';

    public const DEFAULT_TIMEZONE = 'Asia/Colombo';

    /**
     * Single centralized work-type classifier for ExtraWork / WFH records.
     *
     * Rules (Asia/Colombo, normal office hours Mon-Fri 09:00-17:00):
     * - WFH (remote_work): Weekday, Home/Remote, within 09:00-17:00.
     * - EMR (early_morning_remote): Weekday, Home/Remote, strictly before 09:00.
     * - AHR (after_hours_remote): Weekday, Home/Remote, after 17:00 or crossing midnight.
     * - WR  (weekend_remote): Saturday/Sunday, Home/Remote, any approved work.
     * - EMO (early_morning_office): Weekday, Office, strictly before 09:00.
     * - OT  (overtime): Weekday, Office, after 17:00 or crossing midnight.
     * - WO  (weekend_office): Saturday/Sunday, Office, any approved work.
     * - NIGHT (night_work): Only when explicitly authorized as night_work at Office.
     *
     * @return array{
     *     work_type: string,
     *     code: string,
     *     label: string,
     *     work_location: string,
     *     day_type: string,
     *     day_type_label: string,
     *     start_date: string,
     *     end_date: string,
     *     crosses_midnight: bool,
     *     duration_hours: float,
     *     duration_minutes: int,
     *     duration_formatted: string,
     *     is_weekend: bool,
     *     is_full_day_wfh: bool,
     *     is_additional_work: bool,
     *     requires_reason: bool,
     *     mismatch_reason: ?string
     * }
     */
    public function classifyExtraWorkInterval(
        Carbon|string $workDate,
        ?string $workLocation,
        ?string $startTime,
        ?string $endTime,
        ?string $requestedWorkType = null,
        ?string $requestedDayType = null,
    ): array {
        $tz = self::DEFAULT_TIMEZONE;
        $dateStr = $workDate instanceof Carbon
            ? $workDate->copy()->setTimezone($tz)->toDateString()
            : Carbon::parse($workDate, $tz)->toDateString();

        $dateObj = Carbon::parse($dateStr, $tz)->startOfDay();
        $isWeekend = $dateObj->isWeekend();

        $loc = strtolower(trim((string) ($workLocation ?? 'office')));
        if (! in_array($loc, ['remote', 'office', 'office_remote'], true)) {
            $loc = in_array($requestedWorkType, ['remote_work', 'after_hours_remote', 'weekend_remote'], true)
                ? 'remote'
                : 'office';
        }
        $isRemote = $loc === 'remote';
        $isOffice = $loc === 'office';
        $isHybridLoc = $loc === 'office_remote';

        $cleanStart = $startTime ? substr(trim($startTime), 0, 5) : '09:00';
        $cleanEnd = $endTime ? substr(trim($endTime), 0, 5) : '17:00';

        $startDt = Carbon::parse("{$dateStr} {$cleanStart}:00", $tz);
        $endDt = Carbon::parse("{$dateStr} {$cleanEnd}:00", $tz);
        $crossesMidnight = false;

        if ($endDt->lessThanOrEqualTo($startDt)) {
            $endDt->addDay();
            $crossesMidnight = true;
        }

        $durationMinutes = (int) $startDt->diffInMinutes($endDt);
        $durationHours = round($durationMinutes / 60, 2);
        $hrs = intdiv($durationMinutes, 60);
        $mins = $durationMinutes % 60;
        $durationFormatted = sprintf('%dh %02dm', $hrs, $mins);

        $officeStart = $dateObj->copy()->setTime(9, 0, 0);
        $officeEnd = $dateObj->copy()->setTime(17, 0, 0);
        $withinNormalHours = ! $crossesMidnight
            && $startDt->greaterThanOrEqualTo($officeStart)
            && $endDt->lessThanOrEqualTo($officeEnd);
        $isExactFullDay = $withinNormalHours
            && $startDt->equalTo($officeStart)
            && $endDt->equalTo($officeEnd)
            && $durationMinutes === 480;

        $mismatchReason = null;

        // Explicit Night Work authorization is preserved (Office only, never auto-classified)
        if ($requestedWorkType === 'night_work' && ! $isRemote) {
            return [
                'work_type' => 'night_work',
                'code' => 'NIGHT',
                'label' => 'Night Work (NIGHT)',
                'work_location' => 'office',
                'day_type' => 'extra',
                'day_type_label' => $crossesMidnight ? 'Overnight Shift' : 'Night Work',
                'start_date' => $dateStr,
                'end_date' => $endDt->toDateString(),
                'crosses_midnight' => $crossesMidnight,
                'duration_hours' => $durationHours,
                'duration_minutes' => $durationMinutes,
                'duration_formatted' => $durationFormatted,
                'is_weekend' => $isWeekend,
                'is_full_day_wfh' => false,
                'is_additional_work' => true,
                'requires_reason' => true,
                'mismatch_reason' => null,
            ];
        }

        // Weekend (Saturday / Sunday): strictly WR (remote) or WO (office)
        if ($isWeekend) {
            $resolvedType = $isOffice ? 'weekend_office' : 'weekend_remote';
            $resolvedLoc = $isOffice ? 'office' : 'remote';
            $resolvedCode = $isOffice ? 'WO' : 'WR';
            $resolvedLabel = $isOffice ? 'Weekend Office (WO)' : 'Weekend Remote (WR)';
            if ($requestedWorkType && $requestedWorkType !== $resolvedType) {
                $mismatchReason = "Weekend date ({$dateObj->format('D')}) with {$resolvedLoc} location must be classified as {$resolvedCode}.";
            }

            return [
                'work_type' => $resolvedType,
                'code' => $resolvedCode,
                'label' => $resolvedLabel,
                'work_location' => $resolvedLoc,
                'day_type' => 'weekend',
                'day_type_label' => $crossesMidnight ? 'Weekend Overnight' : 'Weekend Work',
                'start_date' => $dateStr,
                'end_date' => $endDt->toDateString(),
                'crosses_midnight' => $crossesMidnight,
                'duration_hours' => $durationHours,
                'duration_minutes' => $durationMinutes,
                'duration_formatted' => $durationFormatted,
                'is_weekend' => true,
                'is_full_day_wfh' => false,
                'is_additional_work' => true,
                'requires_reason' => true,
                'mismatch_reason' => $mismatchReason,
            ];
        }

        // Weekday outside normal office hours (09:00-17:00) or crossing midnight
        if (! $withinNormalHours) {
            // Early-Morning Work: strictly before 09:00 AM on a weekday (same day, not crossing midnight)
            if (! $crossesMidnight && $startDt->lessThan($officeStart) && $endDt->lessThanOrEqualTo($officeStart)) {
                if ($isOffice) {
                    if ($requestedWorkType && $requestedWorkType !== 'early_morning_office') {
                        $mismatchReason = 'Weekday office work before 09:00 AM must be classified as EMO.';
                    }

                    return [
                        'work_type' => 'early_morning_office',
                        'code' => 'EMO',
                        'label' => 'Early-Morning Office (EMO)',
                        'work_location' => 'office',
                        'day_type' => 'early_morning',
                        'day_type_label' => 'Early-Morning Office',
                        'start_date' => $dateStr,
                        'end_date' => $endDt->toDateString(),
                        'crosses_midnight' => false,
                        'duration_hours' => $durationHours,
                        'duration_minutes' => $durationMinutes,
                        'duration_formatted' => $durationFormatted,
                        'is_weekend' => false,
                        'is_full_day_wfh' => false,
                        'is_additional_work' => true,
                        'requires_reason' => true,
                        'mismatch_reason' => $mismatchReason,
                    ];
                }

                if ($requestedWorkType && $requestedWorkType !== 'early_morning_remote') {
                    $mismatchReason = 'Weekday remote work before 09:00 AM must be classified as EMR, not AHR or WFH.';
                }

                return [
                    'work_type' => 'early_morning_remote',
                    'code' => 'EMR',
                    'label' => 'Early-Morning Remote (EMR)',
                    'work_location' => 'remote',
                    'day_type' => 'early_morning',
                    'day_type_label' => 'Early-Morning Remote',
                    'start_date' => $dateStr,
                    'end_date' => $endDt->toDateString(),
                    'crosses_midnight' => false,
                    'duration_hours' => $durationHours,
                    'duration_minutes' => $durationMinutes,
                    'duration_formatted' => $durationFormatted,
                    'is_weekend' => false,
                    'is_full_day_wfh' => false,
                    'is_additional_work' => true,
                    'requires_reason' => true,
                    'mismatch_reason' => $mismatchReason,
                ];
            }

            if ($isOffice) {
                if ($requestedWorkType && ! in_array($requestedWorkType, ['overtime', 'after_hours_office'], true)) {
                    $mismatchReason = 'Weekday office work outside 09:00 AM–05:00 PM must be classified as OT.';
                }

                return [
                    'work_type' => 'overtime',
                    'code' => 'OT',
                    'label' => 'Overtime (OT)',
                    'work_location' => 'office',
                    'day_type' => 'after_hours',
                    'day_type_label' => $crossesMidnight ? 'Overnight OT' : 'After-Hours',
                    'start_date' => $dateStr,
                    'end_date' => $endDt->toDateString(),
                    'crosses_midnight' => $crossesMidnight,
                    'duration_hours' => $durationHours,
                    'duration_minutes' => $durationMinutes,
                    'duration_formatted' => $durationFormatted,
                    'is_weekend' => false,
                    'is_full_day_wfh' => false,
                    'is_additional_work' => true,
                    'requires_reason' => true,
                    'mismatch_reason' => $mismatchReason,
                ];
            }

            if ($requestedWorkType && $requestedWorkType !== 'after_hours_remote') {
                $mismatchReason = 'Weekday remote work outside 09:00 AM–05:00 PM must be classified as AHR, not WFH.';
            }

            return [
                'work_type' => 'after_hours_remote',
                'code' => 'AHR',
                'label' => 'After-Hours Remote (AHR)',
                'work_location' => 'remote',
                'day_type' => 'after_hours',
                'day_type_label' => $crossesMidnight ? 'Overnight Remote' : 'After-Hours',
                'start_date' => $dateStr,
                'end_date' => $endDt->toDateString(),
                'crosses_midnight' => $crossesMidnight,
                'duration_hours' => $durationHours,
                'duration_minutes' => $durationMinutes,
                'duration_formatted' => $durationFormatted,
                'is_weekend' => false,
                'is_full_day_wfh' => false,
                'is_additional_work' => true,
                'requires_reason' => true,
                'mismatch_reason' => $mismatchReason,
            ];
        }

        // Weekday within normal office hours (09:00-17:00)
        if ($isOffice) {
            if ($requestedWorkType === 'overtime' || $requestedWorkType === 'after_hours_office') {
                return [
                    'work_type' => 'overtime',
                    'code' => 'OT',
                    'label' => 'Overtime (OT)',
                    'work_location' => 'office',
                    'day_type' => 'after_hours',
                    'day_type_label' => 'Office OT',
                    'start_date' => $dateStr,
                    'end_date' => $endDt->toDateString(),
                    'crosses_midnight' => false,
                    'duration_hours' => $durationHours,
                    'duration_minutes' => $durationMinutes,
                    'duration_formatted' => $durationFormatted,
                    'is_weekend' => false,
                    'is_full_day_wfh' => false,
                    'is_additional_work' => true,
                    'requires_reason' => true,
                    'mismatch_reason' => null,
                ];
            }

            return [
                'work_type' => 'overtime',
                'code' => 'OT',
                'label' => 'Overtime (OT)',
                'work_location' => 'office',
                'day_type' => 'extra',
                'day_type_label' => 'Partial Shift',
                'start_date' => $dateStr,
                'end_date' => $endDt->toDateString(),
                'crosses_midnight' => false,
                'duration_hours' => $durationHours,
                'duration_minutes' => $durationMinutes,
                'duration_formatted' => $durationFormatted,
                'is_weekend' => false,
                'is_full_day_wfh' => false,
                'is_additional_work' => true,
                'requires_reason' => true,
                'mismatch_reason' => 'Weekday office location cannot be classified as WFH.',
            ];
        }

        // Weekday remote / hybrid inside 09:00-17:00
        if ($isHybridLoc || $requestedWorkType === 'hybrid' || $requestedDayType === 'hybrid') {
            return [
                'work_type' => 'hybrid',
                'code' => 'HYB',
                'label' => 'Hybrid Work (HYB)',
                'work_location' => 'office_remote',
                'day_type' => 'hybrid',
                'day_type_label' => $isExactFullDay ? 'Full Day' : ($durationMinutes >= 240 ? 'Half Day' : 'Partial Shift'),
                'start_date' => $dateStr,
                'end_date' => $endDt->toDateString(),
                'crosses_midnight' => false,
                'duration_hours' => $durationHours,
                'duration_minutes' => $durationMinutes,
                'duration_formatted' => $durationFormatted,
                'is_weekend' => false,
                'is_full_day_wfh' => false,
                'is_additional_work' => false,
                'requires_reason' => false,
                'mismatch_reason' => null,
            ];
        }

        // Standard Weekday WFH (within 09:00-17:00, Home/Remote)
        $wfhDayType = $isExactFullDay ? 'full_day' : ($durationMinutes >= 240 && $durationMinutes <= 300 ? 'half_day' : 'partial');
        $wfhDayLabel = match ($wfhDayType) {
            'full_day' => 'Full Day',
            'half_day' => 'Half Day',
            default => 'Partial Shift',
        };

        if ($requestedWorkType && $requestedWorkType !== 'remote_work') {
            $mismatchReason = 'Weekday remote work within 09:00 AM–05:00 PM is normal WFH.';
        }

        return [
            'work_type' => 'remote_work',
            'code' => 'WFH',
            'label' => 'WFH',
            'work_location' => 'remote',
            'day_type' => $wfhDayType,
            'day_type_label' => $wfhDayLabel,
            'start_date' => $dateStr,
            'end_date' => $endDt->toDateString(),
            'crosses_midnight' => false,
            'duration_hours' => $durationHours,
            'duration_minutes' => $durationMinutes,
            'duration_formatted' => $durationFormatted,
            'is_weekend' => false,
            'is_full_day_wfh' => $isExactFullDay,
            'is_additional_work' => false,
            'requires_reason' => ! $isExactFullDay,
            'mismatch_reason' => $mismatchReason,
        ];
    }

    /**
     * Classify an interval into strictly distinct work categories without double-counting.
     *
     * Rules:
     * 1. Regular Office Work: 9:00 AM -> 5:00 PM (Office only)
     * 2. Office Overtime: 5:00 PM -> 7:00 PM (Office only)
     * 3. Office Night Work: 7:00 PM onwards (Office only)
     * 4. Remote Work: Work performed with location = 'remote' (never mixed with office/OT/night)
     *
     * @return array{
     *     regular_hours: float,
     *     overtime_hours: float,
     *     night_hours: float,
     *     night_days: int,
     *     is_night_day: bool,
     *     remote_hours: float,
     *     total_hours: float,
     *     late_minutes: int,
     *     early_departure_minutes: int,
     *     status: string
     * }
     */
    public function classifyInterval(
        Carbon|string $date,
        ?Carbon $checkIn,
        ?Carbon $checkOut,
        string $workLocation = 'office',
        ?Shift $shift = null,
        ?int $breakDuration = null,
        bool $isNightShiftManual = false
    ): array {
        $dateObj = is_string($date) ? Carbon::parse($date) : $date->copy();

        if (! $checkIn) {
            return [
                'regular_hours' => 0.00,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'night_days' => 0,
                'is_night_day' => false,
                'remote_hours' => 0.00,
                'total_hours' => 0.00,
                'late_minutes' => 0,
                'early_departure_minutes' => 0,
                'status' => 'absent',
            ];
        }

        // Determine shift boundaries
        $isNightShift = $shift && $shift->type === 'night';
        $shiftStartTime = $shift ? $shift->start_time : self::DEFAULT_START_TIME;
        $shiftEndTime = $shift ? $shift->end_time : self::DEFAULT_REGULAR_END_TIME;

        $windowStart = $dateObj->copy()->setTimeFromTimeString($shiftStartTime);
        $regularWindowEnd = $dateObj->copy()->setTimeFromTimeString($shiftEndTime);

        if ($shift && $shift->crossesMidnight()) {
            $regularWindowEnd->addDay();
        }

        // Standard office milestones for Day Shift
        $otWindowEnd = $dateObj->copy()->setTimeFromTimeString(self::DEFAULT_OT_END_TIME);
        if ($otWindowEnd->lessThan($regularWindowEnd) && ! $isNightShift) {
            $otWindowEnd = $regularWindowEnd->copy()->addHours(2);
        }

        // Calculate late minutes
        $lateMinutes = 0;
        $status = 'present';
        $graceMinutes = $shift ? ($shift->grace_period ?? 0) : 0;
        $graceThreshold = $windowStart->copy()->addMinutes($graceMinutes);

        if ($checkIn->greaterThan($windowStart)) {
            $lateMinutes = (int) abs($checkIn->diffInMinutes($windowStart));
            if ($checkIn->greaterThan($graceThreshold)) {
                $status = 'late';
            }
        }

        if (! $checkOut) {
            return [
                'regular_hours' => 0.00,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'night_days' => 0,
                'is_night_day' => false,
                'remote_hours' => 0.00,
                'total_hours' => 0.00,
                'late_minutes' => $lateMinutes,
                'early_departure_minutes' => 0,
                'status' => $status,
            ];
        }

        // Prevent clock skew where checkout is before checkin
        if ($checkOut->lessThan($checkIn)) {
            $checkOut = $checkIn->copy()->addMinute();
        }

        // Calculate early departure from scheduled shift end
        $earlyDepartureMinutes = 0;
        if ($checkOut->lessThan($regularWindowEnd)) {
            $earlyDepartureMinutes = (int) abs($regularWindowEnd->diffInMinutes($checkOut));
        }

        $isRemote = strtolower($workLocation) === 'remote';

        if ($isRemote) {
            // REMOTE WORK: Entire duration is classified as Remote Work (Night work is Office only)
            $remoteMinutes = max(0, $checkIn->diffInMinutes($checkOut));
            $remoteHours = round($remoteMinutes / 60, 2);

            return [
                'regular_hours' => 0.00,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'night_days' => 0,
                'is_night_day' => false,
                'remote_hours' => $remoteHours,
                'total_hours' => $remoteHours,
                'late_minutes' => $lateMinutes,
                'early_departure_minutes' => $earlyDepartureMinutes,
                'status' => $status,
            ];
        }

        // OFFICE WORK CLASSIFICATION
        // Standard company rules:
        // 1. Regular Office Work: 9:00 AM -> 5:00 PM (Office only)
        // 2. Office Overtime (OT): Work performed after regular shift window (5:00 PM onwards) until checkout
        // 3. Office Night Work: Work performed after 7:00 PM (Calculated in Days only: 1 Night Day, night_hours = 0.00)
        if ($isNightShift) {
            $regWindowStart = $windowStart;
            $regWindowEnd = $regularWindowEnd;
            $otWindowStart = $regularWindowEnd;
            $nightWindowStart = $windowStart;
        } else {
            $regWindowStart = $dateObj->copy()->setTime(9, 0, 0);
            $regWindowEnd = $dateObj->copy()->setTime(17, 0, 0);
            $otWindowStart = $dateObj->copy()->setTime(17, 0, 0);
            $nightWindowStart = $dateObj->copy()->setTime(19, 0, 0);
        }

        // Period 1 & 2: Regular Office Window & Office Overtime (Option B — 8-Hour Threshold Rule)
        // Under Option B:
        // - Overtime only begins after the employee completes 8 full working hours (to make up for late arrival).
        // - Standard shift length is typically 8.00 hours (480 minutes).
        // - Check-in before standard shift start (e.g. 9:00 AM) is counted from 9:00 AM.
        // - If check-in is after the night window start (7:00 PM) for day shift, it is treated as a Night Work call (Night Days only).
        if (! $isNightShift && $checkIn->greaterThanOrEqualTo($nightWindowStart)) {
            $regularHours = 0.00;
            $overtimeHours = 0.00;
        } else {
            $effectiveStart = $checkIn->greaterThan($regWindowStart) ? $checkIn : $regWindowStart;
            $standardShiftMinutes = ($regWindowEnd->greaterThan($regWindowStart))
                ? $regWindowStart->diffInMinutes($regWindowEnd)
                : 480;

            $totalWorkedMinutes = ($checkOut->greaterThan($effectiveStart))
                ? $effectiveStart->diffInMinutes($checkOut)
                : 0;

            if ($totalWorkedMinutes > $standardShiftMinutes) {
                $regMins = $standardShiftMinutes;
                $otMins = $totalWorkedMinutes - $standardShiftMinutes;
            } else {
                $regMins = $totalWorkedMinutes;
                $otMins = 0;
            }

            $regularHours = round($regMins / 60, 2);
            $overtimeHours = round($otMins / 60, 2);
        }

        // Period 3: Office Night Work
        // Night Work is strictly an explicitly authorized, manually confirmed classification.
        // It must NEVER be automatically registered based on working hours, checkout times (even 11:30 PM, 12:00 AM, or later).
        // It is registered ONLY when an Admin or Super Admin manually activates the Night button.
        $nightDays = ($isNightShiftManual && ! $isRemote) ? 1 : 0;
        $isNightWork = $nightDays > 0;
        $nightHours = 0.00;

        // Half day check (if worked less than half standard shift e.g. 4 hours)
        if ($regularHours > 0 && $regularHours < 4.00 && $checkOut->lessThan($regWindowEnd)) {
            $status = 'half_day';
        }

        // Productive total hours = regular office work + overtime (Night Work is in days, never hours)
        $totalHours = round($regularHours + $overtimeHours, 2);

        return [
            'regular_hours' => $regularHours,
            'overtime_hours' => $overtimeHours,
            'night_hours' => 0.00,
            'night_days' => $nightDays,
            'is_night_day' => (bool) $nightDays,
            'remote_hours' => 0.00,
            'total_hours' => $totalHours,
            'late_minutes' => $lateMinutes,
            'early_departure_minutes' => $earlyDepartureMinutes,
            'status' => $status,
        ];
    }

    /**
     * Compute comprehensive Work Summary for an employee across an arbitrary date range.
     *
     * @param  array{
     *     holiday_map?: array<string, mixed>,
     *     attendances?: Collection,
     *     extra_works?: Collection,
     *     manual_overtimes?: Collection,
     *     leave_requests?: Collection
     * }|null  $preloaded
     */
    public function getSummaryForEmployeeDateRange(Employee $employee, Carbon $startDate, Carbon $endDate, ?array $preloaded = null): array
    {
        $startDate = $startDate->copy()->startOfDay();
        $endDate = $endDate->copy()->endOfDay();
        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();
        $parsedDate = $endDate->copy()->startOfMonth();
        $monthStr = $endDate->format('Y-m');

        // Calculate working days, weekend days & scheduled off days (excluding active holidays)
        $workingDaysCount = 0;
        $weekendDaysCount = 0;
        $holidayMap = $preloaded['holiday_map'] ?? Holiday::getActiveHolidayMapInRange($startStr, $endStr);
        $holidayDateStrings = array_keys($holidayMap);
        $holidayDaysCount = 0;
        $holidayWeekdaysCount = 0;

        $cur = $startDate->copy()->startOfDay();
        $endDay = $endDate->copy()->startOfDay();
        $scheduledOffDaysCount = 0;
        while ($cur->lte($endDay)) {
            $dStr = $cur->toDateString();
            $isHolidayDate = in_array($dStr, $holidayDateStrings, true);
            if ($isHolidayDate) {
                $holidayDaysCount++;
            }
            if ($cur->isWeekend() || $isHolidayDate) {
                $scheduledOffDaysCount++;
                if ($cur->isWeekend()) {
                    $weekendDaysCount++;
                } elseif ($isHolidayDate) {
                    $holidayWeekdaysCount++;
                }
            } else {
                $workingDaysCount++;
            }
            $cur->addDay();
        }

        $shift = $employee->shift;
        $expectedDailyHours = $shift ? (float) $shift->expected_work_hours : 8.0;
        if ($expectedDailyHours <= 0) {
            $expectedDailyHours = 8.0;
        }
        $expectedHours = round($workingDaysCount * $expectedDailyHours, 1);

        // Query attendance records for this period (use batch-preloaded collections when available)
        $attendances = isset($preloaded['attendances'])
            ? ($preloaded['attendances']->get($employee->id) ?? collect())
            : Attendance::with(['shift', 'lateReasonRecordedByUser', 'lateReviewedByUser'])
                ->where('employee_id', $employee->id)
                ->whereBetween('attendance_date', [$startStr, $endStr])
                ->orderBy('attendance_date', 'asc')
                ->get();

        // Query extra works for this period
        $extraWorks = isset($preloaded['extra_works'])
            ? ($preloaded['extra_works']->get($employee->id) ?? collect())
            : ExtraWork::where('employee_id', $employee->id)
                ->whereBetween('work_date', [$startStr, $endStr])
                ->orderBy('work_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->get();

        // Query approved manual overtime records without attendance_id to avoid missing manual approvals
        $manualOvertimes = isset($preloaded['manual_overtimes'])
            ? ($preloaded['manual_overtimes']->get($employee->id) ?? collect())
            : Overtime::where('employee_id', $employee->id)
                ->whereNull('attendance_id')
                ->where('status', 'approved')
                ->whereBetween('date', [$startStr, $endStr])
                ->get();

        // Query approved leave requests
        if (isset($preloaded['leave_requests'])) {
            $leaveRequests = $preloaded['leave_requests']->get($employee->id) ?? collect();
        } else {
            $leaveRequests = LeaveRequest::where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->where(function ($q) use ($startStr, $endStr) {
                    $q->whereBetween('start_date', [$startStr, $endStr])
                        ->orWhereBetween('end_date', [$startStr, $endStr])
                        ->orWhere(function ($sub) use ($startStr, $endStr) {
                            $sub->where('start_date', '<=', $startStr)
                                ->where('end_date', '>=', $endStr);
                        });
                })
                ->get();
        }

        // Scheduled Days Worked (regular attendance on scheduled working days only)
        $scheduledAttendances = $attendances->filter(function ($a) use ($holidayDateStrings) {
            $d = Carbon::parse($a->attendance_date);

            return ! $d->isWeekend() && ! in_array($d->toDateString(), $holidayDateStrings);
        });

        $daysWorked = $scheduledAttendances->filter(function ($a) {
            return in_array($a->status, ['present', 'late', 'half_day']) || ! is_null($a->check_in) || (float) $a->regular_hours > 0 || (float) $a->working_hours > 0;
        })->count();

        $daysPresent = $scheduledAttendances->where('status', 'present')->count();
        $daysLate = $scheduledAttendances->where('status', 'late')->count();
        $daysHalfDay = $scheduledAttendances->where('status', 'half_day')->count();
        $approvedWfhDates = $extraWorks->where('status', 'approved')
            ->filter(fn ($ew) => in_array($ew->work_type, ['remote_work', 'hybrid'], true))
            ->map(fn ($ew) => Carbon::parse($ew->work_date)->toDateString())
            ->unique()
            ->values()
            ->all();

        // Off days and approved WFH days are NEVER counted as absent days
        $daysAbsent = $scheduledAttendances->where('status', 'absent')
            ->reject(fn ($a) => in_array(Carbon::parse($a->attendance_date)->toDateString(), $approvedWfhDates, true))
            ->count();
        $daysOff = $attendances->where('status', 'off_day')->count();

        $attLeaveCount = $attendances->where('status', 'leave')->count();
        $reqLeaveDays = 0;
        $curL = $startDate->copy()->startOfDay();
        while ($curL->lte($endDay)) {
            $dStr = $curL->toDateString();
            if (! $curL->isWeekend() && ! in_array($dStr, $holidayDateStrings)) {
                $isLeaveDay = $leaveRequests->contains(function ($lr) use ($dStr) {
                    return $dStr >= Carbon::parse($lr->start_date)->toDateString()
                        && $dStr <= Carbon::parse($lr->end_date)->toDateString();
                });
                if ($isLeaveDay) {
                    $reqLeaveDays++;
                }
            }
            $curL->addDay();
        }
        $daysLeave = max($attLeaveCount, $reqLeaveDays);

        // Dynamically classify each attendance from timestamps and work location
        $classifiedByDate = [];
        $totalAttRegHours = 0.0;
        $totalAttOtHours = 0.0;
        $totalAttRemoteHours = 0.0;
        $holidayWorkedDates = [];
        $holidayWorkedHoursTotal = 0.0;

        // Off-day work tracking: map of distinct off-date strings => details
        $offDatesWorkedMap = [];

        foreach ($attendances as $att) {
            $dateKey = Carbon::parse($att->attendance_date)->toDateString();
            $attDate = Carbon::parse($att->attendance_date);
            $isOffDate = $attDate->isWeekend() || in_array($dateKey, $holidayDateStrings);
            $effectiveShift = $att->shift ?? $shift;
            $attIsNight = (bool) (
                $att->is_night_shift ||
                $att->worked_night_shift
            );

            if ($att->status === 'wfh') {
                $hasExtraWfhOnDate = in_array($dateKey, $approvedWfhDates, true);
                $remoteHoursForWfh = 0.00;
                if (! $hasExtraWfhOnDate) {
                    if ($att->check_in && $att->check_out) {
                        $c = $this->classifyInterval(
                            $att->attendance_date,
                            Carbon::parse($att->check_in),
                            Carbon::parse($att->check_out),
                            'remote',
                            $effectiveShift,
                            $att->break_duration
                        );
                        $remoteHoursForWfh = (float) ($c['remote_hours'] ?? 0.0);
                    } else {
                        $remoteHoursForWfh = 8.00;
                    }
                }
                $c = [
                    'regular_hours' => 0.00,
                    'overtime_hours' => 0.00,
                    'night_hours' => 0.00,
                    'night_days' => 0,
                    'is_night_day' => false,
                    'remote_hours' => $remoteHoursForWfh,
                    'total_hours' => $remoteHoursForWfh,
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'status' => 'wfh',
                ];
            } elseif ($att->status === 'hybrid') {
                $hybridOfficeHours = 0.00;
                if ($att->check_in && $att->check_out) {
                    $cIn = Carbon::parse($att->check_in);
                    $cOut = Carbon::parse($att->check_out);
                    if ($cOut->lessThan($cIn)) {
                        $cOut = $cIn->copy()->addMinute();
                    }
                    $netMins = max(0, (int) round($cIn->diffInMinutes($cOut)) - (int) ($att->break_duration ?? 0));
                    $hybridOfficeHours = round($netMins / 60, 2);
                } else {
                    $hybridOfficeHours = round((float) ($att->regular_hours ?? $att->working_hours ?? 0.0), 2);
                }
                $c = [
                    'regular_hours' => $hybridOfficeHours,
                    'overtime_hours' => 0.00,
                    'night_hours' => 0.00,
                    'night_days' => 0,
                    'is_night_day' => false,
                    'remote_hours' => 0.00,
                    'total_hours' => $hybridOfficeHours,
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'status' => 'hybrid',
                ];
            } elseif ($att->status === 'holiday_worked') {
                $hwHours = 0.00;
                if ($att->check_in && $att->check_out) {
                    $cIn = Carbon::parse($att->check_in);
                    $cOut = Carbon::parse($att->check_out);
                    if ($cOut->lessThan($cIn)) {
                        $cOut = $cIn->copy()->addMinute();
                    }
                    $netMins = max(0, (int) round($cIn->diffInMinutes($cOut)) - (int) ($att->break_duration ?? 0));
                    $hwHours = round($netMins / 60, 2);
                } else {
                    $hwHours = round((float) ($att->working_hours ?? 0.0), 2);
                }
                if (! isset($holidayWorkedDates[$dateKey])) {
                    $holidayWorkedDates[$dateKey] = true;
                    $holidayWorkedHoursTotal = round($holidayWorkedHoursTotal + $hwHours, 2);
                }
                $c = [
                    'regular_hours' => 0.00,
                    'overtime_hours' => 0.00,
                    'night_hours' => 0.00,
                    'night_days' => 0,
                    'is_night_day' => false,
                    'remote_hours' => 0.00,
                    'total_hours' => $hwHours,
                    'late_minutes' => 0,
                    'early_departure_minutes' => 0,
                    'status' => 'holiday_worked',
                ];
            } elseif ($att->check_in && $att->check_out) {
                $c = $this->classifyInterval(
                    $att->attendance_date,
                    Carbon::parse($att->check_in),
                    Carbon::parse($att->check_out),
                    $att->work_location ?? 'office',
                    $effectiveShift,
                    $att->break_duration
                );
            } else {
                $c = [
                    'regular_hours' => (float) $att->regular_hours,
                    'overtime_hours' => (float) $att->overtime_hours,
                    'night_hours' => 0.00,
                    'night_days' => $attIsNight ? 1 : 0,
                    'is_night_day' => $attIsNight,
                    'remote_hours' => (float) ($att->remote_hours ?? 0.0),
                    'total_hours' => (float) $att->regular_hours,
                    'late_minutes' => (int) $att->late_minutes,
                    'early_departure_minutes' => (int) $att->early_departure_minutes,
                    'status' => $att->status,
                ];
            }

            // If attendance has worked_night_shift or is marked as night shift at office
            if ($attIsNight && ($att->work_location ?? 'office') !== 'remote') {
                $c['night_days'] = 1;
                $c['is_night_day'] = true;
            }

            $classifiedByDate[$dateKey] = $c;

            if ($isOffDate) {
                // Determine reliable work hours on this off-day
                $attWorkHours = round($c['regular_hours'] + $c['overtime_hours'] + $c['remote_hours'], 2);
                if ($attWorkHours <= 0 && ((float) $att->working_hours > 0 || (float) $att->regular_hours > 0)) {
                    $attWorkHours = round((float) $att->working_hours ?: (float) $att->regular_hours, 2);
                }
                $hasValidWork = $attWorkHours > 0 || ! is_null($att->check_in);

                if ($hasValidWork) {
                    $dedupKey = $att->shift_id
                        ? 'att_shift_'.$att->shift_id
                        : 'att_noshift_'.($att->check_in ? $att->check_in->toTimeString() : 'no_time');
                    if (! isset($offDatesWorkedMap[$dateKey]['shifts'][$dedupKey])) {
                        $offDatesWorkedMap[$dateKey]['shifts'][$dedupKey] = true;
                        $offDatesWorkedMap[$dateKey]['hours'] = round(($offDatesWorkedMap[$dateKey]['hours'] ?? 0.0) + $attWorkHours, 2);
                        $offDatesWorkedMap[$dateKey]['records'][] = $att;
                    }
                }
            } else {
                if ($att->status === 'hybrid') {
                    $totalAttRegHours += $c['regular_hours'];
                } elseif (($att->work_location ?? 'office') !== 'remote' && ! in_array($att->status, ['wfh', 'holiday_worked'], true)) {
                    $totalAttRegHours += $c['regular_hours'];
                    $totalAttOtHours += $c['overtime_hours'];
                } elseif ($att->status === 'wfh' || ($att->work_location ?? 'office') === 'remote') {
                    $totalAttRemoteHours += $c['remote_hours'];
                }
            }
        }

        // Incorporate approved ExtraWork occurring on Off Days
        foreach ($extraWorks as $ew) {
            $ewDateStr = Carbon::parse($ew->work_date)->toDateString();
            $ewDate = Carbon::parse($ew->work_date);
            $isOffDate = $ewDate->isWeekend() || in_array($ewDateStr, $holidayDateStrings);
            if ($isOffDate && $ew->status === 'approved') {
                $dedupKey = 'ew_'.$ew->id;
                if (! isset($offDatesWorkedMap[$ewDateStr]['shifts'][$dedupKey])) {
                    $offDatesWorkedMap[$ewDateStr]['shifts'][$dedupKey] = true;
                    $offDatesWorkedMap[$ewDateStr]['hours'] = round(($offDatesWorkedMap[$ewDateStr]['hours'] ?? 0.0) + (float) $ew->duration_hours, 2);
                    $offDatesWorkedMap[$ewDateStr]['records'][] = $ew;
                }
            }
        }

        // Incorporate approved manual Overtime occurring on Off Days
        foreach ($manualOvertimes as $mo) {
            $moDateStr = Carbon::parse($mo->date)->toDateString();
            $moDate = Carbon::parse($mo->date);
            $isOffDate = $moDate->isWeekend() || in_array($moDateStr, $holidayDateStrings);
            if ($isOffDate) {
                $dedupKey = 'mo_'.$mo->id;
                if (! isset($offDatesWorkedMap[$moDateStr]['shifts'][$dedupKey])) {
                    $offDatesWorkedMap[$moDateStr]['shifts'][$dedupKey] = true;
                    $offDatesWorkedMap[$moDateStr]['hours'] = round(($offDatesWorkedMap[$moDateStr]['hours'] ?? 0.0) + (float) $mo->overtime_hours, 2);
                    $offDatesWorkedMap[$moDateStr]['records'][] = $mo;
                }
            }
        }

        // Off-Day Work Totals
        $offDaysWorked = count($offDatesWorkedMap);
        $offDayWorkRecords = 0;
        $holidayDaysWorked = 0;
        foreach ($offDatesWorkedMap as $dStr => $info) {
            $offDayWorkRecords += count($info['shifts'] ?? []);
            if (isset($holidayMap[$dStr])) {
                $holidayDaysWorked++;
            }
        }
        $totalOffDayHours = round(array_sum(array_column($offDatesWorkedMap, 'hours')), 2);
        $offDayWorkPct = $scheduledOffDaysCount > 0 ? round(($offDaysWorked / $scheduledOffDaysCount) * 100, 1) : 0.0;

        // 1. Regular Office Hours (strictly 9:00 AM - 5:00 PM at Office on scheduled working days)
        $regularOfficeHours = round($totalAttRegHours, 2);
        $attendanceOtHours = round($totalAttOtHours, 2);

        // 2. Overtime Hours (Office 5:00 PM - 7:00 PM on working days from attendance + approved extra_work OT / AHO at office + manual OT)
        $approvedExtraOtHours = round((float) $extraWorks->where('status', 'approved')->whereIn('work_type', ['overtime', 'after_hours_office'])->where('work_location', '!=', 'remote')->filter(function ($ew) use ($holidayDateStrings) {
            $d = Carbon::parse($ew->work_date);

            return ! $d->isWeekend() && ! in_array($d->toDateString(), $holidayDateStrings);
        })->sum('duration_hours'), 2);

        $manualOtHours = round((float) $manualOvertimes->where('work_location', '!=', 'remote')->filter(function ($m) use ($holidayDateStrings) {
            $d = Carbon::parse($m->date);

            return ! $d->isWeekend() && ! in_array($d->toDateString(), $holidayDateStrings);
        })->sum('overtime_hours'), 2);

        $totalApprovedOtHours = round($totalAttOtHours + $approvedExtraOtHours + $manualOtHours, 2);

        // 3. Scheduled Remote Work Hours (Full-Day WFH, Half-Day WFH, Hybrid remote intervals on working days, approved)
        $approvedScheduledRemote = (float) $extraWorks->where('status', 'approved')->whereIn('work_type', ['remote_work', 'hybrid'])->filter(function ($ew) use ($holidayDateStrings) {
            $d = Carbon::parse($ew->work_date);

            return ! $d->isWeekend() && ! in_array($d->toDateString(), $holidayDateStrings);
        })->sum('duration_hours');

        $scheduledRemoteHours = round($approvedScheduledRemote + $totalAttRemoteHours, 2);

        // Separated Scheduled WFH / Hybrid Day Counts
        $approvedScheduledWfhExtras = $extraWorks->where('status', 'approved')->filter(function ($ew) use ($holidayDateStrings) {
            $d = Carbon::parse($ew->work_date);

            return ! $d->isWeekend() && ! in_array($d->toDateString(), $holidayDateStrings) && in_array($ew->work_type, ['remote_work', 'hybrid'], true);
        });

        $fullDayWfhExtraDates = $approvedScheduledWfhExtras->where('work_type', 'remote_work')->where('day_type', '!=', 'half_day')->map(fn ($ew) => Carbon::parse($ew->work_date)->toDateString());
        $halfDayWfhDates = $approvedScheduledWfhExtras->where('work_type', 'remote_work')->where('day_type', 'half_day')->map(fn ($ew) => Carbon::parse($ew->work_date)->toDateString())->unique()->values();
        $hybridExtraDates = $approvedScheduledWfhExtras->where('work_type', 'hybrid')->map(fn ($ew) => Carbon::parse($ew->work_date)->toDateString());
        $hybridAttDates = $attendances->filter(function ($a) use ($holidayDateStrings) {
            $d = Carbon::parse($a->attendance_date);

            return $a->status === 'hybrid' && ! $d->isWeekend() && ! in_array($d->toDateString(), $holidayDateStrings);
        })->map(fn ($a) => Carbon::parse($a->attendance_date)->toDateString());
        $hybridDays = collect($hybridExtraDates->all())->merge($hybridAttDates->all())->unique()->count();

        $standaloneWfhAttDates = $attendances->filter(function ($a) use ($holidayDateStrings) {
            $d = Carbon::parse($a->attendance_date);

            return $a->status === 'wfh' && ! $d->isWeekend() && ! in_array($d->toDateString(), $holidayDateStrings);
        })->map(fn ($a) => Carbon::parse($a->attendance_date)->toDateString());

        $fullDayWfhDays = collect($fullDayWfhExtraDates->all())
            ->merge($standaloneWfhAttDates->all())
            ->diff($halfDayWfhDates->all())
            ->diff(collect($hybridExtraDates->all())->merge($hybridAttDates->all())->all())
            ->unique()
            ->count();
        $halfDayWfhDays = $halfDayWfhDates->count();

        // 4. Separated Additional Work Categories (AHR, AHO, WR, WO — approved only)
        $approvedAhrExtras = $extraWorks->where('status', 'approved')->where('work_type', 'after_hours_remote');
        $ahrHours = round((float) $approvedAhrExtras->sum('duration_hours'), 2);
        $ahrDays = $approvedAhrExtras->map(fn ($ew) => Carbon::parse($ew->work_date)->toDateString())->unique()->count();

        $approvedAhoExtras = $extraWorks->where('status', 'approved')->where('work_type', 'after_hours_office');
        $ahoHours = round((float) $approvedAhoExtras->sum('duration_hours'), 2);
        $ahoDays = $approvedAhoExtras->map(fn ($ew) => Carbon::parse($ew->work_date)->toDateString())->unique()->count();

        $approvedWrExtras = $extraWorks->where('status', 'approved')->where('work_type', 'weekend_remote');
        $wrHours = round((float) $approvedWrExtras->sum('duration_hours'), 2);
        $wrDays = $approvedWrExtras->map(fn ($ew) => Carbon::parse($ew->work_date)->toDateString())->unique()->count();

        $approvedWoExtras = $extraWorks->where('status', 'approved')->where('work_type', 'weekend_office');
        $woHours = round((float) $approvedWoExtras->sum('duration_hours'), 2);
        $woDays = $approvedWoExtras->map(fn ($ew) => Carbon::parse($ew->work_date)->toDateString())->unique()->count();

        $totalAdditionalWorkHours = round($ahrHours + $approvedExtraOtHours + $totalOffDayHours, 2);

        $approvedRemoteHours = $scheduledRemoteHours;
        $remoteWorkDays = collect($approvedScheduledWfhExtras->map(fn ($ew) => Carbon::parse($ew->work_date)->toDateString())->all())
            ->merge($standaloneWfhAttDates->all())
            ->merge($hybridAttDates->all())
            ->unique()
            ->count();

        // Pending Extra Work requests (displayed separately)
        $pendingExtraOtHours = round((float) $extraWorks->where('status', 'pending')->whereIn('work_type', ['overtime', 'after_hours_office', 'weekend_office'])->sum('duration_hours'), 2);
        $pendingExtraNightHours = 0.00; // Night work hours must NOT be calculated
        $pendingRemoteHours = round((float) $extraWorks->where('status', 'pending')->whereIn('work_type', ['remote_work', 'hybrid', 'after_hours_remote', 'weekend_remote'])->sum('duration_hours'), 2);
        $totalPendingExtraHours = round((float) $extraWorks->where('status', 'pending')->sum('duration_hours'), 2);
        $totalPendingExtraCount = $extraWorks->where('status', 'pending')->count();

        // Combined Productive Hours (sum of Regular + OT + Scheduled Remote + AHR + Off-Day Work, NO double-counting)
        $grandTotalHours = round($regularOfficeHours + $totalApprovedOtHours + $scheduledRemoteHours + $ahrHours + $totalOffDayHours, 2);

        $completionPct = $workingDaysCount > 0 ? round(($daysWorked / $workingDaysCount) * 100, 1) : 0;
        $hoursPct = $expectedHours > 0 ? round(($regularOfficeHours / $expectedHours) * 100, 1) : 0;
        $grandHoursPct = $expectedHours > 0 ? round(($grandTotalHours / $expectedHours) * 100, 1) : 0;
        $punctualityRate = $daysWorked > 0 ? round(($daysPresent / $daysWorked) * 100, 1) : 0;

        // Daily records for calendar grid and detailed drawer
        $dailyRecords = [];
        $curDate = $startDate->copy()->startOfDay();
        $attByDate = $attendances->keyBy(fn ($a) => Carbon::parse($a->attendance_date)->toDateString());
        $extraByDate = $extraWorks->groupBy(fn ($ew) => Carbon::parse($ew->work_date)->toDateString());

        $totalNightDays = 0;

        while ($curDate->lte($endDay)) {
            $dateStr = $curDate->toDateString();
            $isWeekend = $curDate->isWeekend();
            $isOffDay = $isWeekend || in_array($dateStr, $holidayDateStrings);
            $hasOffDayWork = isset($offDatesWorkedMap[$dateStr]);
            $dayOffHours = $hasOffDayWork ? $offDatesWorkedMap[$dateStr]['hours'] : 0.00;

            $att = $attByDate->get($dateStr);
            $dayExtras = $extraByDate->get($dateStr, collect());
            $c = $classifiedByDate[$dateStr] ?? null;

            $dayRegHours = $isOffDay ? 0.00 : ($c ? $c['regular_hours'] : ($att ? (float) $att->regular_hours : 0.00));
            $dayAttOt = $isOffDay ? 0.00 : ($c ? $c['overtime_hours'] : ($att ? (float) $att->overtime_hours : 0.00));
            $dayAttRemote = $isOffDay ? 0.00 : ($c ? $c['remote_hours'] : 0.00);
            $dayApprovedExtraOt = $isOffDay ? 0.00 : (float) $dayExtras->where('status', 'approved')->whereIn('work_type', ['overtime', 'after_hours_office'])->where('work_location', '!=', 'remote')->sum('duration_hours');
            $dayApprovedRemote = $isOffDay ? 0.00 : (float) $dayExtras->where('status', 'approved')->whereIn('work_type', ['remote_work', 'hybrid'])->sum('duration_hours');
            $dayAhrHours = round((float) $dayExtras->where('status', 'approved')->where('work_type', 'after_hours_remote')->sum('duration_hours'), 2);
            $dayAhoHours = round((float) $dayExtras->where('status', 'approved')->where('work_type', 'after_hours_office')->sum('duration_hours'), 2);

            $manualDayOt = $isOffDay ? 0.00 : (float) $manualOvertimes->where('date', $dateStr)->where('work_location', '!=', 'remote')->sum('overtime_hours');

            // NIGHT WORK CALCULATION:
            // "Night Shift must be an explicitly authorized, manually confirmed attendance classification.
            // Never automatically register Night Shift based on working hours or check-in/check-out times."
            $attHasNight = false;
            if ($att && ($att->work_location ?? 'office') !== 'remote' && $att->status !== 'wfh') {
                if ($att->is_night_shift || $att->worked_night_shift) {
                    $attHasNight = true;
                }
            }

            $extraHasNight = $dayExtras->where('status', 'approved')
                ->where('work_type', 'night_work')
                ->where('work_location', '!=', 'remote')
                ->isNotEmpty();

            $manualHasNight = $manualOvertimes->where('date', $dateStr)
                ->where('work_location', '!=', 'remote')
                ->filter(fn ($m) => (float) $m->night_hours > 0)
                ->isNotEmpty();

            $isNightDay = (! $isOffDay && ($attHasNight || $extraHasNight || $manualHasNight)) ? 1 : 0;
            if ($isNightDay === 1) {
                $totalNightDays++;
            }

            $dayPendingOt = (float) $dayExtras->where('status', 'pending')->whereIn('work_type', ['overtime', 'after_hours_office', 'weekend_office'])->sum('duration_hours');
            $dayPendingRemote = (float) $dayExtras->where('status', 'pending')->whereIn('work_type', ['remote_work', 'hybrid', 'after_hours_remote', 'weekend_remote'])->sum('duration_hours');

            $dayOtHours = round($dayAttOt + $dayApprovedExtraOt + $manualDayOt, 2);
            $dayRemoteHours = round($dayAttRemote + $dayApprovedRemote, 2);
            $dayTotalHours = $isOffDay ? $dayOffHours : round($dayRegHours + $dayOtHours + $dayRemoteHours + $dayAhrHours, 2);

            $holidayObj = $holidayMap[$dateStr] ?? null;
            $isHolidayDay = $holidayObj !== null;

            if ($att && $att->status === 'holiday_worked') {
                $status = 'holiday_worked';
                $notes = ($att->notes) ? $att->notes : ($holidayObj ? "Holiday Worked: {$holidayObj->name}" : 'Holiday Worked');
            } elseif ($hasOffDayWork) {
                $status = 'off_day_work';
                $notes = ($att && $att->notes) ? $att->notes : ($isHolidayDay ? "Holiday Work: {$holidayObj->name}" : 'Off-Day Work');
            } elseif ($isOffDay) {
                if ($isWeekend) {
                    $status = 'off_day';
                    $notes = $isHolidayDay ? "Weekend & Holiday: {$holidayObj->name}" : 'Weekend Off';
                } else {
                    $status = 'holiday';
                    $notes = $holidayObj ? "Holiday: {$holidayObj->name}" : 'Holiday Off';
                }
            } elseif ($att) {
                $status = $att->status;
                $notes = $att->notes;
            } else {
                $onLeave = $leaveRequests->contains(function ($lr) use ($dateStr) {
                    return $dateStr >= Carbon::parse($lr->start_date)->toDateString()
                        && $dateStr <= Carbon::parse($lr->end_date)->toDateString();
                });
                if ($onLeave) {
                    $status = 'leave';
                    $notes = 'Approved Leave';
                } elseif ($curDate->isPast()) {
                    $status = 'absent';
                    $notes = 'Unexcused Absence';
                } else {
                    $status = 'scheduled';
                    $notes = 'Upcoming Scheduled Workday';
                }
            }

            $dailyRecords[] = [
                'day' => (string) $curDate->format('d'),
                'date' => $dateStr,
                'day_name' => $curDate->format('D'),
                'full_date' => $curDate->format('M d, Y'),
                'is_weekend' => $isWeekend,
                'is_holiday' => $isHolidayDay,
                'holiday_name' => $holidayObj?->name,
                'holiday_type' => $holidayObj?->type,
                'is_off_day' => $isOffDay,
                'is_off_day_work' => $hasOffDayWork || ($att && $att->status === 'holiday_worked'),
                'is_holiday_work' => ($hasOffDayWork && $isHolidayDay) || ($att && $att->status === 'holiday_worked'),
                'status' => $status,
                'check_in' => $att?->formatted_check_in,
                'check_out' => $att?->formatted_check_out,
                'regular_hours' => $dayRegHours,
                'working_hours' => $isOffDay ? $dayOffHours : $dayRegHours,
                'off_day_hours' => $dayOffHours,
                'overtime_hours' => $dayOtHours,
                'night_hours' => 0.00,
                'night_days' => $isNightDay,
                'is_night_day' => (bool) $isNightDay,
                'remote_hours' => $dayRemoteHours,
                'scheduled_remote_hours' => $dayRemoteHours,
                'ahr_hours' => $dayAhrHours,
                'aho_hours' => $dayAhoHours,
                'has_ahr' => $dayAhrHours > 0,
                'has_aho' => $dayAhoHours > 0,
                'total_hours' => $dayTotalHours,
                'pending_ot_hours' => $dayPendingOt,
                'pending_night_hours' => 0.00,
                'pending_remote_hours' => $dayPendingRemote,
                'attendance_id' => $att?->id,
                'late_minutes' => $att ? (int) $att->late_minutes : 0,
                'late_duration' => $att ? $att->late_duration : null,
                'late_reason' => $att?->late_reason,
                'late_reason_notes' => $att?->late_reason_notes,
                'late_reason_recorded_by' => $att?->lateReasonRecordedByUser?->name,
                'late_reason_recorded_at' => $att?->late_reason_recorded_at?->format('M d, Y h:i A'),
                'late_review_status' => $att?->late_review_status,
                'late_review_badge' => $att?->late_review_badge,
                'late_review_notes' => $att?->late_review_notes,
                'late_reviewed_by' => $att?->lateReviewedByUser?->name,
                'late_reviewed_at' => $att?->late_reviewed_at?->format('M d, Y h:i A'),
                'notes' => $notes,
                'extras' => $dayExtras,
            ];

            $curDate->addDay();
        }

        $otDays = collect($dailyRecords)->where('overtime_hours', '>', 0)->count();
        $regularOfficeDays = collect($dailyRecords)->where('regular_hours', '>', 0)->count();
        $attendancePercentage = $hoursPct;

        // Compile Late Records for this employee in this date range
        $lateRecords = $attendances->filter(function ($a) {
            return $a->status === 'late' || (int) $a->late_minutes > 0 || ! empty($a->late_reason);
        })->map(function ($a) use ($employee) {
            return [
                'attendance_id' => $a->id,
                'employee_id' => $employee->id,
                'employee_name' => $employee->full_name,
                'employee_code' => $employee->employee_id,
                'avatar_url' => $employee->avatar_url,
                'job_position' => $employee->job_position,
                'date' => Carbon::parse($a->attendance_date)->toDateString(),
                'formatted_date' => Carbon::parse($a->attendance_date)->format('M d, Y (D)'),
                'check_in' => $a->formatted_check_in,
                'late_minutes' => (int) $a->late_minutes,
                'late_duration' => $a->late_duration,
                'late_reason' => $a->late_reason,
                'late_reason_notes' => $a->late_reason_notes,
                'recorded_by' => $a->lateReasonRecordedByUser?->name,
                'recorded_at' => $a->late_reason_recorded_at?->format('M d, Y h:i A'),
                'review_status' => $a->late_review_status ?? 'pending_review',
                'review_badge' => $a->late_review_badge,
                'review_notes' => $a->late_review_notes,
                'reviewed_by' => $a->lateReviewedByUser?->name,
                'reviewed_at' => $a->late_reviewed_at?->format('M d, Y h:i A'),
                'status' => $a->status,
            ];
        })->values()->toArray();

        return [
            'employee' => $employee,
            'shift_name' => $shift ? $shift->name : 'Unassigned',
            'shift_type' => $shift ? $shift->type : 'day',
            'shift_time' => $shift ? "{$shift->formatted_start_time} - {$shift->formatted_end_time}" : '09:00 AM - 05:00 PM',
            'shift_duration' => $expectedDailyHours,
            'month' => $monthStr,
            'parsed_date' => $parsedDate,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'working_days' => $workingDaysCount,
            'weekend_days' => $weekendDaysCount,
            'total_holidays' => $holidayDaysCount,
            'holiday_weekdays' => $holidayWeekdaysCount,
            'holiday_dates' => $holidayDateStrings,
            'holiday_map' => $holidayMap,
            'expected_hours' => $expectedHours,
            'days_worked' => $daysWorked,
            'regular_office_days' => $regularOfficeDays,
            'days_present' => $daysPresent,
            'days_late' => $daysLate,
            'days_half_day' => $daysHalfDay,
            'days_absent' => $daysAbsent,
            'days_leave' => $daysLeave,
            'days_off' => $daysOff,
            'holiday_worked_days' => count($holidayWorkedDates),
            'holiday_worked_hours' => $holidayWorkedHoursTotal,
            // Off-Day Work Metrics
            'scheduled_off_days' => $scheduledOffDaysCount,
            'off_days_worked' => $offDaysWorked,
            'off_day_work_records' => $offDayWorkRecords,
            'holiday_days_worked' => $holidayDaysWorked,
            'off_day_hours' => $totalOffDayHours,
            'off_day_work_hours' => $totalOffDayHours,
            'off_day_work_percentage' => $offDayWorkPct,
            'off_day_pct' => $offDayWorkPct,
            'off_dates_worked' => array_keys($offDatesWorkedMap),
            'off_day_records' => $offDatesWorkedMap,
            // Strictly separated categories
            'regular_office_hours' => $regularOfficeHours,
            'total_hours' => $regularOfficeHours, // legacy alias for regular office work
            'office_hours' => $regularOfficeHours,
            'overtime_hours' => $totalApprovedOtHours,
            'shift_overtime' => $attendanceOtHours,
            'total_overtime' => $totalApprovedOtHours,
            'ot_days' => $otDays,
            'ot_hours' => $totalApprovedOtHours,
            'night_hours' => 0.00,
            'total_night_hours' => 0.00,
            'night_days' => $totalNightDays,
            'total_night_days' => $totalNightDays,
            'night_work_days' => $totalNightDays,
            'remote_hours' => $approvedRemoteHours,
            'remote_work_hours' => $approvedRemoteHours,
            'scheduled_remote_hours' => $scheduledRemoteHours,
            'remote_work_days' => $remoteWorkDays,
            'remote_days' => $remoteWorkDays,
            'full_day_wfh_days' => $fullDayWfhDays,
            'half_day_wfh_days' => $halfDayWfhDays,
            'hybrid_days' => $hybridDays,
            'ahr_days' => $ahrDays,
            'ahr_hours' => $ahrHours,
            'aho_days' => $ahoDays,
            'aho_hours' => $ahoHours,
            'wr_days' => $wrDays,
            'wr_hours' => $wrHours,
            'wo_days' => $woDays,
            'wo_hours' => $woHours,
            'total_additional_hours' => $totalAdditionalWorkHours,
            'extra_ot_hours' => $approvedExtraOtHours,
            'total_approved_extra_hours' => round($approvedRemoteHours + $approvedExtraOtHours + $ahrHours, 2),
            // Pending requests
            'pending_ot_hours' => $pendingExtraOtHours,
            'pending_night_hours' => 0.00,
            'pending_remote_hours' => $pendingRemoteHours,
            'pending_extra_hours' => $totalPendingExtraHours,
            'pending_extra_count' => $totalPendingExtraCount,
            // Total Productive Hours (No double counting)
            'grand_total_hours' => $grandTotalHours,
            'combined_total_hours' => $grandTotalHours,
            'completion_pct' => $completionPct,
            'hours_pct' => $hoursPct,
            'attendance_percentage' => $attendancePercentage,
            'grand_hours_pct' => $grandHoursPct,
            'punctuality_rate' => $punctualityRate,
            'total_late_minutes' => (int) $attendances->sum('late_minutes'),
            'total_records' => $attendances->count(),
            'daily_records' => $dailyRecords,
            'late_records' => $lateRecords,
            'late_records_count' => count($lateRecords),
            'attendances' => $attendances,
            'extra_works' => $extraWorks,
        ];
    }

    /**
     * Compute comprehensive Monthly Work Summary for an employee.
     */
    public function getMonthlySummaryForEmployee(Employee $employee, Carbon|string $month): array
    {
        $parsedDate = is_string($month) ? Carbon::parse($month.'-01') : $month->copy()->startOfMonth();
        $startDate = $parsedDate->copy()->startOfMonth();
        $endDate = $parsedDate->copy()->endOfMonth();

        return $this->getSummaryForEmployeeDateRange($employee, $startDate, $endDate);
    }

    /**
     * Canonical single-source calendar-day breakdown for any date range.
     * Each calendar date belongs to exactly one category:
     * weekend_days (Sat/Sun, including weekend holidays), holiday_weekdays (Mon-Fri active holidays), or working_days (other Mon-Fri).
     *
     * @return array<string, mixed>
     */
    public function buildCalendarBreakdown(Carbon $startDate, Carbon $endDate): array
    {
        $startDay = $startDate->copy()->startOfDay();
        $endDay = $endDate->copy()->startOfDay();
        if ($endDay->lt($startDay)) {
            [$startDay, $endDay] = [$endDay, $startDay];
        }

        $holidayMap = Holiday::getActiveHolidayMapInRange($startDay, $endDay);
        $holidayDateStrings = array_keys($holidayMap);

        $workingDaysCount = 0;
        $weekendDaysCount = 0;
        $holidayDaysCount = 0;
        $holidayWeekdaysCount = 0;
        $weekendHolidaysCount = 0;

        $cur = $startDay->copy();
        while ($cur->lte($endDay)) {
            $dStr = $cur->toDateString();
            $isHolidayDate = isset($holidayMap[$dStr]);
            if ($isHolidayDate) {
                $holidayDaysCount++;
            }

            if ($cur->isWeekend()) {
                $weekendDaysCount++;
                if ($isHolidayDate) {
                    $weekendHolidaysCount++;
                }
            } elseif ($isHolidayDate) {
                $holidayWeekdaysCount++;
            } else {
                $workingDaysCount++;
            }

            $cur->addDay();
        }

        $totalCalendarDays = $workingDaysCount + $weekendDaysCount + $holidayWeekdaysCount;
        $nonHolidayWeekendsCount = $weekendDaysCount - $weekendHolidaysCount;

        return [
            'start_date' => $startDay,
            'end_date' => $endDay,
            'total_calendar_days' => $totalCalendarDays,
            'working_days' => $workingDaysCount,
            'weekend_days' => $weekendDaysCount,
            'non_holiday_weekends' => $nonHolidayWeekendsCount,
            'holiday_weekdays' => $holidayWeekdaysCount,
            'off_days' => $weekendDaysCount + $holidayWeekdaysCount,
            'total_holidays' => $holidayDaysCount,
            'weekend_holidays' => $weekendHolidaysCount,
            'holiday_dates' => $holidayDateStrings,
            'holiday_map' => $holidayMap,
        ];
    }

    /**
     * Compute workforce summary for all employees across an arbitrary date range.
     */
    public function getWorkforceSummaryForDateRange(
        Carbon $startDate,
        Carbon $endDate,
        ?string $search = null,
        ?int $shiftId = null,
        ?string $rangeType = null
    ): array {
        $startDate = $startDate->copy()->startOfDay();
        $endDate = $endDate->copy()->endOfDay();
        $parsedDate = $endDate->copy()->startOfMonth();

        $calendarBreakdown = $this->buildCalendarBreakdown($startDate, $endDate);
        $holidayMap = $calendarBreakdown['holiday_map'];
        $holidayDateStrings = $calendarBreakdown['holiday_dates'];
        $workingDaysCount = $calendarBreakdown['working_days'];
        $weekendDaysCount = $calendarBreakdown['weekend_days'];
        $holidayDaysCount = $calendarBreakdown['total_holidays'];
        $holidayWeekdaysCount = $calendarBreakdown['holiday_weekdays'];
        $weekendHolidaysCount = $calendarBreakdown['weekend_holidays'];
        $nonHolidayWeekendsCount = $calendarBreakdown['non_holiday_weekends'];
        $totalCalendarDays = $calendarBreakdown['total_calendar_days'];

        $query = Employee::with(['shift', 'user'])->where('status', 'active');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }
        if ($shiftId) {
            $query->where('assigned_shift_id', $shiftId);
        }
        $employees = $query->orderBy('full_name')->get();
        $employeeIds = $employees->pluck('id')->all();

        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();

        // Batch preload all period records in 4 queries instead of 4 * N queries inside the employee loop
        $preloaded = [
            'holiday_map' => $holidayMap,
            'attendances' => empty($employeeIds) ? collect() : Attendance::with(['shift', 'lateReasonRecordedByUser', 'lateReviewedByUser'])
                ->whereIn('employee_id', $employeeIds)
                ->whereBetween('attendance_date', [$startStr, $endStr])
                ->orderBy('attendance_date', 'asc')
                ->get()
                ->groupBy('employee_id'),
            'extra_works' => empty($employeeIds) ? collect() : ExtraWork::whereIn('employee_id', $employeeIds)
                ->whereBetween('work_date', [$startStr, $endStr])
                ->orderBy('work_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->get()
                ->groupBy('employee_id'),
            'manual_overtimes' => empty($employeeIds) ? collect() : Overtime::whereIn('employee_id', $employeeIds)
                ->whereNull('attendance_id')
                ->where('status', 'approved')
                ->whereBetween('date', [$startStr, $endStr])
                ->get()
                ->groupBy('employee_id'),
            'leave_requests' => empty($employeeIds) ? collect() : LeaveRequest::whereIn('employee_id', $employeeIds)
                ->where('status', 'approved')
                ->where(function ($q) use ($startStr, $endStr) {
                    $q->whereBetween('start_date', [$startStr, $endStr])
                        ->orWhereBetween('end_date', [$startStr, $endStr])
                        ->orWhere(function ($sub) use ($startStr, $endStr) {
                            $sub->where('start_date', '<=', $startStr)
                                ->where('end_date', '>=', $endStr);
                        });
                })
                ->get()
                ->groupBy('employee_id'),
        ];

        $summary = $employees->map(function ($emp) use ($startDate, $endDate, $preloaded) {
            return $this->getSummaryForEmployeeDateRange($emp, $startDate, $endDate, $preloaded);
        });

        $totalWorkforce = $employees->count();
        $totalWorkforceExpectedHours = round($summary->sum('expected_hours'), 1);
        $totalRegularOfficeHours = round($summary->sum('regular_office_hours'), 1);
        $totalOvertimeHours = round($summary->sum('overtime_hours'), 1);
        $totalNightDaysAll = (int) $summary->sum('night_days');
        $totalRemoteHours = round($summary->sum('remote_hours'), 1);
        $grandTotalHoursAll = round($totalRegularOfficeHours + $totalOvertimeHours + $totalRemoteHours, 1);

        $totalDaysWorkedAll = $summary->sum('days_worked');
        $totalRegularOfficeDaysAll = (int) $summary->sum('regular_office_days');
        $totalOtDaysAll = (int) $summary->sum('ot_days');
        $totalRemoteDaysAll = (int) $summary->sum('remote_days');
        $totalLateDaysAll = $summary->sum('days_late');
        $totalAbsentDaysAll = $summary->sum('days_absent');
        $totalLeaveDaysAll = $summary->sum('days_leave');
        $totalPendingExtraCountAll = $summary->sum('pending_extra_count');
        $totalPendingExtraHoursAll = round($summary->sum('pending_extra_hours'), 1);

        $totalOffDaysWorkedAll = (int) $summary->sum('off_days_worked');
        $uniqueOffDaysWorked = count(array_unique($summary->flatMap(fn ($r) => $r['off_dates_worked'] ?? [])->all()));
        $employeeOffDayWorkRecords = (int) $summary->sum('off_day_work_records');
        $totalHolidayDaysWorkedAll = (int) $summary->sum('holiday_days_worked');
        $totalOffDayHoursAll = round((float) $summary->sum('off_day_hours'), 1);
        $employeesWithOffDayWork = $summary->filter(fn ($r) => ($r['off_days_worked'] ?? 0) > 0)->count();

        // Compile all late records across the workforce for the date range
        $allLateRecords = $summary->flatMap(fn ($s) => $s['late_records'] ?? [])->values()->toArray();

        $avgDaysWorked = $totalWorkforce > 0 ? round($totalDaysWorkedAll / $totalWorkforce, 1) : 0;
        $avgHoursPerEmp = $totalWorkforce > 0 ? round($totalRegularOfficeHours / $totalWorkforce, 1) : 0;

        $daysInPeriod = $totalCalendarDays;

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'range_type' => $rangeType,
            'month' => $parsedDate->format('Y-m'),
            'parsed_date' => $parsedDate,
            'parsedDate' => $parsedDate,
            'total_calendar_days' => $totalCalendarDays,
            'days_in_month' => $daysInPeriod,
            'daysInMonth' => $daysInPeriod,
            'working_days' => $workingDaysCount,
            'total_working_days_in_month' => $workingDaysCount,
            'totalWorkingDaysInMonth' => $workingDaysCount,
            'total_weekend_days_in_month' => $weekendDaysCount,
            'totalWeekendDaysInMonth' => $weekendDaysCount,
            'weekend_days' => $weekendDaysCount,
            'non_holiday_weekends' => $nonHolidayWeekendsCount,
            'off_days' => $weekendDaysCount + $holidayWeekdaysCount,
            'total_holidays' => $holidayDaysCount,
            'totalHolidays' => $holidayDaysCount,
            'weekend_holidays' => $weekendHolidaysCount,
            'holiday_weekdays' => $holidayWeekdaysCount,
            'holidayWeekdays' => $holidayWeekdaysCount,
            'holiday_dates' => $holidayDateStrings,
            'holiday_map' => $holidayMap,
            'summary' => $summary,
            'total_workforce' => $totalWorkforce,
            'totalWorkforce' => $totalWorkforce,
            'total_workforce_expected_hours' => $totalWorkforceExpectedHours,
            'totalWorkforceExpectedHours' => $totalWorkforceExpectedHours,
            'total_regular_office_hours_all' => $totalRegularOfficeHours,
            'totalRegularOfficeHoursAll' => $totalRegularOfficeHours,
            'total_regular_office_hours' => $totalRegularOfficeHours,
            'total_cumulative_hours' => $totalRegularOfficeHours,
            'totalCumulativeHours' => $totalRegularOfficeHours,
            'regular_office_hours_all' => $totalRegularOfficeHours,
            'total_overtime_all' => $totalOvertimeHours,
            'totalOvertimeAll' => $totalOvertimeHours,
            'overtime_hours_all' => $totalOvertimeHours,
            'total_night_hours_all' => 0.00,
            'totalNightHoursAll' => 0.00,
            'night_hours_all' => 0.00,
            'total_night_days_all' => $totalNightDaysAll,
            'totalNightDaysAll' => $totalNightDaysAll,
            'night_days_all' => $totalNightDaysAll,
            'total_approved_remote_hours_all' => $totalRemoteHours,
            'totalApprovedRemoteHoursAll' => $totalRemoteHours,
            'remote_hours_all' => $totalRemoteHours,
            'total_scheduled_remote_hours_all' => round($summary->sum('scheduled_remote_hours'), 2),
            'total_full_day_wfh_days_all' => (int) $summary->sum('full_day_wfh_days'),
            'total_half_day_wfh_days_all' => (int) $summary->sum('half_day_wfh_days'),
            'total_hybrid_days_all' => (int) $summary->sum('hybrid_days'),
            'total_ahr_days_all' => (int) $summary->sum('ahr_days'),
            'total_ahr_hours_all' => round($summary->sum('ahr_hours'), 2),
            'total_aho_days_all' => (int) $summary->sum('aho_days'),
            'total_aho_hours_all' => round($summary->sum('aho_hours'), 2),
            'total_wr_days_all' => (int) $summary->sum('wr_days'),
            'total_wr_hours_all' => round($summary->sum('wr_hours'), 2),
            'total_wo_days_all' => (int) $summary->sum('wo_days'),
            'total_wo_hours_all' => round($summary->sum('wo_hours'), 2),
            'total_additional_hours_all' => round($summary->sum('total_additional_hours'), 2),
            'total_approved_extra_ot_hours_all' => round($summary->sum('extra_ot_hours'), 1),
            'totalApprovedExtraOtHoursAll' => round($summary->sum('extra_ot_hours'), 1),
            'total_approved_extra_hours_all' => round($summary->sum('total_approved_extra_hours'), 1),
            'totalApprovedExtraHoursAll' => round($summary->sum('total_approved_extra_hours'), 1),
            'grand_total_hours_all' => $grandTotalHoursAll,
            'grandTotalHoursAll' => $grandTotalHoursAll,
            'total_days_worked_all' => $totalDaysWorkedAll,
            'totalDaysWorkedAll' => $totalDaysWorkedAll,
            'days_worked_all' => $totalDaysWorkedAll,
            'total_regular_office_days_all' => $totalRegularOfficeDaysAll,
            'totalRegularOfficeDaysAll' => $totalRegularOfficeDaysAll,
            'total_ot_days_all' => $totalOtDaysAll,
            'totalOtDaysAll' => $totalOtDaysAll,
            'total_remote_days_all' => $totalRemoteDaysAll,
            'totalRemoteDaysAll' => $totalRemoteDaysAll,
            'total_late_days_all' => $totalLateDaysAll,
            'totalLateDaysAll' => $totalLateDaysAll,
            'late_days_all' => $totalLateDaysAll,
            'total_absent_days_all' => $totalAbsentDaysAll,
            'totalAbsentDaysAll' => $totalAbsentDaysAll,
            'absent_days_all' => $totalAbsentDaysAll,
            'total_leave_days_all' => $totalLeaveDaysAll,
            'totalLeaveDaysAll' => $totalLeaveDaysAll,
            'leave_days_all' => $totalLeaveDaysAll,
            'total_off_days_worked_all' => $totalOffDaysWorkedAll,
            'totalOffDaysWorkedAll' => $totalOffDaysWorkedAll,
            'off_days_worked_all' => $totalOffDaysWorkedAll,
            'unique_off_days_worked' => $uniqueOffDaysWorked,
            'uniqueOffDaysWorked' => $uniqueOffDaysWorked,
            'employee_off_day_work_records' => $employeeOffDayWorkRecords,
            'employeeOffDayWorkRecords' => $employeeOffDayWorkRecords,
            'total_holiday_days_worked_all' => $totalHolidayDaysWorkedAll,
            'totalHolidayDaysWorkedAll' => $totalHolidayDaysWorkedAll,
            'total_off_day_hours_all' => $totalOffDayHoursAll,
            'totalOffDayHoursAll' => $totalOffDayHoursAll,
            'off_day_hours_all' => $totalOffDayHoursAll,
            'employees_with_off_day_work' => $employeesWithOffDayWork,
            'employeesWithOffDayWork' => $employeesWithOffDayWork,
            'total_pending_extra_count_all' => $totalPendingExtraCountAll,
            'totalPendingExtraCountAll' => $totalPendingExtraCountAll,
            'pending_extra_count_all' => $totalPendingExtraCountAll,
            'total_pending_extra_hours_all' => $totalPendingExtraHoursAll,
            'totalPendingExtraHoursAll' => $totalPendingExtraHoursAll,
            'pending_extra_hours_all' => $totalPendingExtraHoursAll,
            'avg_days_worked' => $avgDaysWorked,
            'avgDaysWorked' => $avgDaysWorked,
            'avg_hours_per_emp' => $avgHoursPerEmp,
            'avgHoursPerEmp' => $avgHoursPerEmp,
            'employees_with_extra_work' => $summary->filter(fn ($r) => ! empty($r['extra_works']) && $r['extra_works']->isNotEmpty())->count(),
            'employeesWithExtraWork' => $summary->filter(fn ($r) => ! empty($r['extra_works']) && $r['extra_works']->isNotEmpty())->count(),
            'all_late_records' => $allLateRecords,
            'allLateRecords' => $allLateRecords,
            'total_late_records' => count($allLateRecords),
            'totalLateRecords' => count($allLateRecords),
        ];
    }

    /**
     * Compute workforce monthly summary for all employees (Admin/Staff Report & Dashboards).
     */
    public function getWorkforceMonthlySummary(Carbon|string $month, ?string $search = null, ?int $shiftId = null): array
    {
        $parsedDate = is_string($month) ? Carbon::parse($month.'-01') : $month->copy()->startOfMonth();
        $startDate = $parsedDate->copy()->startOfMonth();
        $endDate = $parsedDate->copy()->endOfMonth();

        $data = $this->getWorkforceSummaryForDateRange($startDate, $endDate, $search, $shiftId, 'month');
        $data['month'] = $parsedDate->format('Y-m');
        $data['parsed_date'] = $parsedDate;
        $data['parsedDate'] = $parsedDate;
        $data['days_in_month'] = $parsedDate->daysInMonth;
        $data['daysInMonth'] = $parsedDate->daysInMonth;

        return $data;
    }

    /**
     * Compute organization-level dashboard monthly summary array (Admin & Staff Dashboards).
     */
    public function getDashboardMonthlySummary(Carbon|string $month): array
    {
        $parsedMonth = is_string($month)
            ? Carbon::parse(strlen($month) === 7 ? $month.'-01' : $month)->startOfMonth()
            : $month->copy()->startOfMonth();
        $selectedMonth = $parsedMonth->format('Y-m');

        $wf = $this->getWorkforceMonthlySummary($selectedMonth);
        $totalEmployees = $wf['total_workforce'];
        $monthWorkingDays = $wf['working_days'];
        $monthDaysWorked = $wf['days_worked_all'];
        $workforceCapacity = max(1, $totalEmployees * $monthWorkingDays);
        $monthAttendanceRate = round(($monthDaysWorked / $workforceCapacity) * 100, 1);
        $monthPresent = (int) $wf['summary']->sum('days_present');
        $monthPunctualityRate = $monthDaysWorked > 0 ? round(($monthPresent / $monthDaysWorked) * 100, 1) : 0;

        return [
            'month' => $selectedMonth,
            'label' => $parsedMonth->format('F Y'),
            'prev_month' => $parsedMonth->copy()->subMonth()->format('Y-m'),
            'next_month' => $parsedMonth->copy()->addMonth()->format('Y-m'),
            'working_days' => $monthWorkingDays,
            'weekend_days' => $wf['weekend_days'],
            'total_holidays' => $wf['total_holidays'] ?? 0,
            'holiday_weekdays' => $wf['holiday_weekdays'] ?? 0,
            'days_worked' => $monthDaysWorked,
            'office_hours' => $wf['total_regular_office_hours_all'],
            'regular_office_hours' => $wf['total_regular_office_hours_all'],
            'remote_hours' => $wf['total_approved_remote_hours_all'],
            'scheduled_remote_hours' => $wf['total_scheduled_remote_hours_all'] ?? $wf['total_approved_remote_hours_all'],
            'full_day_wfh_days' => $wf['total_full_day_wfh_days_all'] ?? 0,
            'half_day_wfh_days' => $wf['total_half_day_wfh_days_all'] ?? 0,
            'hybrid_days' => $wf['total_hybrid_days_all'] ?? 0,
            'ahr_hours' => $wf['total_ahr_hours_all'] ?? 0,
            'aho_hours' => $wf['total_aho_hours_all'] ?? 0,
            'wr_hours' => $wf['total_wr_hours_all'] ?? 0,
            'wo_hours' => $wf['total_wo_hours_all'] ?? 0,
            'additional_hours' => $wf['total_additional_hours_all'] ?? 0,
            'extra_ot_hours' => $wf['total_approved_extra_ot_hours_all'],
            'extra_hours' => $wf['total_approved_extra_hours_all'],
            'pending_extra_count' => $wf['total_pending_extra_count_all'],
            'grand_total_hours' => $wf['grand_total_hours_all'],
            'overtime_hours' => $wf['total_overtime_all'],
            'night_hours' => 0.00,
            'night_days' => $wf['total_night_days_all'],
            'present_count' => $monthPresent,
            'late_count' => $wf['total_late_days_all'],
            'absent_count' => $wf['total_absent_days_all'],
            'leave_count' => $wf['total_leave_days_all'],
            'attendance_rate' => $monthAttendanceRate,
            'punctuality_rate' => $monthPunctualityRate,
        ];
    }

    /**
     * Compute personal employee dashboard monthly summary array.
     */
    public function getEmployeeDashboardMonthlySummary(Employee $employee, Carbon|string $month): array
    {
        $data = $this->getMonthlySummaryForEmployee($employee, $month);
        $parsedMonth = $data['parsed_date'];

        return [
            'month' => $data['month'],
            'label' => $parsedMonth->format('F Y'),
            'prev_month' => $parsedMonth->copy()->subMonth()->format('Y-m'),
            'next_month' => $parsedMonth->copy()->addMonth()->format('Y-m'),
            'working_days' => $data['working_days'],
            'weekend_days' => $data['weekend_days'],
            'total_holidays' => $data['total_holidays'] ?? 0,
            'holiday_weekdays' => $data['holiday_weekdays'] ?? 0,
            'holiday_dates' => $data['holiday_dates'] ?? [],
            'days_worked' => $data['days_worked'],
            'office_hours' => $data['regular_office_hours'],
            'regular_office_hours' => $data['regular_office_hours'],
            'remote_hours' => $data['remote_hours'],
            'extra_ot_hours' => $data['extra_ot_hours'],
            'extra_hours' => $data['total_approved_extra_hours'],
            'pending_extra_count' => $data['pending_extra_count'],
            'pending_extra_hours' => $data['pending_extra_hours'],
            'grand_total_hours' => $data['grand_total_hours'],
            'overtime_hours' => $data['overtime_hours'],
            'night_hours' => 0.00,
            'night_days' => $data['night_days'],
            'days_present' => $data['days_present'],
            'days_late' => $data['days_late'],
            'days_half_day' => $data['days_half_day'],
            'days_absent' => $data['days_absent'],
            'days_leave' => $data['days_leave'],
            'expected_hours' => $data['expected_hours'],
            'completion_pct' => $data['completion_pct'],
            'hours_pct' => $data['hours_pct'],
            'grand_hours_pct' => $data['grand_hours_pct'],
            'punctuality_rate' => $data['punctuality_rate'],
        ];
    }
}
