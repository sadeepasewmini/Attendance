<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class MonthlySummaryPdfService
{
    public function __construct(
        protected WorkTimeClassificationService $classificationService
    ) {}

    /**
     * Build the complete dataset for the 2-page Work Summary PDF for any date range.
     *
     * @return array<string, mixed>
     */
    public function build(
        Carbon $startDate,
        Carbon $endDate,
        string $rangeLabel = 'Monthly',
        ?string $search = null,
        ?int $shiftId = null
    ): array {
        $currentStart = $startDate->copy()->startOfDay();
        $currentEnd = $endDate->copy()->endOfDay();

        if ($currentEnd->lt($currentStart)) {
            [$currentStart, $currentEnd] = [$currentEnd->copy()->startOfDay(), $currentStart->copy()->endOfDay()];
        }

        $isFullMonth = $currentStart->day === 1
            && $currentEnd->isSameDay($currentStart->copy()->endOfMonth());
        $isSingleDay = $currentStart->isSameDay($currentEnd);

        if ($isFullMonth) {
            $prevDate = $currentStart->copy()->subMonthNoOverflow();
            $prevStart = $prevDate->copy()->startOfMonth()->startOfDay();
            $prevEnd = $prevDate->copy()->endOfMonth()->endOfDay();
            $monthLabel = $currentStart->format('F Y');
            $prevMonthLabel = $prevDate->format('F Y');
            $reportTitle = 'Monthly Work Summary — '.$monthLabel;
        } else {
            $spanDays = (int) $currentStart->diffInDays($currentEnd) + 1;
            $prevEnd = $currentStart->copy()->subDay()->endOfDay();
            $prevStart = $prevEnd->copy()->subDays($spanDays - 1)->startOfDay();
            $monthLabel = $isSingleDay
                ? $currentStart->format('M j, Y')
                : $currentStart->format('M j').' – '.$currentEnd->format('M j, Y');
            $prevMonthLabel = $isSingleDay
                ? $prevStart->format('M j, Y')
                : $prevStart->format('M j').' – '.$prevEnd->format('M j, Y');
            $reportTitle = 'Work Summary — '.$monthLabel;
        }

        $employeeQuery = Employee::with('shift')
            ->where('status', 'active')
            ->orderBy('full_name');

        if ($search) {
            $employeeQuery->where(function ($q) use ($search): void {
                $q->where('full_name', 'like', '%'.$search.'%')
                    ->orWhere('employee_id', 'like', '%'.$search.'%');
            });
        }

        if ($shiftId) {
            $employeeQuery->where('shift_id', $shiftId);
        }

        $employees = $employeeQuery->get();
        $shifts = Shift::where('status', 'active')->pluck('name')->values()->all();

        $current = $this->computeRangeMetrics($employees, $currentStart, $currentEnd, $isFullMonth);
        $previous = $this->computeRangeMetrics($employees, $prevStart, $prevEnd, $isFullMonth);

        $highlights = $this->buildHighlights($current['emp_stats']);
        $calendar = $this->buildCalendar(
            $employees,
            $currentStart,
            $currentEnd,
            $current['rows_by_emp_date'],
            $current['holidays'],
            $current['leave_requests_by_emp']
        );
        $comparison = $this->buildComparisonRows($current, $previous);
        $attendanceMix = $this->buildAttendanceMix($calendar);

        $periodFormatted = $isSingleDay
            ? $currentStart->format('M j, Y')
            : $currentStart->format('M j').' – '.$currentEnd->format('M j, Y');

        return [
            'reportTitle' => $reportTitle,
            'rangeLabel' => $rangeLabel,
            'isFullMonth' => $isFullMonth,
            'monthLabel' => $monthLabel,
            'prevMonthLabel' => $prevMonthLabel,
            'periodFormatted' => $periodFormatted,
            'startDate' => $currentStart->toDateString(),
            'endDate' => $currentEnd->toDateString(),
            'prevStartDate' => $prevStart->toDateString(),
            'prevEndDate' => $prevEnd->toDateString(),
            'generatedAt' => Carbon::now(config('app.timezone', 'Asia/Colombo'))->format('M j, Y · H:i'),
            'teamSize' => $employees->count(),
            'shifts' => $shifts,
            'current' => $current,
            'previous' => $previous,
            'highlights' => $highlights,
            'calendar' => $calendar,
            'comparison' => $comparison,
            'attendanceMix' => $attendanceMix,
        ];
    }

    /**
     * Compute aggregate and per-employee attendance metrics for a date range.
     *
     * @param  Collection<int, Employee>  $employees
     * @return array<string, mixed>
     */
    protected function computeRangeMetrics(
        Collection $employees,
        Carbon $start,
        Carbon $end,
        bool $isFullMonth
    ): array {
        $employeeIds = $employees->pluck('id')->all();

        $rows = empty($employeeIds)
            ? collect()
            : Attendance::whereIn('employee_id', $employeeIds)
                ->whereBetween('attendance_date', [$start->toDateString(), $end->toDateString()])
                ->orderBy('attendance_date')
                ->get();

        $leaveRequestsByEmp = empty($employeeIds)
            ? collect()
            : LeaveRequest::whereIn('employee_id', $employeeIds)
                ->where('status', 'approved')
                ->where('start_date', '<=', $end->toDateString())
                ->where('end_date', '>=', $start->toDateString())
                ->get()
                ->groupBy('employee_id');

        $calendarBreakdown = $this->classificationService->buildCalendarBreakdown($start, $end);
        $holidays = array_fill_keys($calendarBreakdown['holiday_dates'], true);
        $workingDays = $calendarBreakdown['working_days'];
        $weekendDays = $calendarBreakdown['weekend_days'];
        $nonHolidayWeekends = $calendarBreakdown['non_holiday_weekends'];
        $totalHolidays = $calendarBreakdown['total_holidays'];
        $holidayWeekdays = $calendarBreakdown['holiday_weekdays'];
        $offDays = $calendarBreakdown['off_days'];
        $totalDays = $calendarBreakdown['total_calendar_days'];

        $rowsByEmpDate = [];
        $bucketTotals = [];
        $useDailyBuckets = $totalDays <= 10;

        if ($useDailyBuckets) {
            for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
                $bucketTotals[$d->format('M j')] = 0.0;
            }
        } elseif ($isFullMonth) {
            $bucketTotals = [
                'Wk 1 (1–7)' => 0.0,
                'Wk 2 (8–14)' => 0.0,
                'Wk 3 (15–21)' => 0.0,
                'Wk 4 (22–28)' => 0.0,
                'Wk 5 (29–'.$end->day.')' => 0.0,
            ];
        } else {
            $chunkIdx = 1;
            for ($d = $start->copy(); $d->lte($end); $d->addDays(7)) {
                $chunkEnd = $d->copy()->addDays(6);
                if ($chunkEnd->gt($end)) {
                    $chunkEnd = $end->copy();
                }
                $bucketTotals['Wk '.$chunkIdx.' ('.$d->format('j').'–'.$chunkEnd->format('j').')'] = 0.0;
                $chunkIdx++;
            }
        }

        foreach ($rows as $row) {
            $dateStr = Carbon::parse($row->attendance_date)->toDateString();
            $rowsByEmpDate[$row->employee_id][$dateStr] = $row;
        }

        $empStats = [];
        $totals = [
            'days_worked' => 0,
            'regular_hours' => 0.0,
            'overtime_hours' => 0.0,
            'night_hours' => 0.0,
            'working_hours' => 0.0,
            'absences' => 0,
            'late_arrivals' => 0,
            'wfh_days' => 0,
            'night_days' => 0,
            'leave_days' => 0,
        ];

        $today = Carbon::today(config('app.timezone', 'Asia/Colombo'))->endOfDay();
        $elapsedEnd = $end->copy()->min($today);
        $elapsedWorkingDays = $elapsedEnd->lt($start)
            ? 0
            : $this->classificationService->buildCalendarBreakdown($start, $elapsedEnd)['working_days'];

        $expectedHoursTotal = 0.0;
        $elapsedExpectedHoursTotal = 0.0;
        foreach ($employees as $emp) {
            $dailyHours = (float) ($emp->shift?->duration_hours ?? 8.0);
            $expectedHoursTotal += $workingDays * $dailyHours;
            $elapsedExpectedHoursTotal += $elapsedWorkingDays * $dailyHours;
            $empRows = $rows->where('employee_id', $emp->id);

            $daysWorked = 0;
            $absences = 0;
            $late = 0;
            $wfh = 0;
            $nightDays = 0;
            $regHours = 0.0;
            $regOfficeHoursForPct = 0.0;
            $otHours = 0.0;
            $nightHours = 0.0;
            $workHours = 0.0;

            $attLeaveCount = 0;
            foreach ($empRows as $r) {
                $status = (string) $r->status;
                $loc = (string) ($r->work_location ?? 'office');
                $reg = (float) $r->regular_hours;
                $ot = (float) $r->overtime_hours;
                $nh = (float) $r->night_hours;
                $wh = (float) $r->working_hours;
                $isNight = (bool) $r->is_night_shift;
                $rDate = Carbon::parse($r->attendance_date);
                $rDateStr = $rDate->toDateString();
                $isOffDateRow = $rDate->isWeekend() || isset($holidays[$rDateStr]);

                if (! $isOffDateRow && $loc !== 'remote') {
                    $regOfficeHoursForPct += $reg;
                }

                if (in_array($status, ['present', 'late'], true)) {
                    $daysWorked++;
                    if ($loc === 'remote') {
                        $wfh++;
                    }
                    if ($isNight || $nh > 0) {
                        $nightDays++;
                    }
                }
                if ($status === 'late') {
                    $late++;
                }
                if ($status === 'absent' && $rDate->lessThanOrEqualTo($today)) {
                    $absences++;
                }
                if ($status === 'leave') {
                    $attLeaveCount++;
                }

                $regHours += $reg;
                $otHours += $ot;
                $nightHours += $nh;
                $workHours += $wh;
                $bucketAdd = $reg + $ot;

                $rowDate = Carbon::parse($r->attendance_date);
                if ($useDailyBuckets) {
                    $key = $rowDate->format('M j');
                    if (array_key_exists($key, $bucketTotals)) {
                        $bucketTotals[$key] += $bucketAdd;
                    }
                } elseif ($isFullMonth) {
                    $dayNum = $rowDate->day;
                    if ($dayNum <= 7) {
                        $bucketTotals['Wk 1 (1–7)'] += $bucketAdd;
                    } elseif ($dayNum <= 14) {
                        $bucketTotals['Wk 2 (8–14)'] += $bucketAdd;
                    } elseif ($dayNum <= 21) {
                        $bucketTotals['Wk 3 (15–21)'] += $bucketAdd;
                    } elseif ($dayNum <= 28) {
                        $bucketTotals['Wk 4 (22–28)'] += $bucketAdd;
                    } else {
                        $bucketTotals['Wk 5 (29–'.$end->day.')'] += $bucketAdd;
                    }
                } else {
                    $offset = (int) $start->diffInDays($rowDate);
                    $chunkNum = intdiv($offset, 7) + 1;
                    $keys = array_keys($bucketTotals);
                    if (isset($keys[$chunkNum - 1])) {
                        $bucketTotals[$keys[$chunkNum - 1]] += $bucketAdd;
                    }
                }
            }

            $empLeaves = $leaveRequestsByEmp->get($emp->id, collect());
            $reqLeaveDays = 0;
            for ($ld = $start->copy(); $ld->lte($end); $ld->addDay()) {
                $ldStr = $ld->toDateString();
                if (! $ld->isWeekend() && ! isset($holidays[$ldStr])) {
                    $isLeaveDay = $empLeaves->contains(function ($lr) use ($ldStr): bool {
                        return $ldStr >= Carbon::parse($lr->start_date)->toDateString()
                            && $ldStr <= Carbon::parse($lr->end_date)->toDateString();
                    });
                    if ($isLeaveDay) {
                        $reqLeaveDays++;
                    }
                }
            }
            $leaveDays = max($attLeaveCount, $reqLeaveDays);

            $empElapsedExpectedHours = $elapsedWorkingDays * $dailyHours;
            $attendancePct = $empElapsedExpectedHours > 0
                ? min(100.0, round(($regOfficeHoursForPct / $empElapsedExpectedHours) * 100, 1))
                : ($daysWorked > 0 ? 100.0 : 0.0);

            $empTotalHours = round($regHours + $otHours, 1);
            $rawTotalHours = round($workHours + $otHours, 1);

            $empStats[] = [
                'id' => $emp->id,
                'code' => $emp->employee_id,
                'name' => $emp->full_name,
                'short_name' => explode(' ', trim((string) $emp->full_name))[0] ?? $emp->full_name,
                'role' => $emp->job_position,
                'shift' => $emp->shift?->name ?? 'Day Shift',
                'days_worked' => $daysWorked,
                'attendance_pct' => $attendancePct,
                'regular_hours' => round($regHours, 1),
                'overtime_hours' => round($otHours, 1),
                'night_hours' => round($nightHours, 1),
                'working_hours' => $empTotalHours,
                'total_hours' => $empTotalHours,
                'total_mismatch' => abs($empTotalHours - $rawTotalHours) > 0.1,
                'absences' => $absences,
                'late_arrivals' => $late,
                'wfh_days' => $wfh,
                'night_days' => $nightDays,
                'leave_days' => $leaveDays,
            ];

            $totals['days_worked'] += $daysWorked;
            $totals['regular_hours'] += $regHours;
            $totals['overtime_hours'] += $otHours;
            $totals['night_hours'] += $nightHours;
            $totals['working_hours'] += ($regHours + $otHours);
            $totals['absences'] += $absences;
            $totals['late_arrivals'] += $late;
            $totals['wfh_days'] += $wfh;
            $totals['night_days'] += $nightDays;
            $totals['leave_days'] += $leaveDays;
            $totals['reg_office_hours_pct'] = ($totals['reg_office_hours_pct'] ?? 0.0) + $regOfficeHoursForPct;
        }

        $teamAttendancePct = $elapsedExpectedHoursTotal > 0
            ? min(100.0, round((($totals['reg_office_hours_pct'] ?? 0.0) / $elapsedExpectedHoursTotal) * 100, 1))
            : ($totals['days_worked'] > 0 ? 100.0 : 0.0);

        $weekly = [];
        foreach ($bucketTotals as $label => $total) {
            $weekly[] = [
                'label' => $label,
                'total' => round($total, 1),
            ];
        }

        $perEmployeeExpectedHours = $employees->count() > 0
            ? round($expectedHoursTotal / $employees->count(), 1)
            : round($workingDays * 8.0, 1);

        return [
            'working_days' => $workingDays,
            'weekend_days' => $weekendDays,
            'non_holiday_weekends' => $nonHolidayWeekends,
            'total_holidays' => $totalHolidays,
            'holiday_weekdays' => $holidayWeekdays,
            'off_days' => $offDays,
            'expected_hours' => $perEmployeeExpectedHours,
            'days_in_range' => $totalDays,
            'use_daily_buckets' => $useDailyBuckets,
            'record_count' => $rows->count(),
            'holidays' => $holidays,
            'rows_by_emp_date' => $rowsByEmpDate,
            'leave_requests_by_emp' => $leaveRequestsByEmp,
            'emp_stats' => $empStats,
            'team_attendance_pct' => $teamAttendancePct,
            'days_worked' => $totals['days_worked'],
            'regular_hours' => round($totals['regular_hours'], 1),
            'overtime_hours' => round($totals['overtime_hours'], 1),
            'night_hours' => round($totals['night_hours'], 1),
            'working_hours' => round($totals['working_hours'], 1),
            'absences' => $totals['absences'],
            'late_arrivals' => $totals['late_arrivals'],
            'wfh_days' => $totals['wfh_days'],
            'night_days' => $totals['night_days'],
            'leave_days' => $totals['leave_days'],
            'weekly' => $weekly,
        ];
    }

    /**
     * Build the 4 highlight card summaries for Page 1.
     *
     * @param  array<int, array<string, mixed>>  $empStats
     * @return array<string, array<string, string>>
     */
    protected function buildHighlights(array $empStats): array
    {
        $perfect = array_values(array_filter(
            $empStats,
            fn (array $e): bool => $e['days_worked'] > 0 && $e['absences'] === 0 && $e['late_arrivals'] === 0
        ));

        $attention = array_values(array_filter(
            $empStats,
            fn (array $e): bool => $e['absences'] > 0 || $e['late_arrivals'] >= 5
        ));
        usort($attention, fn (array $a, array $b): int => ($b['late_arrivals'] + $b['absences'] * 3) <=> ($a['late_arrivals'] + $a['absences'] * 3));

        $otUsers = array_values(array_filter(
            $empStats,
            fn (array $e): bool => $e['overtime_hours'] > 0 || $e['wfh_days'] > 0
        ));
        usort($otUsers, fn (array $a, array $b): int => $b['overtime_hours'] <=> $a['overtime_hours']);

        $nightUsers = array_values(array_filter(
            $empStats,
            fn (array $e): bool => $e['night_days'] > 0 || $e['night_hours'] > 0
        ));

        return [
            'perfect' => [
                'title' => 'Perfect Attendance',
                'body' => count($perfect) > 0
                    ? implode(', ', array_map(fn (array $e): string => $e['short_name'].' ('.$e['days_worked'].'d, 0 late)', $perfect))
                    : 'No employees recorded zero absences and zero late arrivals in this period.',
            ],
            'attention' => [
                'title' => 'Needs Attention',
                'body' => count($attention) > 0
                    ? implode(' · ', array_map(fn (array $e): string => $e['short_name'].': '.$e['late_arrivals'].' late, '.$e['absences'].' absent', array_slice($attention, 0, 3)))
                    : 'No employees flagged for absences or repeated late arrivals.',
            ],
            'overtime' => [
                'title' => 'Overtime & Flexibility',
                'body' => count($otUsers) > 0
                    ? implode(' · ', array_map(fn (array $e): string => $e['short_name'].' ('.format_hours_hm($e['overtime_hours']).' OT'.($e['wfh_days'] > 0 ? ', '.$e['wfh_days'].' WFH' : '').')', array_slice($otUsers, 0, 3)))
                    : 'No overtime or remote WFH days logged in this period.',
            ],
            'night' => [
                'title' => 'Night Coverage',
                'body' => count($nightUsers) > 0
                    ? implode(' · ', array_map(fn (array $e): string => $e['short_name'].' ('.$e['night_days'].' '.($e['night_days'] === 1 ? 'day' : 'days').')', $nightUsers))
                    : 'No night-shift deployments recorded during this period.',
            ],
        ];
    }

    /**
     * Build the day-by-day color-coded calendar grid for Page 2 (up to 31 days).
     *
     * @param  Collection<int, Employee>  $employees
     * @param  array<int, array<string, Attendance>>  $rowsByEmpDate
     * @param  array<string, bool>  $holidays
     * @return array<string, mixed>
     */
    protected function buildCalendar(
        Collection $employees,
        Carbon $start,
        Carbon $end,
        array $rowsByEmpDate,
        array $holidays,
        Collection $leaveRequestsByEmp
    ): array {
        $calEnd = $end->copy();
        if ($start->diffInDays($calEnd) > 30) {
            $calEnd = $start->copy()->addDays(30);
        }

        $days = [];
        for ($d = $start->copy(); $d->lte($calEnd); $d->addDay()) {
            $days[] = [
                'day' => $d->day,
                'dow' => substr($d->format('D'), 0, 1),
                'date' => $d->toDateString(),
                'is_weekend' => $d->isWeekend(),
                'is_holiday' => isset($holidays[$d->toDateString()]),
            ];
        }

        $todayStr = Carbon::today(config('app.timezone', 'Asia/Colombo'))->toDateString();
        $rows = [];
        foreach ($employees as $emp) {
            $cells = [];
            foreach ($days as $dayInfo) {
                $dateStr = $dayInfo['date'];
                $isFuture = $dateStr > $todayStr;
                $rec = $rowsByEmpDate[$emp->id][$dateStr] ?? null;

                $code = '-';
                $type = 'empty';
                $isOt = false;
                $isLate = false;

                if ($rec) {
                    $status = (string) $rec->status;
                    $loc = (string) ($rec->work_location ?? 'office');
                    $isNight = (bool) $rec->is_night_shift;
                    $isOt = ((float) $rec->overtime_hours) > 0;
                    $isLate = $status === 'late';
                    $workedOnRecord = in_array($status, ['present', 'late', 'half_day'], true)
                        || ((float) $rec->working_hours) > 0
                        || ! is_null($rec->check_in);

                    if ($dayInfo['is_holiday'] && $workedOnRecord) {
                        $code = 'HW';
                        $type = 'holiday-work';
                    } elseif ($status === 'absent') {
                        if ($isFuture) {
                            $code = '-';
                            $type = 'empty';
                        } else {
                            $code = 'A';
                            $type = 'absent';
                        }
                    } elseif ($status === 'holiday' || $dayInfo['is_holiday']) {
                        $code = 'H';
                        $type = 'holiday';
                    } elseif ($status === 'off_day') {
                        $code = 'O';
                        $type = 'off';
                    } elseif ($status === 'leave') {
                        $code = 'LV';
                        $type = 'leave';
                    } elseif ($loc === 'remote') {
                        $code = 'W';
                        $type = 'wfh';
                    } elseif ($isNight) {
                        $code = 'N';
                        $type = 'night';
                    } elseif ($status === 'late') {
                        $code = 'L';
                        $type = 'late';
                    } elseif ($status === 'present') {
                        $code = 'P';
                        $type = 'present';
                    }
                } else {
                    if ($dayInfo['is_holiday']) {
                        $code = 'H';
                        $type = 'holiday';
                    } elseif ($dayInfo['is_weekend']) {
                        $code = 'O';
                        $type = 'off';
                    } elseif (! $isFuture) {
                        $empLeaves = $leaveRequestsByEmp->get($emp->id, collect());
                        $onLeave = $empLeaves->contains(function ($lr) use ($dateStr): bool {
                            return $dateStr >= Carbon::parse($lr->start_date)->toDateString()
                                && $dateStr <= Carbon::parse($lr->end_date)->toDateString();
                        });
                        if ($onLeave) {
                            $code = 'LV';
                            $type = 'leave';
                        }
                    } else {
                        $empLeaves = $leaveRequestsByEmp->get($emp->id, collect());
                        $onLeave = $empLeaves->contains(function ($lr) use ($dateStr): bool {
                            return $dateStr >= Carbon::parse($lr->start_date)->toDateString()
                                && $dateStr <= Carbon::parse($lr->end_date)->toDateString();
                        });
                        if ($onLeave) {
                            $code = 'LV';
                            $type = 'leave';
                        }
                    }
                }

                $cells[] = [
                    'code' => $code,
                    'type' => $type,
                    'is_ot' => $isOt,
                    'is_late' => $isLate,
                ];
            }

            $rows[] = [
                'name' => explode(' ', trim((string) $emp->full_name))[0] ?? $emp->full_name,
                'code' => $emp->employee_id,
                'cells' => $cells,
            ];
        }

        return [
            'days' => $days,
            'rows' => $rows,
        ];
    }

    /**
     * Build the Team attendance mix breakdown from calendar cells (excluding off-days and no-data/future cells).
     *
     * @param  array<string, mixed>  $calendar
     * @return array{total: int, items: array<int, array<string, mixed>>}
     */
    protected function buildAttendanceMix(array $calendar): array
    {
        $definitions = [
            'present' => ['label' => 'Present', 'color' => '#16A34A', 'bg' => '#DCFCE7', 'text' => '#166534'],
            'wfh' => ['label' => 'WFH', 'color' => '#2563EB', 'bg' => '#DBEAFE', 'text' => '#1E40AF'],
            'late' => ['label' => 'Late', 'color' => '#D97706', 'bg' => '#FEF3C7', 'text' => '#92400E'],
            'night' => ['label' => 'Night', 'color' => '#7C3AED', 'bg' => '#EDE9FE', 'text' => '#5B21B6'],
            'leave' => ['label' => 'Leave', 'color' => '#0D9488', 'bg' => '#CCFBF1', 'text' => '#0F766E'],
            'absent' => ['label' => 'Absent', 'color' => '#E3262B', 'bg' => '#FEE2E2', 'text' => '#991B1B'],
            'holiday' => ['label' => 'Holiday', 'color' => '#475569', 'bg' => '#E2E8F0', 'text' => '#334155'],
            'holiday-work' => ['label' => 'Holiday work', 'color' => '#EA580C', 'bg' => '#FFEDD5', 'text' => '#C2410C'],
        ];

        $counts = array_fill_keys(array_keys($definitions), 0);
        foreach ($calendar['rows'] ?? [] as $row) {
            foreach ($row['cells'] ?? [] as $cell) {
                $t = $cell['type'] ?? 'empty';
                if (isset($counts[$t])) {
                    $counts[$t]++;
                }
            }
        }

        $total = array_sum($counts);
        $items = [];
        foreach ($definitions as $key => $meta) {
            $cnt = $counts[$key];
            $pct = $total > 0 ? round(($cnt / $total) * 100, 1) : 0.0;
            $items[] = [
                'key' => $key,
                'label' => $meta['label'],
                'color' => $meta['color'],
                'bg' => $meta['bg'],
                'text' => $meta['text'],
                'count' => $cnt,
                'pct' => $pct,
            ];
        }

        return [
            'total' => $total,
            'items' => $items,
        ];
    }

    /**
     * Build period-over-period comparison rows.
     *
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $previous
     * @return array<int, array<string, string>>
     */
    protected function buildComparisonRows(array $current, array $previous): array
    {
        $fmtDiff = function (float|int $cur, float|int $prev, string $suffix = '', int $decimals = 0): string {
            $diff = $cur - $prev;
            if (abs($diff) < 0.05) {
                return ($decimals > 0 ? '0.0' : '0').$suffix;
            }
            $sign = $diff > 0 ? '+' : '';

            return $sign.($decimals > 0 ? number_format($diff, $decimals, '.', '') : (string) (int) round($diff)).$suffix;
        };

        return [
            [
                'label' => 'Team Attendance %',
                'prev' => number_format($previous['team_attendance_pct'], 1).'%',
                'cur' => number_format($current['team_attendance_pct'], 1).'%',
                'change' => $fmtDiff($current['team_attendance_pct'], $previous['team_attendance_pct'], ' pp', 1),
            ],
            [
                'label' => 'Days Worked',
                'prev' => (string) $previous['days_worked'],
                'cur' => (string) $current['days_worked'],
                'change' => $fmtDiff($current['days_worked'], $previous['days_worked']),
            ],
            [
                'label' => 'Regular Hours',
                'prev' => number_format($previous['regular_hours'], 1).'h',
                'cur' => number_format($current['regular_hours'], 1).'h',
                'change' => $fmtDiff($current['regular_hours'], $previous['regular_hours'], 'h', 1),
            ],
            [
                'label' => 'Overtime Hours',
                'prev' => number_format($previous['overtime_hours'], 1).'h',
                'cur' => number_format($current['overtime_hours'], 1).'h',
                'change' => $fmtDiff($current['overtime_hours'], $previous['overtime_hours'], 'h', 1),
            ],
            [
                'label' => 'Night Days',
                'prev' => (string) $previous['night_days'],
                'cur' => (string) $current['night_days'],
                'change' => $fmtDiff($current['night_days'], $previous['night_days']),
            ],
            [
                'label' => 'Total Working Hours',
                'prev' => number_format($previous['working_hours'], 1).'h',
                'cur' => number_format($current['working_hours'], 1).'h',
                'change' => $fmtDiff($current['working_hours'], $previous['working_hours'], 'h', 1),
            ],
            [
                'label' => 'Leave Days',
                'prev' => (string) $previous['leave_days'],
                'cur' => (string) $current['leave_days'],
                'change' => $fmtDiff($current['leave_days'], $previous['leave_days']),
            ],
            [
                'label' => 'Late Arrivals',
                'prev' => (string) $previous['late_arrivals'],
                'cur' => (string) $current['late_arrivals'],
                'change' => $fmtDiff($current['late_arrivals'], $previous['late_arrivals']),
            ],
            [
                'label' => 'WFH Days',
                'prev' => (string) $previous['wfh_days'],
                'cur' => (string) $current['wfh_days'],
                'change' => $fmtDiff($current['wfh_days'], $previous['wfh_days']),
            ],
        ];
    }
}
