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

class AttendanceAnalyticsService
{
    public const DEFAULT_START_TIME = '09:00:00';

    public const DEFAULT_REGULAR_END_TIME = '17:00:00';

    public const DEFAULT_OT_END_TIME = '19:00:00';

    /**
     * Compute comprehensive monthly attendance analytics and breakdown for an employee.
     *
     * @return array<string, mixed>
     */
    public function calculateMonthlyAnalytics(Employee $employee, Carbon|string $month): array
    {
        $parsedDate = is_string($month)
            ? Carbon::parse(strlen($month) === 7 ? $month.'-01' : $month)->startOfMonth()
            : $month->copy()->startOfMonth();

        $monthStr = $parsedDate->format('Y-m');
        $startOfMonth = $parsedDate->copy()->startOfMonth()->toDateString();
        $endOfMonth = $parsedDate->copy()->endOfMonth()->toDateString();
        $daysInMonth = $parsedDate->daysInMonth;

        // 1. Calculate working days (Mondays through Fridays, excluding Saturday, Sunday, and active holidays)
        $holidayMap = Holiday::getActiveHolidayMapInRange($startOfMonth, $endOfMonth);
        $holidayDates = array_keys($holidayMap);
        $workingDaysCount = 0;
        $weekendDaysCount = 0;
        $holidayDaysCount = 0;
        $holidayWeekdaysCount = 0;
        $cur = $parsedDate->copy()->startOfMonth();
        $end = $parsedDate->copy()->endOfMonth();
        while ($cur->lte($end)) {
            $dStr = $cur->toDateString();
            $isHol = in_array($dStr, $holidayDates, true);
            if ($isHol) {
                $holidayDaysCount++;
            }
            if ($cur->isWeekend()) {
                $weekendDaysCount++;
            } elseif ($isHol) {
                $holidayWeekdaysCount++;
            } else {
                $workingDaysCount++;
            }
            $cur->addDay();
        }

        // 2. Determine shift duration and expected hours
        $shift = $employee->shift;
        $shiftDuration = 8.0;
        if ($shift && (float) $shift->expected_work_hours > 0) {
            $shiftDuration = (float) $shift->expected_work_hours;
        } elseif ($shift && $shift->start_time && $shift->end_time) {
            $start = Carbon::parse($shift->start_time);
            $endShift = Carbon::parse($shift->end_time);
            if ($shift->crossesMidnight()) {
                $endShift->addDay();
            }
            $durationMins = max(0, $start->diffInMinutes($endShift) - ($shift->break_duration ?? 0));
            $shiftDuration = round($durationMins / 60, 2);
        }
        if ($shiftDuration <= 0) {
            $shiftDuration = 8.0;
        }

        // Expected Regular Working Hours (Formula: Working Days × Shift Duration)
        $expectedRegularHours = round($workingDaysCount * $shiftDuration, 2);

        // 3. Query database records for the month
        $attendances = Attendance::with('shift')
            ->where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
            ->orderBy('attendance_date', 'asc')
            ->get();

        $extraWorks = ExtraWork::where('employee_id', $employee->id)
            ->whereBetween('work_date', [$startOfMonth, $endOfMonth])
            ->orderBy('work_date', 'asc')
            ->get();

        $approvedExtraWorks = $extraWorks->where('status', 'approved');
        $pendingExtraWorks = $extraWorks->where('status', 'pending');

        $leaveRequests = LeaveRequest::with('leaveType')
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('start_date', [$startOfMonth, $endOfMonth])
                    ->orWhereBetween('end_date', [$startOfMonth, $endOfMonth])
                    ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                        $sub->where('start_date', '<=', $startOfMonth)
                            ->where('end_date', '>=', $endOfMonth);
                    });
            })
            ->get();

        $overtimes = Overtime::where('employee_id', $employee->id)
            ->whereBetween('date', [$startOfMonth, $endOfMonth])
            ->where('status', 'approved')
            ->get();

        // 4. Leave Days Calculation
        // Calculate approved leave days strictly falling within this month and on scheduled workdays
        $approvedLeaveDates = collect();
        foreach ($leaveRequests as $lr) {
            $lrStart = Carbon::parse($lr->start_date);
            $lrEnd = Carbon::parse($lr->end_date);
            $c = $lrStart->copy();
            while ($c->lte($lrEnd)) {
                $cDate = $c->toDateString();
                if ($cDate >= $startOfMonth && $cDate <= $endOfMonth && ! $c->isWeekend() && ! in_array($cDate, $holidayDates, true)) {
                    $approvedLeaveDates->push($cDate);
                }
                $c->addDay();
            }
        }
        // Also capture attendance records with status 'leave'
        foreach ($attendances->where('status', 'leave') as $attLeave) {
            $approvedLeaveDates->push(Carbon::parse($attLeave->attendance_date)->toDateString());
        }
        $leaveDays = $approvedLeaveDates->unique()->count();
        if ($leaveDays === 0 && (float) $leaveRequests->sum('days') > 0) {
            $leaveDays = (int) round((float) $leaveRequests->sum('days'));
        }
        $leaveEquivalentHours = round($leaveDays * $shiftDuration, 2);

        // 5. Category 1: Regular Office Work (9:00 AM - 5:00 PM at Office)
        $regularOfficeHours = round((float) $attendances->sum(function ($a) {
            $loc = strtolower($a->work_location ?? 'office');
            if ($loc !== 'office') {
                return 0.00;
            }

            return (float) $a->regular_hours > 0 ? (float) $a->regular_hours : (float) $a->working_hours;
        }), 2);
        // Dates where regular office work occurred
        $regularOfficeDates = $attendances->filter(function ($a) {
            $loc = strtolower($a->work_location ?? 'office');

            return $loc === 'office' && ((float) $a->regular_hours > 0 || in_array($a->status, ['present', 'late', 'half_day']));
        })->map(fn ($a) => Carbon::parse($a->attendance_date)->toDateString())->unique();
        $regularOfficeDays = $regularOfficeDates->count();

        // 6. Category 2: Overtime (OT) (5:00 PM - 7:00 PM at Office)
        $attOtHours = round((float) $attendances->sum('overtime_hours'), 2);
        $extraOtHours = round((float) $approvedExtraWorks->where('work_type', 'overtime')->where('work_location', '!=', 'remote')->sum('duration_hours'), 2);
        $otHours = round($attOtHours + $extraOtHours, 2);

        // OT Dates (Unique days where overtime was performed)
        $otDates = collect();
        foreach ($attendances->where('overtime_hours', '>', 0) as $a) {
            $otDates->push(Carbon::parse($a->attendance_date)->toDateString());
        }
        foreach ($approvedExtraWorks->where('work_type', 'overtime')->where('work_location', '!=', 'remote') as $ew) {
            $otDates->push(Carbon::parse($ew->work_date)->toDateString());
        }
        foreach ($overtimes->where('overtime_hours', '>', 0) as $otRec) {
            $otDates->push(Carbon::parse($otRec->date)->toDateString());
        }
        $otDays = $otDates->unique()->count();

        // 7. Category 3: Night Work (CRITICAL RULE: Office only after 7:00 PM or Night Shift, DAYS ONLY, NEVER HOURS)
        // Night Work starts after 7:00 PM when the employee is physically working at the office, or when on night shift.
        // Maximum: 1 Night Work Day per employee per work/shift date. Do NOT calculate Night Work Hours.
        $nightWorkDates = collect();
        foreach ($attendances as $a) {
            $loc = strtolower($a->work_location ?? 'office');
            if ($loc !== 'remote') {
                $hasNight = (bool) ($a->is_night_shift || $a->worked_night_shift);
                if ($hasNight) {
                    $nightWorkDates->push(Carbon::parse($a->attendance_date)->toDateString());
                }
            }
        }
        foreach ($approvedExtraWorks->where('work_type', 'night_work')->where('work_location', '!=', 'remote') as $ew) {
            $nightWorkDates->push(Carbon::parse($ew->work_date)->toDateString());
        }
        foreach ($overtimes->where('work_location', '!=', 'remote')->filter(fn ($m) => (float) $m->night_hours > 0) as $ot) {
            $nightWorkDates->push(Carbon::parse($ot->date)->toDateString());
        }
        $nightWorkDays = $nightWorkDates->unique()->count();

        // 8. Category 4: Remote Work (After 5:00 PM from home/remote or any approved remote work)
        $remoteHoursFromExtra = round((float) $approvedExtraWorks->where('work_type', 'remote_work')->sum('duration_hours'), 2);
        // Also capture any extra work recorded with location remote
        $remoteHoursFromLoc = round((float) $approvedExtraWorks->where('work_location', 'remote')->where('work_type', '!=', 'remote_work')->sum('duration_hours'), 2);
        $remoteHoursFromAtt = round((float) $attendances->filter(fn ($a) => strtolower($a->work_location ?? '') === 'remote')->sum('working_hours'), 2);
        $remoteHours = round($remoteHoursFromExtra + $remoteHoursFromLoc + $remoteHoursFromAtt, 2);

        $remoteDates = collect();
        foreach ($approvedExtraWorks->filter(fn ($ew) => $ew->work_type === 'remote_work' || $ew->work_location === 'remote') as $ew) {
            $remoteDates->push(Carbon::parse($ew->work_date)->toDateString());
        }
        foreach ($attendances->filter(fn ($a) => strtolower($a->work_location ?? '') === 'remote') as $a) {
            $remoteDates->push(Carbon::parse($a->attendance_date)->toDateString());
        }
        $remoteDays = $remoteDates->unique()->count();

        // 9. Late Attendance (Status/flag, arrival after 9:00 AM / grace threshold)
        $lateDates = $attendances->filter(function ($a) {
            return $a->status === 'late' || (int) $a->late_minutes > 0;
        })->map(fn ($a) => Carbon::parse($a->attendance_date)->toDateString())->unique();
        $lateDays = $lateDates->count();
        $latePercentage = $workingDaysCount > 0 ? round(($lateDays / $workingDaysCount) * 100, 2) : 0.0;
        $totalLateMinutes = (int) $attendances->sum('late_minutes');

        // 10. Absent Days (exclude dates covered by approved WFH)
        $absentDays = $attendances->where('status', 'absent')
            ->reject(fn ($a) => $remoteDates->contains(Carbon::parse($a->attendance_date)->toDateString()))
            ->count();

        // 11. Overall Attendance Percentage (Section 11)
        // Formula: Actual Regular Office Hours / Expected Regular Office Hours × 100
        $attendancePercentage = $expectedRegularHours > 0
            ? round(($regularOfficeHours / $expectedRegularHours) * 100, 2)
            : 0.0;

        // 12. Mutually Exclusive Categories for Pie / Donut Chart & Breakdown Table (Section 8, 9)
        // Mutually exclusive whole: Regular Office Work + Overtime + Remote Work + Leave
        $totalAccountedUnits = round($regularOfficeHours + $otHours + $remoteHours + $leaveEquivalentHours, 2);

        if ($totalAccountedUnits > 0) {
            $regularOfficePct = round(($regularOfficeHours / $totalAccountedUnits) * 100, 1);
            $otPct = round(($otHours / $totalAccountedUnits) * 100, 1);
            $remotePct = round(($remoteHours / $totalAccountedUnits) * 100, 1);
            $leavePct = round(($leaveEquivalentHours / $totalAccountedUnits) * 100, 1);

            // Ensure exact 100% sum if rounding drift occurs
            $sumPct = $regularOfficePct + $otPct + $remotePct + $leavePct;
            if ($sumPct !== 100.0 && $regularOfficePct > 0) {
                $regularOfficePct = round($regularOfficePct + (100.0 - $sumPct), 1);
            }
        } else {
            $regularOfficePct = 0.0;
            $otPct = 0.0;
            $remotePct = 0.0;
            $leavePct = 0.0;
        }

        // 13. Pending Work Requests (Shown separately as per Section 11 & 17)
        $pendingOtHours = round((float) $pendingExtraWorks->where('work_type', 'overtime')->sum('duration_hours'), 2);
        $pendingRemoteHours = round((float) $pendingExtraWorks->where('work_type', 'remote_work')->sum('duration_hours'), 2);
        $pendingNightCount = $pendingExtraWorks->where('work_type', 'night_work')->count();
        $pendingTotalCount = $pendingExtraWorks->count();

        // 14. Chart.js Structured Dataset
        $chartData = [
            'labels' => ['Regular Office Work', 'Overtime', 'Remote Work', 'Leave'],
            'data' => [
                $regularOfficeHours,
                $otHours,
                $remoteHours,
                $leaveEquivalentHours,
            ],
            'percentages' => [
                $regularOfficePct,
                $otPct,
                $remotePct,
                $leavePct,
            ],
            'days' => [
                $regularOfficeDays,
                $otDays,
                $remoteDays,
                $leaveDays,
            ],
            'hours' => [
                $regularOfficeHours,
                $otHours,
                $remoteHours,
                null,
            ],
            'hours_display' => [
                number_format($regularOfficeHours, 1).'h',
                number_format($otHours, 1).'h',
                number_format($remoteHours, 1).'h',
                '—',
            ],
            'colors' => [
                '#0F172A', // Slate 900 for Regular Office
                '#7C3AED', // Purple 600 for Overtime
                '#0284C7', // Sky 600 for Remote Work
                '#2563EB', // Blue 600 for Leave
            ],
            'hover_colors' => [
                '#1E293B',
                '#6D28D9',
                '#0369A1',
                '#1D4ED8',
            ],
        ];

        // 15. Daily Breakdown Matrix for Detailed Calendar / Table View
        $dailyRecords = $this->buildDailyBreakdown(
            $employee,
            $parsedDate,
            $attendances,
            $approvedExtraWorks,
            $pendingExtraWorks,
            $leaveRequests,
            $holidayMap
        );

        return [
            'employee' => $employee,
            'month' => $monthStr,
            'month_name' => $parsedDate->format('F Y'),
            'year' => (int) $parsedDate->format('Y'),
            'month_number' => (int) $parsedDate->format('m'),
            'prev_month' => $parsedDate->copy()->subMonth()->format('Y-m'),
            'next_month' => $parsedDate->copy()->addMonth()->format('Y-m'),
            'days_in_month' => $daysInMonth,
            'working_days' => $workingDaysCount,
            'weekend_days' => $weekendDaysCount,
            'total_holidays' => $holidayDaysCount,
            'holiday_weekdays' => $holidayWeekdaysCount,
            'shift_duration' => $shiftDuration,
            'expected_regular_hours' => $expectedRegularHours,
            'attendance_percentage' => $attendancePercentage,

            // Core KPI Categories
            'regular_office' => [
                'name' => 'Regular Office Work',
                'days' => $regularOfficeDays,
                'hours' => $regularOfficeHours,
                'percentage' => $regularOfficePct,
                'hours_display' => number_format($regularOfficeHours, 1).' Hours',
                'days_display' => $regularOfficeDays.' '.($regularOfficeDays === 1 ? 'Day' : 'Days'),
            ],
            'overtime' => [
                'name' => 'Overtime',
                'days' => $otDays,
                'hours' => $otHours,
                'percentage' => $otPct,
                'hours_display' => number_format($otHours, 1).' Hours',
                'days_display' => $otDays.' '.($otDays === 1 ? 'Day' : 'Days'),
            ],
            'remote_work' => [
                'name' => 'Remote Work',
                'days' => $remoteDays,
                'hours' => $remoteHours,
                'percentage' => $remotePct,
                'hours_display' => number_format($remoteHours, 1).' Hours',
                'days_display' => $remoteDays.' '.($remoteDays === 1 ? 'Day' : 'Days'),
            ],
            'leave' => [
                'name' => 'Leave',
                'days' => $leaveDays,
                'hours' => null,
                'equivalent_hours' => $leaveEquivalentHours,
                'percentage' => $leavePct,
                'hours_display' => '—',
                'days_display' => $leaveDays.' '.($leaveDays === 1 ? 'Day' : 'Days'),
            ],
            'late' => [
                'name' => 'Late Attendance',
                'days' => $lateDays,
                'percentage' => $latePercentage,
                'total_minutes' => $totalLateMinutes,
                'days_display' => $lateDays.' '.($lateDays === 1 ? 'Day' : 'Days'),
            ],
            'night_work' => [
                'name' => 'Night Work',
                'days' => $nightWorkDays,
                'hours' => null,
                'hours_display' => 'Not applicable',
                'days_display' => $nightWorkDays.' '.($nightWorkDays === 1 ? 'Day' : 'Days'),
            ],

            // Summary Totals
            'absent_days' => $absentDays,
            'total_accounted_units' => $totalAccountedUnits,
            'pending_extra' => [
                'count' => $pendingTotalCount,
                'ot_hours' => $pendingOtHours,
                'remote_hours' => $pendingRemoteHours,
                'night_count' => $pendingNightCount,
            ],

            'chart' => $chartData,
            'daily_records' => $dailyRecords,
        ];
    }

    /**
     * Build day-by-day attendance and extra work ledger for the month.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function buildDailyBreakdown(
        Employee $employee,
        Carbon $monthDate,
        Collection $attendances,
        Collection $approvedExtraWorks,
        Collection $pendingExtraWorks,
        Collection $leaveRequests,
        array $holidayMap = []
    ): array {
        $dailyRecords = [];
        $curDate = $monthDate->copy()->startOfMonth();
        $endMonth = $monthDate->copy()->endOfMonth();

        $attByDate = $attendances->keyBy(fn ($a) => Carbon::parse($a->attendance_date)->toDateString());
        $approvedExtrasByDate = $approvedExtraWorks->groupBy(fn ($ew) => Carbon::parse($ew->work_date)->toDateString());
        $pendingExtrasByDate = $pendingExtraWorks->groupBy(fn ($ew) => Carbon::parse($ew->work_date)->toDateString());

        while ($curDate->lte($endMonth)) {
            $dateStr = $curDate->toDateString();
            $dayNum = $curDate->day;
            $isWeekend = $curDate->isWeekend();
            $holidayObj = $holidayMap[$dateStr] ?? null;
            $isHoliday = $holidayObj !== null;

            $att = $attByDate->get($dateStr);
            $dayApprovedExtras = $approvedExtrasByDate->get($dateStr, collect());
            $dayPendingExtras = $pendingExtrasByDate->get($dateStr, collect());

            $regHours = $att ? (float) $att->regular_hours : 0.00;
            $attOt = $att ? (float) $att->overtime_hours : 0.00;
            $extraApprovedOt = (float) $dayApprovedExtras->where('work_type', 'overtime')->where('work_location', '!=', 'remote')->sum('duration_hours');
            $dayOtHours = round($attOt + $extraApprovedOt, 2);

            // Night Work Day check (Strictly manual confirmation via Night button)
            $isNightWorkDay = false;
            if ($att && strtolower($att->work_location ?? 'office') !== 'remote') {
                if ($att->is_night_shift || $att->worked_night_shift) {
                    $isNightWorkDay = true;
                }
            }
            if ($dayApprovedExtras->where('work_type', 'night_work')->where('work_location', '!=', 'remote')->isNotEmpty()) {
                $isNightWorkDay = true;
            }

            // Remote work hours for this date
            $extraApprovedRemote = (float) $dayApprovedExtras->where('work_type', 'remote_work')->sum('duration_hours');
            $extraApprovedLocRemote = (float) $dayApprovedExtras->where('work_location', 'remote')->where('work_type', '!=', 'remote_work')->sum('duration_hours');
            $attRemote = ($att && strtolower($att->work_location ?? '') === 'remote') ? (float) $att->working_hours : 0.00;
            $dayRemoteHours = round($extraApprovedRemote + $extraApprovedLocRemote + $attRemote, 2);

            $dayTotalHours = round($regHours + $dayOtHours + $dayRemoteHours, 2);

            // Determine status
            $isLate = false;
            $lateMinutes = 0;
            if ($att) {
                $status = $att->status;
                $notes = $att->notes;
                $isLate = $att->status === 'late' || (int) $att->late_minutes > 0;
                $lateMinutes = (int) $att->late_minutes;
            } elseif ($isWeekend) {
                $status = 'off_day';
                $notes = $isHoliday ? "Weekend & Holiday: {$holidayObj->name}" : 'Weekend Off';
            } elseif ($isHoliday) {
                $status = 'holiday';
                $notes = "Holiday: {$holidayObj->name}";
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
                    $notes = 'Unexcused Miss';
                } else {
                    $status = 'scheduled';
                    $notes = 'Scheduled Workday';
                }
            }

            $dailyRecords[$dayNum] = [
                'day' => $dayNum,
                'date' => $dateStr,
                'day_name' => $curDate->format('D'),
                'full_date' => $curDate->format('M d, Y'),
                'is_weekend' => $isWeekend,
                'status' => $status,
                'check_in' => $att?->formatted_check_in,
                'check_out' => $att?->formatted_check_out,
                'work_location' => $att->work_location ?? ($dayRemoteHours > 0 ? 'remote' : 'office'),
                'regular_hours' => $regHours,
                'overtime_hours' => $dayOtHours,
                'is_night_work_day' => $isNightWorkDay,
                'remote_hours' => $dayRemoteHours,
                'total_hours' => $dayTotalHours,
                'is_late' => $isLate,
                'late_minutes' => $lateMinutes,
                'notes' => $notes,
                'has_extras' => $dayApprovedExtras->isNotEmpty() || $dayPendingExtras->isNotEmpty(),
                'approved_extras' => $dayApprovedExtras,
                'pending_extras' => $dayPendingExtras,
            ];

            $curDate->addDay();
        }

        return $dailyRecords;
    }

    /**
     * Get list of available years for filter selector.
     *
     * @return array<int>
     */
    public function getAvailableYears(): array
    {
        $currentYear = (int) Carbon::now()->format('Y');

        return range($currentYear - 2, $currentYear + 2);
    }

    /**
     * Get months list for filter selector.
     *
     * @return array<int, array{value: string, name: string}>
     */
    public function getAvailableMonths(): array
    {
        return [
            ['value' => '01', 'name' => 'January'],
            ['value' => '02', 'name' => 'February'],
            ['value' => '03', 'name' => 'March'],
            ['value' => '04', 'name' => 'April'],
            ['value' => '05', 'name' => 'May'],
            ['value' => '06', 'name' => 'June'],
            ['value' => '07', 'name' => 'July'],
            ['value' => '08', 'name' => 'August'],
            ['value' => '09', 'name' => 'September'],
            ['value' => '10', 'name' => 'October'],
            ['value' => '11', 'name' => 'November'],
            ['value' => '12', 'name' => 'December'],
        ];
    }
}
