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
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(protected AttendanceService $attendanceService) {}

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
        $dayAttendanceCount = Attendance::whereHas('shift', fn ($q) => $q->where('type', 'day'))
            ->whereBetween('attendance_date', [$today->copy()->subDays(6)->toDateString(), $todayDateStr])
            ->whereIn('status', ['present', 'late'])
            ->count();

        $nightAttendanceCount = Attendance::whereHas('shift', fn ($q) => $q->where('type', 'night'))
            ->whereBetween('attendance_date', [$today->copy()->subDays(6)->toDateString(), $todayDateStr])
            ->whereIn('status', ['present', 'late'])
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
            ->where('attendance_date', $todayDateStr)
            ->orderByRaw('CASE WHEN check_in IS NOT NULL THEN 0 ELSE 1 END')
            ->latest('check_in')
            ->orderBy('employee_id');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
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
        $parsedMonth = Carbon::parse($selectedMonth.'-01');
        $startOfMonth = $parsedMonth->copy()->startOfMonth()->toDateString();
        $endOfMonth = $parsedMonth->copy()->endOfMonth()->toDateString();

        // Month working days (Mon-Fri)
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

        $monthAttendances = Attendance::whereBetween('attendance_date', [$startOfMonth, $endOfMonth])->get();
        $monthDaysWorked = $monthAttendances->filter(function ($a) {
            return in_array($a->status, ['present', 'late', 'half_day']) || ! is_null($a->check_in) || (float) $a->working_hours > 0;
        })->count();
        $monthOfficeHours = (float) $monthAttendances->sum('working_hours');
        $monthOvertimeHours = (float) $monthAttendances->sum('overtime_hours');
        $monthPresent = $monthAttendances->where('status', 'present')->count();
        $monthLate = $monthAttendances->where('status', 'late')->count();
        $monthAbsent = $monthAttendances->where('status', 'absent')->count();
        $monthLeave = $monthAttendances->where('status', 'leave')->count();

        // Extra & Remote Work in Month
        $monthExtraWorks = ExtraWork::whereBetween('work_date', [$startOfMonth, $endOfMonth])->get();
        $monthRemoteHours = (float) $monthExtraWorks->where('status', 'approved')->where('work_type', 'remote_work')->sum('duration_hours');
        $monthExtraOtHours = (float) $monthExtraWorks->where('status', 'approved')->where('work_type', 'overtime')->sum('duration_hours');
        $monthApprovedExtraHours = $monthRemoteHours + $monthExtraOtHours;
        $monthPendingExtraCount = $monthExtraWorks->where('status', 'pending')->count();
        $monthGrandTotalHours = $monthOfficeHours + $monthApprovedExtraHours;

        $workforceCapacity = max(1, $totalEmployees * $monthWorkingDays);
        $monthAttendanceRate = round(($monthDaysWorked / $workforceCapacity) * 100, 1);
        $monthPunctualityRate = $monthDaysWorked > 0 ? round(($monthPresent / $monthDaysWorked) * 100, 1) : 0;

        $dashboardMonthlySummary = [
            'month' => $selectedMonth,
            'label' => $parsedMonth->format('F Y'),
            'prev_month' => $parsedMonth->copy()->subMonth()->format('Y-m'),
            'next_month' => $parsedMonth->copy()->addMonth()->format('Y-m'),
            'working_days' => $monthWorkingDays,
            'weekend_days' => $monthWeekendDays,
            'days_worked' => $monthDaysWorked,
            'office_hours' => $monthOfficeHours,
            'remote_hours' => $monthRemoteHours,
            'extra_ot_hours' => $monthExtraOtHours,
            'extra_hours' => $monthApprovedExtraHours,
            'pending_extra_count' => $monthPendingExtraCount,
            'grand_total_hours' => $monthGrandTotalHours,
            'overtime_hours' => $monthOvertimeHours,
            'present_count' => $monthPresent,
            'late_count' => $monthLate,
            'absent_count' => $monthAbsent,
            'leave_count' => $monthLeave,
            'attendance_rate' => $monthAttendanceRate,
            'punctuality_rate' => $monthPunctualityRate,
        ];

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
            'dashboardMonthlySummary'
        ));
    }
}
