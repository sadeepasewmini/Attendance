<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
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

        // Today's attendance
        $todayAttendances = Attendance::with(['employee.shift', 'shift'])
            ->where('attendance_date', $todayDateStr)
            ->get();

        $presentToday = $todayAttendances->where('status', 'present')->count();
        $lateToday = $todayAttendances->where('status', 'late')->count();
        $absentToday = $todayAttendances->where('status', 'absent')->count();
        $halfDayToday = $todayAttendances->where('status', 'half_day')->count();
        $leaveToday = $todayAttendances->where('status', 'leave')->count();
        $offDayToday = $todayAttendances->where('status', 'off_day')->count();
        $isWeekend = $today->isWeekend();

        // Day vs Night shift employees
        $dayShiftEmployees = Employee::whereHas('shift', function ($q) {
            $q->where('type', 'day');
        })->where('status', 'active')->count();

        $nightShiftEmployees = Employee::whereHas('shift', function ($q) {
            $q->where('type', 'night');
        })->where('status', 'active')->count();

        // Employees currently working (checked in, not checked out yet)
        $currentlyWorking = Attendance::where('attendance_date', $todayDateStr)
            ->whereNotNull('check_in')
            ->whereNull('check_out')
            ->count();

        // Total working hours & overtime today
        $totalWorkingHours = (float) $todayAttendances->sum('working_hours');
        $totalOvertimeHours = (float) $todayAttendances->sum('overtime_hours');

        // Pending leaves
        $pendingLeaves = LeaveRequest::where('status', 'pending')->count();

        // Attendance Percentage - on weekends, expected workday workforce is 0
        $totalExpectedToday = $isWeekend ? 0 : $dayShiftEmployees; // Night shift employees start tonight
        $attendancePercentage = $totalExpectedToday > 0
            ? round((($presentToday + $lateToday + $halfDayToday) / $totalExpectedToday) * 100, 1)
            : 0;

        // Chart 1: 7-Day Attendance Trend
        $trendLabels = [];
        $trendPresent = [];
        $trendLate = [];
        $trendAbsent = [];

        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $dStr = $d->toDateString();
            $trendLabels[] = $d->format('D (M d)');

            $dayRecords = Attendance::where('attendance_date', $dStr)->get();
            $trendPresent[] = $dayRecords->where('status', 'present')->count();
            $trendLate[] = $dayRecords->where('status', 'late')->count();
            $trendAbsent[] = $dayRecords->where('status', 'absent')->count();
        }

        // Chart 2: Day vs Night Shift Attendance (Past 7 days)
        $dayAttendanceCount = Attendance::filterByShift('day')
            ->whereBetween('attendance_date', [$today->copy()->subDays(6)->toDateString(), $todayDateStr])
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();

        $nightAttendanceCount = Attendance::filterByShift('night')
            ->whereBetween('attendance_date', [$today->copy()->subDays(6)->toDateString(), $todayDateStr])
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();

        // Chart 3: Attendance Status distribution today
        $statusDistribution = [
            'present' => $presentToday,
            'late' => $lateToday,
            'absent' => $absentToday,
            'leave' => $leaveToday,
            'half_day' => $halfDayToday,
            'off_day' => $offDayToday,
        ];

        // Chart 4: Overtime Trend (last 7 days)
        $otTrendLabels = [];
        $otTrendHours = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $otTrendLabels[] = $d->format('D (M d)');
            $otTrendHours[] = (float) Overtime::where('date', $d->toDateString())
                ->where('status', 'approved')
                ->sum('overtime_hours');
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

        // Active Month for Monthly Work Summary on Dashboard (defaults to current month, e.g. October)
        $selectedMonth = $request->get('month', $today->format('Y-m'));
        $dashboardMonthlySummary = $this->classificationService->getDashboardMonthlySummary($selectedMonth);

        // Integrated Task Tracker metrics for Admin Overview widget
        $taskMetrics = $this->taskAnalyticsService->getSummaryMetrics();

        // Late Reason Reviews for Dashboard Review Section
        $lateReasonReviews = Attendance::with(['employee', 'shift', 'lateReasonRecordedByUser', 'lateReviewedByUser', 'lateArrivalHistories.changedByUser'])
            ->whereHas('employee')
            ->where(function ($q) {
                $q->whereNotNull('late_reason')
                    ->orWhere('status', 'late')
                    ->orWhere('late_minutes', '>', 0);
            })
            ->latest('attendance_date')
            ->latest('check_in')
            ->take(20)
            ->get();

        $pendingLateReviewsCount = Attendance::whereHas('employee')
            ->where(function ($q) {
                $q->where('status', 'late')
                    ->orWhere('late_minutes', '>', 0)
                    ->orWhereNotNull('late_reason');
            })
            ->where(function ($q) {
                $q->whereNull('late_review_status')
                    ->orWhere('late_review_status', 'pending_review');
            })
            ->count();

        return view('admin.dashboard', compact(
            'totalEmployees',
            'presentToday',
            'lateToday',
            'absentToday',
            'halfDayToday',
            'leaveToday',
            'offDayToday',
            'isWeekend',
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
            'trendAbsent',
            'dayAttendanceCount',
            'nightAttendanceCount',
            'statusDistribution',
            'otTrendLabels',
            'otTrendHours',
            'recentAttendance',
            'shifts',
            'employees',
            'todayDateStr',
            'todayExtraWorks',
            'pendingExtraWorksCount',
            'dashboardMonthlySummary',
            'taskMetrics',
            'lateReasonReviews',
            'pendingLateReviewsCount'
        ));
    }
}
