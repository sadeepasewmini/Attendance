<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $type = $request->get('type', 'attendance');
        $startDate = $request->get('start_date', Carbon::today()->subDays(14)->toDateString());
        $endDate = $request->get('end_date', Carbon::today()->toDateString());
        $employeeId = $request->get('employee_id');
        $shiftId = $request->get('shift_id');
        $status = $request->get('status');

        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::all();

        $data = [];

        switch ($type) {
            case 'late':
                $q = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('late_minutes', '>', 0)
                    ->latest('attendance_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->where('shift_id', $shiftId);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'absence':
                $q = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('status', 'absent')
                    ->latest('attendance_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->where('shift_id', $shiftId);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'overtime':
                $q = Overtime::with(['employee', 'shift'])
                    ->whereBetween('date', [$startDate, $endDate])
                    ->latest('date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->where('shift_id', $shiftId);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'leave':
                $q = LeaveRequest::with(['employee', 'leaveType'])
                    ->where(function ($query) use ($startDate, $endDate) {
                        $query->whereBetween('start_date', [$startDate, $endDate])
                            ->orWhereBetween('end_date', [$startDate, $endDate]);
                    })
                    ->latest('start_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($status) {
                    $q->where('status', $status);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'attendance':
            default:
                $q = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->latest('attendance_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->where('shift_id', $shiftId);
                }
                if ($status) {
                    $q->where('status', $status);
                }
                $data = $q->paginate(15)->withQueryString();
                break;
        }

        return view('admin.reports.index', compact(
            'type',
            'startDate',
            'endDate',
            'employeeId',
            'shiftId',
            'status',
            'employees',
            'shifts',
            'data'
        ));
    }

    /**
     * End of Month Report: Complete Monthly Work Summary of all employees in one sheet.
     */
    public function monthly(Request $request)
    {
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $parsedDate = Carbon::parse($month.'-01');
        $startOfMonth = $parsedDate->copy()->startOfMonth()->toDateString();
        $endOfMonth = $parsedDate->copy()->endOfMonth()->toDateString();

        $daysInMonth = $parsedDate->daysInMonth;
        $totalWorkingDaysInMonth = 0;
        $totalWeekendDaysInMonth = 0;
        $curDate = $parsedDate->copy()->startOfMonth();
        $endOfMonthObj = $parsedDate->copy()->endOfMonth();
        while ($curDate->lte($endOfMonthObj)) {
            if ($curDate->isWeekend()) {
                $totalWeekendDaysInMonth++;
            } else {
                $totalWorkingDaysInMonth++;
            }
            $curDate->addDay();
        }

        $search = $request->get('search');
        $shiftId = $request->get('shift_id');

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

        $attendancesInMonth = Attendance::whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
            ->get()
            ->groupBy('employee_id');

        $extraWorksInMonth = ExtraWork::whereBetween('work_date', [$startOfMonth, $endOfMonth])
            ->get()
            ->groupBy('employee_id');

        $leaveRequestsInMonth = LeaveRequest::where('status', 'approved')
            ->where(function ($q) use ($startOfMonth, $endOfMonth) {
                $q->whereBetween('start_date', [$startOfMonth, $endOfMonth])
                    ->orWhereBetween('end_date', [$startOfMonth, $endOfMonth])
                    ->orWhere(function ($sub) use ($startOfMonth, $endOfMonth) {
                        $sub->where('start_date', '<=', $startOfMonth)
                            ->where('end_date', '>=', $endOfMonth);
                    });
            })
            ->get()
            ->groupBy('employee_id');

        $summary = $employees->map(function ($emp) use ($parsedDate, $totalWorkingDaysInMonth, $attendancesInMonth, $extraWorksInMonth, $leaveRequestsInMonth) {
            $attendances = $attendancesInMonth->get($emp->id, collect());
            $empExtraWorks = $extraWorksInMonth->get($emp->id, collect());
            $empLeaves = $leaveRequestsInMonth->get($emp->id, collect());

            $shift = $emp->shift;
            $shiftDuration = $shift ? (float) $shift->expected_work_hours : 8.0;
            if ($shiftDuration <= 0) {
                $shiftDuration = 8.0;
            }
            $expectedHours = round($totalWorkingDaysInMonth * $shiftDuration, 1);

            $daysPresent = $attendances->where('status', 'present')->count();
            $daysLate = $attendances->where('status', 'late')->count();
            $daysHalfDay = $attendances->where('status', 'half_day')->count();
            $daysAbsent = $attendances->where('status', 'absent')->count();
            $daysOff = $attendances->where('status', 'off_day')->count();

            $attLeaveCount = $attendances->where('status', 'leave')->count();
            $reqLeaveDays = (float) $empLeaves->sum('days');
            $daysLeave = max($attLeaveCount, (int) round($reqLeaveDays));

            $daysWorked = $attendances->filter(function ($a) {
                return in_array($a->status, ['present', 'late', 'half_day']) || ! is_null($a->check_in) || (float) $a->working_hours > 0;
            })->count();

            $totalHours = round((float) $attendances->sum('working_hours'), 2);
            $shiftOvertime = round((float) $attendances->sum('overtime_hours'), 2);
            $totalLateMinutes = (int) $attendances->sum('late_minutes');

            // Remote & Extra Work aggregation
            $approvedExtraWorks = $empExtraWorks->where('status', 'approved');
            $remoteWorkHours = (float) $approvedExtraWorks->where('work_type', 'remote_work')->sum('duration_hours');
            $remoteWorkDays = $approvedExtraWorks->where('work_type', 'remote_work')->pluck('work_date')->unique()->count();
            $extraOtHours = (float) $approvedExtraWorks->where('work_type', 'overtime')->sum('duration_hours');
            $totalApprovedExtraHours = (float) $approvedExtraWorks->sum('duration_hours');
            $pendingExtraHours = (float) $empExtraWorks->where('status', 'pending')->sum('duration_hours');
            $pendingExtraCount = (int) $empExtraWorks->where('status', 'pending')->count();
            $combinedTotalHours = round($totalHours + $totalApprovedExtraHours, 2);
            $totalOvertime = round($shiftOvertime + $extraOtHours, 2);

            // Detailed daily records for Section 9 Modal / Side Drawer
            $dailyRecords = [];
            $cur = $parsedDate->copy()->startOfMonth();
            $end = $parsedDate->copy()->endOfMonth();
            $attByDate = $attendances->keyBy(function ($a) {
                return Carbon::parse($a->attendance_date)->toDateString();
            });
            $extraByDate = $empExtraWorks->groupBy(function ($ew) {
                return Carbon::parse($ew->work_date)->toDateString();
            });

            while ($cur->lte($end)) {
                $dateStr = $cur->toDateString();
                $isWeekend = $cur->isWeekend();
                $att = $attByDate->get($dateStr);
                $dayExtra = $extraByDate->get($dateStr, collect());

                if ($att) {
                    $status = $att->status;
                    $checkIn = $att->formatted_check_in;
                    $checkOut = $att->formatted_check_out;
                    $wHours = (float) $att->working_hours;
                    $otHours = (float) $att->overtime_hours;
                    $lateMin = (int) $att->late_minutes;
                    $notes = $att->notes;
                } elseif ($isWeekend) {
                    $status = 'off_day';
                    $checkIn = null;
                    $checkOut = null;
                    $wHours = 0;
                    $otHours = 0;
                    $lateMin = 0;
                    $notes = 'Weekend Off';
                } else {
                    $onLeave = $empLeaves->contains(function ($lr) use ($dateStr) {
                        return $dateStr >= Carbon::parse($lr->start_date)->toDateString()
                            && $dateStr <= Carbon::parse($lr->end_date)->toDateString();
                    });
                    if ($onLeave) {
                        $status = 'leave';
                        $notes = 'Approved Leave';
                    } elseif ($cur->isPast()) {
                        $status = 'absent';
                        $notes = 'Unexcused Absence';
                    } else {
                        $status = 'scheduled';
                        $notes = 'Upcoming Scheduled Workday';
                    }
                    $checkIn = null;
                    $checkOut = null;
                    $wHours = 0;
                    $otHours = 0;
                    $lateMin = 0;
                }

                $dayRemote = (float) $dayExtra->where('status', 'approved')->where('work_type', 'remote_work')->sum('duration_hours');
                $dayExtraOt = (float) $dayExtra->where('status', 'approved')->where('work_type', 'overtime')->sum('duration_hours');

                $dailyRecords[] = [
                    'date' => $dateStr,
                    'day' => $cur->format('d'),
                    'day_name' => $cur->format('D'),
                    'full_date' => $cur->format('M d, Y'),
                    'is_weekend' => $isWeekend,
                    'status' => $status,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'working_hours' => $wHours,
                    'remote_hours' => $dayRemote,
                    'overtime_hours' => round($otHours + $dayExtraOt, 2),
                    'late_minutes' => $lateMin,
                    'notes' => $notes,
                ];

                $cur->addDay();
            }

            return [
                'employee' => $emp,
                'shift_name' => $shift ? $shift->name : 'Unassigned',
                'shift_type' => $shift ? $shift->type : 'day',
                'shift_time' => $shift ? "{$shift->formatted_start_time} - {$shift->formatted_end_time}" : '09:00 AM - 05:00 PM',
                'shift_duration' => $shiftDuration,
                'working_days' => $totalWorkingDaysInMonth,
                'expected_hours' => $expectedHours,
                'days_worked' => $daysWorked,
                'days_present' => $daysPresent,
                'days_late' => $daysLate,
                'days_half_day' => $daysHalfDay,
                'days_absent' => $daysAbsent,
                'days_leave' => $daysLeave,
                'days_off' => $daysOff,
                'total_hours' => $totalHours,
                'shift_overtime' => $shiftOvertime,
                'total_overtime' => $totalOvertime,
                'total_late_minutes' => $totalLateMinutes,
                'total_records' => $attendances->count(),
                'remote_work_hours' => $remoteWorkHours,
                'remote_work_days' => $remoteWorkDays,
                'extra_ot_hours' => $extraOtHours,
                'total_approved_extra_hours' => $totalApprovedExtraHours,
                'pending_extra_hours' => $pendingExtraHours,
                'pending_extra_count' => $pendingExtraCount,
                'combined_total_hours' => $combinedTotalHours,
                'extra_works' => $empExtraWorks,
                'daily_records' => $dailyRecords,
            ];
        });

        $totalWorkforce = $employees->count();
        $totalWorkforceExpectedHours = round($summary->sum('expected_hours'), 1);
        $totalCumulativeHours = round($summary->sum('total_hours'), 1);
        $totalDaysWorkedAll = $summary->sum('days_worked');
        $totalLateDaysAll = $summary->sum('days_late');
        $totalAbsentDaysAll = $summary->sum('days_absent');
        $totalLeaveDaysAll = $summary->sum('days_leave');
        $totalOvertimeAll = round($summary->sum('total_overtime'), 1);
        $avgDaysWorked = $totalWorkforce > 0 ? round($totalDaysWorkedAll / $totalWorkforce, 1) : 0;
        $avgHoursPerEmp = $totalWorkforce > 0 ? round($totalCumulativeHours / $totalWorkforce, 1) : 0;

        // Workforce Extra Work Totals
        $totalApprovedRemoteHoursAll = round((float) $summary->sum('remote_work_hours'), 1);
        $totalApprovedExtraOtHoursAll = round((float) $summary->sum('extra_ot_hours'), 1);
        $totalApprovedExtraHoursAll = round((float) $summary->sum('total_approved_extra_hours'), 1);
        $totalPendingExtraCountAll = (int) $summary->sum('pending_extra_count');
        $totalPendingExtraHoursAll = round((float) $summary->sum('pending_extra_hours'), 1);
        $grandTotalHoursAll = round($totalCumulativeHours + $totalApprovedExtraHoursAll, 1);
        $employeesWithExtraWork = $summary->filter(fn ($r) => $r['extra_works']->isNotEmpty())->count();

        $shifts = Shift::all();

        return view('admin.reports.monthly', compact(
            'month',
            'parsedDate',
            'daysInMonth',
            'totalWorkingDaysInMonth',
            'totalWeekendDaysInMonth',
            'summary',
            'shifts',
            'totalWorkforce',
            'totalWorkforceExpectedHours',
            'totalCumulativeHours',
            'totalDaysWorkedAll',
            'totalLateDaysAll',
            'totalAbsentDaysAll',
            'totalLeaveDaysAll',
            'totalOvertimeAll',
            'avgDaysWorked',
            'avgHoursPerEmp',
            'totalApprovedRemoteHoursAll',
            'totalApprovedExtraOtHoursAll',
            'totalApprovedExtraHoursAll',
            'totalPendingExtraCountAll',
            'totalPendingExtraHoursAll',
            'grandTotalHoursAll',
            'employeesWithExtraWork',
            'search',
            'shiftId'
        ));
    }

    /**
     * Export Monthly Work Summary as CSV.
     */
    public function exportMonthly(Request $request): StreamedResponse
    {
        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $parsedDate = Carbon::parse($month.'-01');
        $startOfMonth = $parsedDate->copy()->startOfMonth()->toDateString();
        $endOfMonth = $parsedDate->copy()->endOfMonth()->toDateString();

        $filename = "monthly_work_summary_{$month}.csv";

        return new StreamedResponse(function () use ($parsedDate, $startOfMonth, $endOfMonth) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            $daysInMonth = $parsedDate->daysInMonth;
            $totalWorkingDaysInMonth = 0;
            $curDate = $parsedDate->copy()->startOfMonth();
            $endOfMonthObj = $parsedDate->copy()->endOfMonth();
            while ($curDate->lte($endOfMonthObj)) {
                if (! $curDate->isWeekend()) {
                    $totalWorkingDaysInMonth++;
                }
                $curDate->addDay();
            }

            fputcsv($handle, [
                'Employee ID',
                'Employee Name',
                'Assigned Shift',
                'Month',
                'Working Days',
                'Expected Hours',
                'Days Worked',
                'Office Hours Worked',
                'Approved Remote Work Hours',
                'Approved Extra OT Hours',
                'Total Approved Extra Hours',
                'Combined Productive Hours',
                'Pending Extra Work Hours',
                'Days Present (On-Time)',
                'Days Late',
                'Days Absent',
                'Weekend / Off Days',
                'Approved Leave Days',
                'Shift Overtime Hours',
                'Total Late Minutes',
            ]);

            $employees = Employee::with('shift')->where('status', 'active')->orderBy('full_name')->get();

            foreach ($employees as $emp) {
                $attendances = Attendance::where('employee_id', $emp->id)
                    ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
                    ->get();

                $shift = $emp->shift;
                $shiftDuration = $shift ? (float) $shift->expected_work_hours : 8.0;
                if ($shiftDuration <= 0) {
                    $shiftDuration = 8.0;
                }
                $expectedHours = round($totalWorkingDaysInMonth * $shiftDuration, 1);

                $daysWorked = $attendances->filter(function ($a) {
                    return in_array($a->status, ['present', 'late', 'half_day']) || ! is_null($a->check_in) || (float) $a->working_hours > 0;
                })->count();

                $totalHours = (float) $attendances->sum('working_hours');
                $daysPresent = $attendances->where('status', 'present')->count();
                $daysLate = $attendances->where('status', 'late')->count();
                $daysAbsent = $attendances->where('status', 'absent')->count();
                $daysOff = $attendances->where('status', 'off_day')->count();
                $daysLeave = $attendances->where('status', 'leave')->count();
                $totalOvertime = (float) $attendances->sum('overtime_hours');
                $totalLateMinutes = (int) $attendances->sum('late_minutes');

                $empExtraWorks = ExtraWork::where('employee_id', $emp->id)
                    ->whereBetween('work_date', [$startOfMonth, $endOfMonth])
                    ->get();
                $approvedExtraWorks = $empExtraWorks->where('status', 'approved');
                $remoteWorkHours = (float) $approvedExtraWorks->where('work_type', 'remote_work')->sum('duration_hours');
                $extraOtHours = (float) $approvedExtraWorks->where('work_type', 'overtime')->sum('duration_hours');
                $totalApprovedExtraHours = (float) $approvedExtraWorks->sum('duration_hours');
                $pendingExtraHours = (float) $empExtraWorks->where('status', 'pending')->sum('duration_hours');
                $combinedTotalHours = round($totalHours + $totalApprovedExtraHours, 2);

                fputcsv($handle, [
                    $emp->employee_id,
                    $emp->full_name,
                    $emp->shift ? $emp->shift->name : 'N/A',
                    $parsedDate->format('F Y'),
                    $totalWorkingDaysInMonth,
                    number_format($expectedHours, 1),
                    $daysWorked,
                    number_format($totalHours, 2),
                    number_format($remoteWorkHours, 2),
                    number_format($extraOtHours, 2),
                    number_format($totalApprovedExtraHours, 2),
                    number_format($combinedTotalHours, 2),
                    number_format($pendingExtraHours, 2),
                    $daysPresent,
                    $daysLate,
                    $daysAbsent,
                    $daysOff,
                    $daysLeave,
                    number_format($totalOvertime, 2),
                    $totalLateMinutes,
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $type = $request->get('type', 'attendance');
        $startDate = $request->get('start_date', Carbon::today()->subDays(14)->toDateString());
        $endDate = $request->get('end_date', Carbon::today()->toDateString());
        $employeeId = $request->get('employee_id');
        $shiftId = $request->get('shift_id');
        $status = $request->get('status');

        $filename = "{$type}_report_{$startDate}_to_{$endDate}.csv";

        return new StreamedResponse(function () use ($type, $startDate, $endDate, $employeeId, $shiftId, $status) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            if ($type === 'late') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Shift', 'Date', 'Expected Check-in', 'Actual Check-in', 'Late (Minutes)', 'Notes']);
                $records = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('late_minutes', '>', 0)
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
                    ->get();

                foreach ($records as $r) {
                    $expected = Carbon::parse($r->shift->start_time)->format('h:i A');
                    $actual = $r->check_in ? $r->check_in->format('h:i A') : 'N/A';
                    fputcsv($handle, [
                        $r->employee->employee_id ?? 'N/A',
                        $r->employee->full_name ?? 'N/A',
                        $r->shift->name ?? 'N/A',
                        $r->attendance_date->format('Y-m-d'),
                        $expected,
                        $actual,
                        $r->late_minutes,
                        $r->notes ?? '',
                    ]);
                }
            } elseif ($type === 'absence') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Shift', 'Date', 'Status', 'Notes']);
                $records = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('status', 'absent')
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee->employee_id ?? 'N/A',
                        $r->employee->full_name ?? 'N/A',
                        $r->shift->name ?? 'N/A',
                        $r->attendance_date->format('Y-m-d'),
                        'Absent',
                        $r->notes ?? '',
                    ]);
                }
            } elseif ($type === 'overtime') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Shift', 'Date', 'Regular Hours', 'Overtime Hours', 'Reason', 'Status']);
                $records = Overtime::with(['employee', 'shift'])
                    ->whereBetween('date', [$startDate, $endDate])
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee->employee_id ?? 'N/A',
                        $r->employee->full_name ?? 'N/A',
                        $r->shift->name ?? 'N/A',
                        $r->date->format('Y-m-d'),
                        $r->regular_hours,
                        $r->overtime_hours,
                        $r->reason ?? '',
                        ucfirst($r->status),
                    ]);
                }
            } elseif ($type === 'leave') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Leave Type', 'Start Date', 'End Date', 'Days', 'Reason', 'Status', 'Admin Notes']);
                $records = LeaveRequest::with(['employee', 'leaveType'])
                    ->where(function ($query) use ($startDate, $endDate) {
                        $query->whereBetween('start_date', [$startDate, $endDate])
                            ->orWhereBetween('end_date', [$startDate, $endDate]);
                    })
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee->employee_id ?? 'N/A',
                        $r->employee->full_name ?? 'N/A',
                        $r->leaveType->name ?? 'N/A',
                        $r->start_date->format('Y-m-d'),
                        $r->end_date->format('Y-m-d'),
                        $r->days,
                        $r->reason,
                        ucfirst($r->status),
                        $r->admin_notes ?? '',
                    ]);
                }
            } else {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Shift', 'Date', 'Check-In', 'Check-Out', 'Working Hours', 'Late (Mins)', 'Early Dep (Mins)', 'Overtime Hours', 'Status', 'Notes']);
                $records = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->where('shift_id', $shiftId))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee->employee_id ?? 'N/A',
                        $r->employee->full_name ?? 'N/A',
                        $r->shift->name ?? 'N/A',
                        $r->attendance_date->format('Y-m-d'),
                        $r->check_in ? $r->check_in->format('Y-m-d h:i A') : '',
                        $r->check_out ? $r->check_out->format('Y-m-d h:i A') : '',
                        $r->working_hours,
                        $r->late_minutes,
                        $r->early_departure_minutes,
                        $r->overtime_hours,
                        ucfirst($r->status),
                        $r->notes ?? '',
                    ]);
                }
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
