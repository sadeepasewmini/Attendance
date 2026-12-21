<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ExtraWork;
use App\Models\Holiday;
use App\Models\LateArrivalRequest;
use App\Models\Overtime;
use App\Models\Setting;
use App\Services\AttendanceService;
use App\Services\HolidayService;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService,
        protected WorkTimeClassificationService $classificationService,
        protected HolidayService $holidayService
    ) {}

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

        // Overtime stats (single conditional aggregate query)
        $overtimeAgg = Overtime::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->selectRaw(
                'COALESCE(SUM(overtime_hours), 0) as total_ot,
                COALESCE(SUM(CASE WHEN YEAR(date) = ? AND MONTH(date) = ? THEN overtime_hours ELSE 0 END), 0) as monthly_ot',
                [$today->year, $today->month]
            )
            ->first();
        $totalOvertime = (float) ($overtimeAgg->total_ot ?? 0);
        $monthlyOvertime = (float) ($overtimeAgg->monthly_ot ?? 0);

        $recentOvertimes = Overtime::with('shift')
            ->where('employee_id', $employee->id)
            ->latest('date')
            ->take(5)
            ->get();

        $todayExtraWorks = ExtraWork::where('employee_id', $employee->id)
            ->additionalWork()
            ->whereDate('work_date', $todayStr)
            ->get();

        $recentExtraWorks = ExtraWork::where('employee_id', $employee->id)
            ->additionalWork()
            ->latest('work_date')
            ->take(5)
            ->get();

        $recentWfhRequests = ExtraWork::where('employee_id', $employee->id)
            ->scheduledWfh()
            ->latest('work_date')
            ->take(5)
            ->get();

        $recentLateArrivalRequests = LateArrivalRequest::with('actionedByUser')
            ->where('employee_id', $employee->id)
            ->latest('attendance_date')
            ->latest('id')
            ->take(6)
            ->get();

        $allowWebClock = (bool) Setting::get('allow_employee_web_clock', '1');

        // Active Month for Personal Monthly Work Summary on Dashboard (defaults to current month, e.g. October)
        $selectedMonth = $request->get('month', $today->format('Y-m'));
        $employeeMonthlySummary = $this->classificationService->getEmployeeDashboardMonthlySummary($employee, $selectedMonth);

        $selectedMonthStart = Carbon::parse((strlen($selectedMonth) === 7 ? $selectedMonth.'-01' : $selectedMonth))->startOfMonth();
        $selectedMonthEnd = $selectedMonthStart->copy()->endOfMonth();
        $approvedMonthWfhRecords = ExtraWork::where('employee_id', $employee->id)
            ->scheduledWfh()
            ->where('status', 'approved')
            ->whereBetween('work_date', [$selectedMonthStart->toDateString(), $selectedMonthEnd->toDateString()])
            ->orderBy('work_date')
            ->get();

        $wfhDaysCount = $approvedMonthWfhRecords
            ->where('work_type', 'remote_work')
            ->map(fn ($r) => $r->work_date->toDateString())
            ->unique()
            ->count();
        $hybridDaysCount = $approvedMonthWfhRecords
            ->where('work_type', 'hybrid')
            ->map(fn ($r) => $r->work_date->toDateString())
            ->unique()
            ->count();

        $monthlyWfhSummary = [
            'wfh_days' => max($wfhDaysCount, (int) ($employeeMonthlySummary['full_day_wfh_days'] ?? 0)),
            'hybrid_days' => max($hybridDaysCount, (int) ($employeeMonthlySummary['hybrid_days'] ?? 0)),
            'remote_hours' => max((float) $approvedMonthWfhRecords->sum('duration_hours'), (float) ($employeeMonthlySummary['scheduled_remote_hours'] ?? $employeeMonthlySummary['remote_hours'] ?? 0)),
            'pending_count' => ExtraWork::where('employee_id', $employee->id)->scheduledWfh()->where('status', 'pending')->count(),
            'approved_dates' => $approvedMonthWfhRecords->map(fn ($r) => $r->work_date->format('M d'))->unique()->values()->all(),
        ];

        // Integrated Task Tracker Widget Data
        $assignedTasks = $employee->tasks()
            ->has('project')
            ->with('project')
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->orderByRaw("FIELD(priority, 'urgent', 'high', 'medium', 'low')")
            ->orderBy('due_date')
            ->take(5)
            ->get();

        $assignedProjects = $employee->projects()
            ->active()
            ->take(4)
            ->get();

        $todayDateForTasks = Carbon::today()->toDateString();
        $taskStatsAgg = $employee->tasks()
            ->has('project')
            ->selectRaw(
                "COUNT(*) as total_assigned,
                SUM(CASE WHEN tasks.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN tasks.status NOT IN ('completed', 'cancelled') AND DATE(tasks.due_date) = ? THEN 1 ELSE 0 END) as due_today,
                SUM(CASE WHEN tasks.status NOT IN ('completed', 'cancelled') AND tasks.due_date IS NOT NULL AND tasks.due_date < ? THEN 1 ELSE 0 END) as overdue,
                SUM(CASE WHEN tasks.status = 'completed' THEN 1 ELSE 0 END) as completed",
                [$todayDateForTasks, $todayDateForTasks]
            )
            ->first();

        $taskStats = [
            'total_assigned' => (int) ($taskStatsAgg->total_assigned ?? 0),
            'in_progress' => (int) ($taskStatsAgg->in_progress ?? 0),
            'due_today' => (int) ($taskStatsAgg->due_today ?? 0),
            'overdue' => (int) ($taskStatsAgg->overdue ?? 0),
            'completed' => (int) ($taskStatsAgg->completed ?? 0),
        ];

        // Holiday Calendar Integration
        $upcomingHolidays = $this->holidayService->getUpcomingHolidays(5);
        $todayHoliday = Holiday::getHolidayForDate($todayStr);
        $weekStartStr = $today->copy()->startOfWeek()->toDateString();
        $weekEndStr = $today->copy()->endOfWeek()->toDateString();
        $weekHolidayMap = Holiday::getActiveHolidayMapInRange($weekStartStr, $weekEndStr);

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
            'recentWfhRequests',
            'recentLateArrivalRequests',
            'monthlyWfhSummary',
            'allowWebClock',
            'todayStr',
            'employeeMonthlySummary',
            'assignedTasks',
            'assignedProjects',
            'taskStats',
            'upcomingHolidays',
            'todayHoliday',
            'weekHolidayMap'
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
