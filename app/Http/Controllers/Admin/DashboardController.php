<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Holiday;
use App\Models\LateArrivalRequest;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Shift;
use App\Services\AttendanceService;
use App\Services\TaskAnalyticsService;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService,
        protected WorkTimeClassificationService $classificationService,
        protected TaskAnalyticsService $taskAnalyticsService
    ) {}

    public function index(Request $request)
    {
        $today = $request->filled('date')
            ? Carbon::parse($request->get('date'))
            : Carbon::today();
        $todayDateStr = $today->toDateString();

        // Ensure all active employees have attendance records for today / selected date
        $this->attendanceService->ensureDailyAttendanceRecords($today);

        $totalEmployees = Employee::where('status', 'active')->count();

        // Today's attendance (scoped to active employees)
        $todayAttendances = Attendance::with(['employee.shift', 'shift'])
            ->whereHas('employee', function ($q) {
                $q->where('status', 'active');
            })
            ->where('attendance_date', $todayDateStr)
            ->get();

        $presentToday = $todayAttendances->where('status', 'present')->count();
        $lateToday = $todayAttendances->where('status', 'late')->count();
        $absentToday = $todayAttendances->where('status', 'absent')->count();
        $halfDayToday = $todayAttendances->where('status', 'half_day')->count();
        $leaveToday = $todayAttendances->where('status', 'leave')->count();
        $offDayToday = $todayAttendances->where('status', 'off_day')->count();
        $wfhToday = $todayAttendances->where('status', 'wfh')->count();
        $hybridToday = $todayAttendances->where('status', 'hybrid')->count();
        $holidayWorkedToday = $todayAttendances->where('status', 'holiday_worked')->count();
        $isWeekend = $today->isWeekend();
        $todayHoliday = Holiday::getHolidayForDate($todayDateStr);

        // Day vs Night shift employees (single grouped query)
        $shiftEmployeeCounts = Employee::query()
            ->join('shifts', 'employees.assigned_shift_id', '=', 'shifts.id')
            ->where('employees.status', 'active')
            ->selectRaw('shifts.type, COUNT(*) as cnt')
            ->groupBy('shifts.type')
            ->pluck('cnt', 'type');
        $dayShiftEmployees = (int) $shiftEmployeeCounts->get('day', 0);
        $nightShiftEmployees = (int) $shiftEmployeeCounts->get('night', 0);

        // Employees currently working (derived from $todayAttendances active collection)
        $currentlyWorking = $todayAttendances->filter(
            fn ($att) => ! is_null($att->check_in) && is_null($att->check_out)
        )->count();

        // Total working hours & overtime today
        $totalWorkingHours = (float) $todayAttendances->sum('working_hours');
        $totalOvertimeHours = (float) $todayAttendances->sum('overtime_hours');

        // Pending leaves
        $pendingLeaves = LeaveRequest::where('status', 'pending')->count();

        // Attendance Percentage - on weekends or active holidays, expected workday workforce is 0, capped at 100%
        $totalExpectedToday = ($isWeekend || $todayHoliday) ? 0 : $dayShiftEmployees; // Night shift employees start tonight
        $attendancePercentage = $totalExpectedToday > 0
            ? min(100.0, round((($presentToday + $lateToday + $halfDayToday) / $totalExpectedToday) * 100, 1))
            : 0;

        // Chart 1: 7-Day Attendance Trend (office check-ins & leaves only; exclude WFH/remote)
        $sevenDaysStartStr = $today->copy()->subDays(6)->toDateString();
        $trendGrouped = Attendance::query()
            ->selectRaw('DATE(attendance_date) as att_date, status, COUNT(*) as cnt')
            ->whereBetween('attendance_date', [$sevenDaysStartStr, $todayDateStr])
            ->where(function ($q): void {
                $q->whereNull('work_location')
                    ->orWhere('work_location', '!=', 'remote');
            })
            ->where(function ($q): void {
                $q->where('status', 'leave')
                    ->orWhereNotNull('check_in')
                    ->orWhere('working_hours', '>', 0);
            })
            ->groupBy('att_date', 'status')
            ->get()
            ->groupBy('att_date');

        $trendLabels = [];
        $trendPresent = [];
        $trendLate = [];
        $trendLeave = [];

        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $dStr = $d->toDateString();
            $dayMap = ($trendGrouped->get($dStr) ?? collect())->pluck('cnt', 'status');
            $trendLabels[] = $d->format('D (M d)');
            $trendPresent[] = (int) $dayMap->get('present', 0);
            $trendLate[] = (int) $dayMap->get('late', 0);
            $trendLeave[] = (int) $dayMap->get('leave', 0);
        }

        // Chart 2: Day vs Night Shift Attendance (Past 7 days, single grouped query)
        $shiftAttendanceCounts = Attendance::query()
            ->join('shifts', 'attendance.shift_id', '=', 'shifts.id')
            ->whereBetween('attendance.attendance_date', [$sevenDaysStartStr, $todayDateStr])
            ->whereIn('attendance.status', ['present', 'late', 'half_day'])
            ->selectRaw('shifts.type, COUNT(*) as cnt')
            ->groupBy('shifts.type')
            ->pluck('cnt', 'type');
        $dayAttendanceCount = (int) $shiftAttendanceCounts->get('day', 0);
        $nightAttendanceCount = (int) $shiftAttendanceCounts->get('night', 0);

        // Chart 3: Attendance Status distribution today
        $statusDistribution = [
            'present' => $presentToday,
            'late' => $lateToday,
            'absent' => $absentToday,
            'leave' => $leaveToday,
            'off_day' => $offDayToday,
            'wfh' => $wfhToday,
            'hybrid' => $hybridToday,
            'holiday_worked' => $holidayWorkedToday,
        ];

        // Chart 4: Overtime Trend (last 7 days, single grouped query)
        $otGrouped = Overtime::query()
            ->selectRaw('DATE(date) as ot_date, COALESCE(SUM(overtime_hours), 0) as total_hours')
            ->whereBetween('date', [$sevenDaysStartStr, $todayDateStr])
            ->where('status', 'approved')
            ->groupBy('ot_date')
            ->pluck('total_hours', 'ot_date');

        $otTrendLabels = [];
        $otTrendHours = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $otTrendLabels[] = $d->format('D (M d)');
            $otTrendHours[] = (float) ($otGrouped->get($d->toDateString()) ?? 0);
        }

        // Recent Today's Attendance Table (Filtered if needed)
        $query = Attendance::with(['employee', 'shift', 'extraWorks'])
            ->whereHas('employee')
            ->where('attendance_date', $todayDateStr)
            ->orderByRaw('CASE WHEN check_in IS NOT NULL THEN 0 ELSE 1 END')
            ->latest('check_in')
            ->orderBy('employee_id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('shift_id')) {
            $query->filterByShift($request->shift_id);
        }

        $recentAttendance = $query->paginate(15)->withQueryString();
        $shifts = Shift::where('status', 'active')->get();
        $employees = Employee::where('status', 'active')->with('shift')->get();

        $todayExtraWorks = ExtraWork::with(['employee', 'actionedByUser'])
            ->whereDate('work_date', $todayDateStr)
            ->get();
        $pendingExtraWorksCount = ExtraWork::where('status', 'pending')->count();

        $additionalWorkTypes = ['after_hours_remote', 'after_hours_office', 'weekend_remote', 'weekend_office', 'overtime', 'night_work', 'weekend'];
        $todayAdditionalWorks = $todayExtraWorks->whereIn('work_type', $additionalWorkTypes);
        $ahrTodayCount = $todayAdditionalWorks->where('work_type', 'after_hours_remote')->where('status', 'approved')->count();
        $ahoTodayCount = $todayAdditionalWorks->where('work_type', 'after_hours_office')->where('status', 'approved')->count();
        $wrTodayCount = $todayAdditionalWorks->where('work_type', 'weekend_remote')->where('status', 'approved')->count();
        $woTodayCount = $todayAdditionalWorks->where('work_type', 'weekend_office')->where('status', 'approved')->count();
        $pendingAdditionalWorkCount = ExtraWork::additionalWork()->where('status', 'pending')->count();
        $approvedAdditionalHoursToday = round((float) $todayAdditionalWorks->where('status', 'approved')->sum('duration_hours'), 2);
        $pendingLateArrivalCount = LateArrivalRequest::where('status', 'pending')->count();
        $recentLateArrivalRequests = LateArrivalRequest::with('employee')
            ->whereHas('employee')
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->latest('created_at')
            ->take(5)
            ->get();

        // Active Month for Monthly Work Summary on Dashboard (defaults to current month, e.g. October)
        $selectedMonth = $request->get('month', $today->format('Y-m'));
        $dashboardMonthlySummary = $this->classificationService->getDashboardMonthlySummary($selectedMonth);

        // Integrated Task Tracker metrics for Admin Overview widget
        $taskMetrics = $this->taskAnalyticsService->getSummaryMetrics();
        $todayAttendancesByEmployee = $todayAttendances->keyBy('employee_id');

        return view('admin.dashboard', compact(
            'totalEmployees',
            'presentToday',
            'lateToday',
            'absentToday',
            'halfDayToday',
            'leaveToday',
            'offDayToday',
            'wfhToday',
            'hybridToday',
            'holidayWorkedToday',
            'isWeekend',
            'todayHoliday',
            'dayShiftEmployees',
            'nightShiftEmployees',
            'currentlyWorking',
            'totalWorkingHours',
            'totalOvertimeHours',
            'pendingLeaves',
            'attendancePercentage',
            'trendLabels',
            'trendPresent',
            'trendLate',
            'trendLeave',
            'dayAttendanceCount',
            'nightAttendanceCount',
            'statusDistribution',
            'otTrendLabels',
            'otTrendHours',
            'recentAttendance',
            'shifts',
            'employees',
            'todayDateStr',
            'todayAttendancesByEmployee',
            'todayExtraWorks',
            'pendingExtraWorksCount',
            'ahrTodayCount',
            'ahoTodayCount',
            'wrTodayCount',
            'woTodayCount',
            'pendingAdditionalWorkCount',
            'approvedAdditionalHoursToday',
            'pendingLateArrivalCount',
            'recentLateArrivalRequests',
            'dashboardMonthlySummary',
            'taskMetrics'
        ));
    }
}
