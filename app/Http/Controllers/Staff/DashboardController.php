<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\LeaveRequest;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, AttendanceService $attendanceService)
    {
        $today = Carbon::today();
        $attendanceService->ensureDailyAttendanceRecords($today);

        // Filter period resolution
        $period = $request->get('period', 'today');
        $shiftFilter = $request->get('shift_type'); // day, night
        $statusFilter = $request->get('status');     // present, late, absent

        $query = Attendance::with(['employee.shift', 'shift', 'extraWorks']);

        switch ($period) {
            case 'yesterday':
                $targetDate = $today->copy()->subDay()->toDateString();
                $query->where('attendance_date', $targetDate);
                $periodLabel = 'Yesterday ('.$targetDate.')';
                break;
            case 'this_week':
                $start = $today->copy()->startOfWeek()->toDateString();
                $end = $today->toDateString();
                $query->whereBetween('attendance_date', [$start, $end]);
                $periodLabel = 'This Week ('.$start.' to '.$end.')';
                break;
            case 'this_month':
                $start = $today->copy()->startOfMonth()->toDateString();
                $end = $today->toDateString();
                $query->whereBetween('attendance_date', [$start, $end]);
                $periodLabel = 'This Month ('.$start.' to '.$end.')';
                break;
            case 'today':
            default:
                $query->where('attendance_date', $today->toDateString());
                $periodLabel = 'Today ('.$today->toDateString().')';
                break;
        }

        if ($shiftFilter) {
            $query->whereHas('shift', fn ($q) => $q->where('type', $shiftFilter));
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $filteredAttendance = $query->latest('attendance_date')->paginate(15)->withQueryString();

        // High level monitoring metrics
        $totalEmployees = Employee::where('status', 'active')->count();

        $todayDateStr = $today->toDateString();
        $todayRecords = Attendance::where('attendance_date', $todayDateStr)->get();

        $presentCount = $todayRecords->where('status', 'present')->count();
        $lateCount = $todayRecords->where('status', 'late')->count();
        $absentCount = $todayRecords->where('status', 'absent')->count();

        $dayShiftCount = Employee::whereHas('shift', fn ($q) => $q->where('type', 'day'))->where('status', 'active')->count();
        $nightShiftCount = Employee::whereHas('shift', fn ($q) => $q->where('type', 'night'))->where('status', 'active')->count();

        $currentlyWorking = Attendance::where('attendance_date', $todayDateStr)
            ->whereNotNull('check_in')
            ->whereNull('check_out')
            ->count();

        $recentAttendance = Attendance::with(['employee', 'shift'])
            ->latest('created_at')
            ->take(8)
            ->get();

        $pendingLeaves = LeaveRequest::where('status', 'pending')->count();
        $totalOvertimeHours = (float) $todayRecords->sum('overtime_hours');
        $attendancePercentage = $dayShiftCount > 0
            ? round((($presentCount + $lateCount) / $dayShiftCount) * 100, 1)
            : 0;

        $statusDistribution = [
            'present' => $presentCount,
            'late' => $lateCount,
            'absent' => $absentCount,
        ];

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

        return view('staff.dashboard', compact(
            'period',
            'periodLabel',
            'shiftFilter',
            'statusFilter',
            'filteredAttendance',
            'totalEmployees',
            'presentCount',
            'lateCount',
            'absentCount',
            'dayShiftCount',
            'nightShiftCount',
            'currentlyWorking',
            'pendingLeaves',
            'totalOvertimeHours',
            'attendancePercentage',
            'recentAttendance',
            'todayDateStr',
            'statusDistribution',
            'dashboardMonthlySummary'
        ));
    }
}
