<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ExtraWork;
use App\Models\Overtime;
use App\Models\Setting;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    protected AttendanceService $attendanceService;

    public function __construct(AttendanceService $attendanceService)
    {
        $this->attendanceService = $attendanceService;
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $employee = $user->employee;

        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $employee->load('shift');
        $today = Carbon::today();
        $this->attendanceService->ensureDailyAttendanceRecords($today);
        $todayStr = $today->toDateString();

        // Today's attendance record
        $todayAttendance = Attendance::where('employee_id', $employee->id)
            ->where('attendance_date', $todayStr)
            ->first();

        // For night shift, check if there's an active attendance from yesterday night
        if (! $todayAttendance && $employee->shift && $employee->shift->crossesMidnight()) {
            $yesterdayStr = $today->copy()->subDay()->toDateString();
            $yesterdayAttendance = Attendance::where('employee_id', $employee->id)
                ->where('attendance_date', $yesterdayStr)
                ->first();
            if ($yesterdayAttendance && ! $yesterdayAttendance->check_out) {
                $todayAttendance = $yesterdayAttendance;
            }
        }

        // Recent personal attendance history
        $recentAttendances = Attendance::with('shift')
            ->where('employee_id', $employee->id)
            ->latest('attendance_date')
            ->take(7)
            ->get();

        // Leave stats
        $totalQuota = $employee->total_leave_quota;
        $usedLeave = $employee->used_leave_days;
        $remainingLeave = $employee->remaining_leave_days;

        $recentLeaves = $employee->leaveRequests()
            ->with('leaveType')
            ->latest('start_date')
            ->take(5)
            ->get();

        // Overtime stats
        $totalOvertime = (float) Overtime::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->sum('overtime_hours');

        $monthlyOvertime = (float) Overtime::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->whereYear('date', $today->year)
            ->whereMonth('date', $today->month)
            ->sum('overtime_hours');

        $recentOvertimes = Overtime::with('shift')
            ->where('employee_id', $employee->id)
            ->latest('date')
            ->take(5)
            ->get();

        $todayExtraWorks = ExtraWork::where('employee_id', $employee->id)
            ->whereDate('work_date', $todayStr)
            ->get();

        $recentExtraWorks = ExtraWork::where('employee_id', $employee->id)
            ->latest('work_date')
            ->take(5)
            ->get();

        $allowWebClock = (bool) Setting::get('allow_employee_web_clock', '1');

        // Active Month for Personal Monthly Work Summary on Dashboard (defaults to current month, e.g. October)
        $selectedMonth = $request->get('month', $today->format('Y-m'));
        $parsedMonth = Carbon::parse($selectedMonth.'-01');
        $startOfMonth = $parsedMonth->copy()->startOfMonth()->toDateString();
        $endOfMonth = $parsedMonth->copy()->endOfMonth()->toDateString();

        // Working days count
        $monthWorkingDays = 0;
        $monthWeekendDays = 0;
        $curMDate = $parsedMonth->copy()->startOfMonth();
        $endMDateObj = $parsedMonth->copy()->endOfMonth();
        while ($curMDate->lte($endMDateObj)) {
            if ($curMDate->isWeekend()) {
                $monthWeekendDays++;
            } else {
                $monthWorkingDays++;
            }
            $curMDate->addDay();
        }

        $monthAttendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
            ->get();

        $daysWorked = $monthAttendances->filter(function ($a) {
            return in_array($a->status, ['present', 'late', 'half_day']) || ! is_null($a->check_in) || (float) $a->working_hours > 0;
        })->count();

        $officeHours = (float) $monthAttendances->sum('working_hours');
        $daysPresent = $monthAttendances->where('status', 'present')->count();
        $daysLate = $monthAttendances->where('status', 'late')->count();
        $daysHalfDay = $monthAttendances->where('status', 'half_day')->count();
        $daysAbsent = $monthAttendances->where('status', 'absent')->count();
        $daysLeave = $monthAttendances->where('status', 'leave')->count();
        $totalOvertimeMonth = (float) $monthAttendances->sum('overtime_hours');

        // Extra & Remote Work
        $monthExtraWorks = ExtraWork::where('employee_id', $employee->id)
            ->whereBetween('work_date', [$startOfMonth, $endOfMonth])
            ->get();

        $approvedExtraWorks = $monthExtraWorks->where('status', 'approved');
        $remoteHours = (float) $approvedExtraWorks->where('work_type', 'remote_work')->sum('duration_hours');
        $extraOtHours = (float) $approvedExtraWorks->where('work_type', 'overtime')->sum('duration_hours');
        $totalApprovedExtra = $remoteHours + $extraOtHours;
        $pendingExtraCount = $monthExtraWorks->where('status', 'pending')->count();
        $pendingExtraHours = (float) $monthExtraWorks->where('status', 'pending')->sum('duration_hours');
        $grandTotalHours = round($officeHours + $totalApprovedExtra, 2);

        $expectedHours = $monthWorkingDays * 8.0;
        $completionPct = $monthWorkingDays > 0 ? round(($daysWorked / $monthWorkingDays) * 100, 1) : 0;
        $hoursPct = $expectedHours > 0 ? round(($officeHours / $expectedHours) * 100, 1) : 0;
        $grandHoursPct = $expectedHours > 0 ? round(($grandTotalHours / $expectedHours) * 100, 1) : 0;
        $punctualityRate = $daysWorked > 0 ? round(($daysPresent / $daysWorked) * 100, 1) : 0;

        $employeeMonthlySummary = [
            'month' => $selectedMonth,
            'label' => $parsedMonth->format('F Y'),
            'prev_month' => $parsedMonth->copy()->subMonth()->format('Y-m'),
            'next_month' => $parsedMonth->copy()->addMonth()->format('Y-m'),
            'working_days' => $monthWorkingDays,
            'weekend_days' => $monthWeekendDays,
            'days_worked' => $daysWorked,
            'office_hours' => $officeHours,
            'remote_hours' => $remoteHours,
            'extra_ot_hours' => $extraOtHours,
            'extra_hours' => $totalApprovedExtra,
            'pending_extra_count' => $pendingExtraCount,
            'pending_extra_hours' => $pendingExtraHours,
            'grand_total_hours' => $grandTotalHours,
            'overtime_hours' => $totalOvertimeMonth,
            'days_present' => $daysPresent,
            'days_late' => $daysLate,
            'days_half_day' => $daysHalfDay,
            'days_absent' => $daysAbsent,
            'days_leave' => $daysLeave,
            'expected_hours' => $expectedHours,
            'completion_pct' => $completionPct,
            'hours_pct' => $hoursPct,
            'grand_hours_pct' => $grandHoursPct,
            'punctuality_rate' => $punctualityRate,
        ];

        return view('employee.dashboard', compact(
            'employee',
            'todayAttendance',
            'recentAttendances',
            'totalQuota',
            'usedLeave',
            'remainingLeave',
            'recentLeaves',
            'totalOvertime',
            'monthlyOvertime',
            'recentOvertimes',
            'todayExtraWorks',
            'recentExtraWorks',
            'allowWebClock',
            'todayStr',
            'employeeMonthlySummary'
        ));
    }

    public function clockIn(Request $request)
    {
        abort(403, 'Unauthorized action. Only administrators can mark attendance.');
    }

    public function clockOut(Request $request)
    {
        abort(403, 'Unauthorized action. Only administrators can mark attendance.');
    }
}
