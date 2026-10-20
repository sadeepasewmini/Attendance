<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Shift;
use Carbon\Carbon;

class WorkTimeClassificationService
{
    public const DEFAULT_START_TIME = '09:00:00';

    public const DEFAULT_REGULAR_END_TIME = '17:00:00';

    public const DEFAULT_OT_END_TIME = '19:00:00';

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
        ?int $breakDuration = null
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
        // 2. Office Overtime (OT): 5:00 PM -> 7:00 PM (Office only, hours and days)
        // 3. Office Night Work: After 7:00 PM (Office only, days only, never hours, never in OT)
        if ($isNightShift) {
            $regWindowStart = $windowStart;
            $regWindowEnd = $regularWindowEnd;
            $otWindowStart = $regularWindowEnd;
            $otWindowEnd = $regularWindowEnd->copy()->addHours(2);
            $nightWindowStart = $windowStart;
        } else {
            $regWindowStart = $dateObj->copy()->setTime(9, 0, 0);
            $regWindowEnd = $dateObj->copy()->setTime(17, 0, 0);
            $otWindowStart = $dateObj->copy()->setTime(17, 0, 0);
            $otWindowEnd = $dateObj->copy()->setTime(19, 0, 0);
            $nightWindowStart = $dateObj->copy()->setTime(19, 0, 0);
        }

        // Period 1: Regular Office Window (9:00 AM -> 5:00 PM)
        $regStart = $checkIn->greaterThan($regWindowStart) ? $checkIn : $regWindowStart;
        $regEnd = $checkOut->lessThan($regWindowEnd) ? $checkOut : $regWindowEnd;
        $regMins = ($checkOut->greaterThan($regWindowStart) && $regEnd->greaterThan($regStart))
            ? $regStart->diffInMinutes($regEnd)
            : 0;
        $regularHours = round($regMins / 60, 2);

        // Period 2: Office Overtime Window (5:00 PM -> 7:00 PM)
        // OT applies ONLY to eligible office work performed after 5:00 PM and before 7:00 PM.
        // Any time classified as Night Work (after 7:00 PM) must NEVER be included in OT hours or OT days.
        $otStart = $checkIn->greaterThan($otWindowStart) ? $checkIn : $otWindowStart;
        $otEnd = $checkOut->lessThan($otWindowEnd) ? $checkOut : $otWindowEnd;
        $otMins = ($checkOut->greaterThan($otWindowStart) && $otEnd->greaterThan($otStart))
            ? $otStart->diffInMinutes($otEnd)
            : 0;
        $overtimeHours = round($otMins / 60, 2);

        // Period 3: Office Night Work (7:00 PM onwards)
        // Night Work applies when an employee works at the office after 7:00 PM (or worked night shift).
        // Night Work is calculated in Days only. Night Work Hours must NOT be calculated or displayed.
        // Count a maximum of one Night Work Day per employee per applicable work/shift date.
        // Whether the employee works for 30 minutes, 2 hours, or 5 hours after 7:00 PM, count only 1 Night Work Day.
        $isNightWork = false;
        $effectiveNightStart = $checkIn->greaterThan($nightWindowStart) ? $checkIn : $nightWindowStart;
        if ($checkOut->greaterThan($effectiveNightStart)) {
            $isNightWork = true;
        } elseif ($isNightShift && $checkOut->greaterThan($checkIn)) {
            $isNightWork = true;
        }
        $nightDays = $isNightWork ? 1 : 0;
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
     */
    public function getSummaryForEmployeeDateRange(Employee $employee, Carbon $startDate, Carbon $endDate): array
    {
        $startDate = $startDate->copy()->startOfDay();
        $endDate = $endDate->copy()->endOfDay();
        $startStr = $startDate->toDateString();
        $endStr = $endDate->toDateString();
        $parsedDate = $endDate->copy()->startOfMonth();
        $monthStr = $endDate->format('Y-m');

        // Calculate working days & weekend days
        $workingDaysCount = 0;
        $weekendDaysCount = 0;
        $cur = $startDate->copy()->startOfDay();
        $endDay = $endDate->copy()->startOfDay();
        while ($cur->lte($endDay)) {
            if ($cur->isWeekend()) {
                $weekendDaysCount++;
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

        // Query attendance records for this period
        $attendances = Attendance::with('shift')
            ->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startStr, $endStr])
            ->orderBy('attendance_date', 'asc')
            ->get();

        // Query extra works for this period
        $extraWorks = ExtraWork::where('employee_id', $employee->id)
            ->whereBetween('work_date', [$startStr, $endStr])
            ->orderBy('work_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        // Query approved manual overtime records without attendance_id to avoid missing manual approvals
        $manualOvertimes = Overtime::where('employee_id', $employee->id)
            ->whereNull('attendance_id')
            ->where('status', 'approved')
            ->whereBetween('date', [$startStr, $endStr])
            ->get();

        // Query approved leave requests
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

        // Days Worked
        $daysWorked = $attendances->filter(function ($a) {
            return in_array($a->status, ['present', 'late', 'half_day']) || ! is_null($a->check_in) || (float) $a->regular_hours > 0 || (float) $a->working_hours > 0;
        })->count();

        $daysPresent = $attendances->where('status', 'present')->count();
        $daysLate = $attendances->where('status', 'late')->count();
        $daysHalfDay = $attendances->where('status', 'half_day')->count();
        $daysAbsent = $attendances->where('status', 'absent')->count();
        $daysOff = $attendances->where('status', 'off_day')->count();

        $attLeaveCount = $attendances->where('status', 'leave')->count();
        $reqLeaveDays = 0;
        $curL = $startDate->copy()->startOfDay();
        while ($curL->lte($endDay)) {
            $dStr = $curL->toDateString();
            if (! $curL->isWeekend()) {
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

        foreach ($attendances as $att) {
            $dateKey = Carbon::parse($att->attendance_date)->toDateString();
            $effectiveShift = $att->shift ?? $shift;
            $attIsNight = (bool) (
                $att->worked_night_shift ||
                $att->is_night_shift ||
                ($effectiveShift && $effectiveShift->type === 'night')
            );

            if ($att->check_in && $att->check_out) {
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

            if (($att->work_location ?? 'office') !== 'remote') {
                $totalAttRegHours += $c['regular_hours'];
                $totalAttOtHours += $c['overtime_hours'];
            } else {
                $totalAttRemoteHours += $c['remote_hours'];
            }
        }

        // 1. Regular Office Hours (strictly 9:00 AM - 5:00 PM at Office)
        $regularOfficeHours = round($totalAttRegHours, 2);
        $attendanceOtHours = round($totalAttOtHours, 2);

        // 2. Overtime Hours (Office 5:00 PM - 7:00 PM from attendance + approved extra_work OT at office + manual OT)
        $approvedExtraOtHours = round((float) $extraWorks->where('status', 'approved')->where('work_type', 'overtime')->where('work_location', '!=', 'remote')->sum('duration_hours'), 2);
        $manualOtHours = round((float) $manualOvertimes->where('work_location', '!=', 'remote')->sum('overtime_hours'), 2);
        $totalApprovedOtHours = round($totalAttOtHours + $approvedExtraOtHours + $manualOtHours, 2);

        // 3. Remote Work Hours (strictly Remote / Home, approved)
        $approvedRemoteFromType = (float) $extraWorks->where('status', 'approved')->where('work_type', 'remote_work')->sum('duration_hours');
        $approvedRemoteFromLoc = (float) $extraWorks->where('status', 'approved')->where('work_location', 'remote')->where('work_type', '!=', 'remote_work')->sum('duration_hours');
        $approvedRemoteHours = round($approvedRemoteFromType + $approvedRemoteFromLoc + $totalAttRemoteHours, 2);

        $remoteWorkDays = $extraWorks->where('status', 'approved')->filter(fn ($ew) => $ew->work_type === 'remote_work' || $ew->work_location === 'remote')->pluck('work_date')->unique()->count();
        if ($attendances->where('work_location', 'remote')->isNotEmpty()) {
            $remoteWorkDays += $attendances->where('work_location', 'remote')->pluck('attendance_date')->unique()->count();
        }

        // Pending Extra Work requests (displayed separately)
        $pendingExtraOtHours = round((float) $extraWorks->where('status', 'pending')->where('work_type', 'overtime')->sum('duration_hours'), 2);
        $pendingExtraNightHours = 0.00; // Night work hours must NOT be calculated
        $pendingRemoteHours = round((float) $extraWorks->where('status', 'pending')->where('work_type', 'remote_work')->sum('duration_hours'), 2);
        $totalPendingExtraHours = round($pendingExtraOtHours + $pendingRemoteHours, 2);
        $totalPendingExtraCount = $extraWorks->where('status', 'pending')->count();

        // Combined Productive Hours (sum of Regular + OT + Remote, NO double-counting, Night Work is counted in days)
        $grandTotalHours = round($regularOfficeHours + $totalApprovedOtHours + $approvedRemoteHours, 2);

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
            $att = $attByDate->get($dateStr);
            $dayExtras = $extraByDate->get($dateStr, collect());
            $c = $classifiedByDate[$dateStr] ?? null;

            $dayRegHours = $c ? $c['regular_hours'] : ($att ? (float) $att->regular_hours : 0.00);
            $dayAttOt = $c ? $c['overtime_hours'] : ($att ? (float) $att->overtime_hours : 0.00);
            $dayAttRemote = $c ? $c['remote_hours'] : 0.00;
            $dayApprovedExtraOt = (float) $dayExtras->where('status', 'approved')->where('work_type', 'overtime')->where('work_location', '!=', 'remote')->sum('duration_hours');
            $dayApprovedRemote = (float) $dayExtras->where('status', 'approved')->filter(fn ($ew) => $ew->work_type === 'remote_work' || $ew->work_location === 'remote')->sum('duration_hours');

            $manualDayOt = (float) $manualOvertimes->where('date', $dateStr)->where('work_location', '!=', 'remote')->sum('overtime_hours');

            // NIGHT WORK CALCULATION:
            // "A Night Work Day is counted when an employee performs work at the office after 7:00 PM on that working date.
            // Regardless of whether the employee works 30 minutes, 2 hours, or 5 hours after 7:00 PM, it counts as 1 Night Work Day.
            // The same employee can have multiple Night Work Days, with a maximum of 1 Night Work Day per calendar/shift date."
            $attHasNight = false;
            if ($c && ($c['night_days'] ?? 0) > 0) {
                $attHasNight = true;
            } elseif ($att && ($att->work_location ?? 'office') !== 'remote') {
                if ($att->worked_night_shift || $att->is_night_shift || ($att->shift && $att->shift->type === 'night')) {
                    $attHasNight = true;
                } elseif ($att->check_out) {
                    $otEnd = Carbon::parse($att->attendance_date)->setTime(19, 0, 0);
                    $attHasNight = Carbon::parse($att->check_out)->greaterThan($otEnd);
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

            $isNightDay = ($attHasNight || $extraHasNight || $manualHasNight) ? 1 : 0;
            if ($isNightDay === 1) {
                $totalNightDays++;
            }

            $dayPendingOt = (float) $dayExtras->where('status', 'pending')->where('work_type', 'overtime')->sum('duration_hours');
            $dayPendingRemote = (float) $dayExtras->where('status', 'pending')->where('work_type', 'remote_work')->sum('duration_hours');

            $dayOtHours = round($dayAttOt + $dayApprovedExtraOt + $manualDayOt, 2);
            $dayRemoteHours = round($dayAttRemote + $dayApprovedRemote, 2);
            $dayTotalHours = round($dayRegHours + $dayOtHours + $dayRemoteHours, 2);

            if ($att) {
                $status = $att->status;
                $notes = $att->notes;
            } elseif ($isWeekend) {
                $status = 'off_day';
                $notes = 'Weekend Off';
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
                'status' => $status,
                'check_in' => $att?->formatted_check_in,
                'check_out' => $att?->formatted_check_out,
                'regular_hours' => $dayRegHours,
                'working_hours' => $dayRegHours,
                'overtime_hours' => $dayOtHours,
                'night_hours' => 0.00,
                'night_days' => $isNightDay,
                'is_night_day' => (bool) $isNightDay,
                'remote_hours' => $dayRemoteHours,
                'total_hours' => $dayTotalHours,
                'pending_ot_hours' => $dayPendingOt,
                'pending_night_hours' => 0.00,
                'pending_remote_hours' => $dayPendingRemote,
                'late_minutes' => $att ? (int) $att->late_minutes : 0,
                'notes' => $notes,
                'extras' => $dayExtras,
            ];

            $curDate->addDay();
        }

        $otDays = collect($dailyRecords)->where('overtime_hours', '>', 0)->count();
        $regularOfficeDays = collect($dailyRecords)->where('regular_hours', '>', 0)->count();
        $attendancePercentage = $hoursPct;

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
            'expected_hours' => $expectedHours,
            'days_worked' => $daysWorked,
            'regular_office_days' => $regularOfficeDays,
            'days_present' => $daysPresent,
            'days_late' => $daysLate,
            'days_half_day' => $daysHalfDay,
            'days_absent' => $daysAbsent,
            'days_leave' => $daysLeave,
            'days_off' => $daysOff,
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
            'remote_work_days' => $remoteWorkDays,
            'remote_days' => $remoteWorkDays,
            'extra_ot_hours' => $approvedExtraOtHours,
            'total_approved_extra_hours' => round($approvedRemoteHours + $approvedExtraOtHours, 2),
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

        $workingDaysCount = 0;
        $weekendDaysCount = 0;
        $cur = $startDate->copy()->startOfDay();
        $endDay = $endDate->copy()->startOfDay();
        while ($cur->lte($endDay)) {
            if ($cur->isWeekend()) {
                $weekendDaysCount++;
            } else {
                $workingDaysCount++;
            }
            $cur->addDay();
        }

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

        $summary = $employees->map(function ($emp) use ($startDate, $endDate) {
            return $this->getSummaryForEmployeeDateRange($emp, $startDate, $endDate);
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

        $avgDaysWorked = $totalWorkforce > 0 ? round($totalDaysWorkedAll / $totalWorkforce, 1) : 0;
        $avgHoursPerEmp = $totalWorkforce > 0 ? round($totalRegularOfficeHours / $totalWorkforce, 1) : 0;

        $daysInPeriod = $startDate->diffInDays($endDate) + 1;

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'range_type' => $rangeType,
            'month' => $parsedDate->format('Y-m'),
            'parsed_date' => $parsedDate,
            'parsedDate' => $parsedDate,
            'days_in_month' => $daysInPeriod,
            'daysInMonth' => $daysInPeriod,
            'working_days' => $workingDaysCount,
            'total_working_days_in_month' => $workingDaysCount,
            'totalWorkingDaysInMonth' => $workingDaysCount,
            'total_weekend_days_in_month' => $weekendDaysCount,
            'totalWeekendDaysInMonth' => $weekendDaysCount,
            'weekend_days' => $weekendDaysCount,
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
            'days_worked' => $monthDaysWorked,
            'office_hours' => $wf['total_regular_office_hours_all'],
            'regular_office_hours' => $wf['total_regular_office_hours_all'],
            'remote_hours' => $wf['total_approved_remote_hours_all'],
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
