<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\AttendanceService;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, AttendanceService $attendanceService, WorkTimeClassificationService $classificationService)
    {
        $today = Carbon::today();
        $attendanceService->ensureDailyAttendanceRecords($today);

        // Filter period resolution
        $period = $request->get('period', 'today');
        $shiftFilter = $request->get('shift_type'); // day, night
        $statusFilter = $request->get('status');     // present, late, absent

        $query = Attendance::with(['employee.shift', 'shift', 'extraWorks'])->whereHas('employee');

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
            $query->filterByShift($shiftFilter);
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
        $dashboardMonthlySummary = $classificationService->getDashboardMonthlySummary($selectedMonth);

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
            'dashboardMonthlySummary',
            'lateReasonReviews',
            'pendingLateReviewsCount'
        ));
    }
}
