<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Finance\FinanceAuditLog;
use App\Models\LeaveRequest;
use App\Models\Project;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\Task;
use App\Models\User;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SuperAdminSummaryController extends Controller
{
    public function __construct(
        protected WorkTimeClassificationService $classificationService
    ) {}

    /**
     * 1. MAIN: Super Admin Dashboard Summary
     */
    public function dashboard(Request $request): View
    {
        $today = Carbon::today();
        $todayDateStr = $today->toDateString();

        // 11 Core KPI Figures
        $totalEmployees = Employee::count();
        $totalStaff = Staff::count();
        $presentToday = Attendance::whereDate('attendance_date', $todayDateStr)
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();
        $absentToday = Attendance::whereDate('attendance_date', $todayDateStr)
            ->where('status', 'absent')
            ->count();
        $leaveToday = Attendance::whereDate('attendance_date', $todayDateStr)
            ->where('status', 'leave')
            ->count();
        $pendingLeaveRequests = LeaveRequest::where('status', 'pending')->count();
        $pendingExtraWorkRequests = ExtraWork::where('status', 'pending')->count();
        $activeProjects = Project::whereIn('status', ['active', 'in_progress'])->count();
        $totalTasks = Task::count();
        $completedTasks = Task::where('status', 'completed')->count();
        $pendingTasks = Task::whereIn('status', ['pending', 'todo', 'in_progress', 'review'])->count();

        // Additional supporting metrics for overview cards
        $totalProjects = Project::count();
        $overdueTasks = Task::where('due_date', '<', now())->where('status', '!=', 'completed')->count();
        $taskProgress = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0;

        // 7-Day Attendance Trend
        $trendLabels = [];
        $trendPresent = [];
        $trendLate = [];
        $trendAbsent = [];
        $trendLeave = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->copy()->subDays($i);
            $dStr = $d->toDateString();
            $trendLabels[] = $d->format('D (M d)');
            $trendPresent[] = Attendance::whereDate('attendance_date', $dStr)->where('status', 'present')->count();
            $trendLate[] = Attendance::whereDate('attendance_date', $dStr)->where('status', 'late')->count();
            $trendAbsent[] = Attendance::whereDate('attendance_date', $dStr)->where('status', 'absent')->count();
            $trendLeave[] = Attendance::whereDate('attendance_date', $dStr)->where('status', 'leave')->count();
        }

        // Shift distribution
        $dayShiftCount = Attendance::filterByShift('day')
            ->whereDate('attendance_date', $todayDateStr)
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();
        $nightShiftCount = Attendance::filterByShift('night')
            ->whereDate('attendance_date', $todayDateStr)
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();

        // Recent read-only requests snapshot
        $recentLeaves = LeaveRequest::with(['employee', 'leaveType'])
            ->latest()
            ->take(4)
            ->get();
        $recentExtraWorks = ExtraWork::with('employee')
            ->latest()
            ->take(4)
            ->get();

        return view('super_admin.dashboard', compact(
            'totalEmployees',
            'totalStaff',
            'presentToday',
            'absentToday',
            'leaveToday',
            'pendingLeaveRequests',
            'pendingExtraWorkRequests',
            'activeProjects',
            'totalProjects',
            'totalTasks',
            'completedTasks',
            'pendingTasks',
            'overdueTasks',
            'taskProgress',
            'trendLabels',
            'trendPresent',
            'trendLate',
            'trendAbsent',
            'trendLeave',
            'dayShiftCount',
            'nightShiftCount',
            'recentLeaves',
            'recentExtraWorks',
            'todayDateStr'
        ));
    }

    /**
     * 2. MAIN: Attendance Summary
     */
    public function attendanceSummary(Request $request): View
    {
        $selectedDate = $request->get('date', Carbon::today()->toDateString());
        $dateObj = Carbon::parse($selectedDate);

        // Daily counts
        $totalDaily = Attendance::whereDate('attendance_date', $selectedDate)->count();
        $presentCount = Attendance::whereDate('attendance_date', $selectedDate)
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();
        $absentCount = Attendance::whereDate('attendance_date', $selectedDate)
            ->where('status', 'absent')
            ->count();
        $lateCount = Attendance::whereDate('attendance_date', $selectedDate)
            ->where('late_minutes', '>', 0)
            ->count();
        $leaveCount = Attendance::whereDate('attendance_date', $selectedDate)
            ->where('status', 'leave')
            ->count();

        // Office vs Remote
        $officeCount = Attendance::whereDate('attendance_date', $selectedDate)
            ->where(function ($q) {
                $q->whereNull('work_location')->orWhere('work_location', 'office');
            })
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();
        $remoteCount = Attendance::whereDate('attendance_date', $selectedDate)
            ->where('work_location', 'remote')
            ->count();

        // Day vs Night Shift Summary
        $dayShiftCount = Attendance::filterByShift('day')
            ->whereDate('attendance_date', $selectedDate)
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();
        $nightShiftCount = Attendance::filterByShift('night')
            ->whereDate('attendance_date', $selectedDate)
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();

        // Read-only attendance list
        $attendances = Attendance::with(['employee', 'shift'])
            ->whereDate('attendance_date', $selectedDate)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->whereHas('employee', function ($eq) use ($request) {
                    $eq->where('full_name', 'like', '%'.$request->search.'%')
                        ->orWhere('employee_id', 'like', '%'.$request->search.'%');
                });
            })
            ->orderByRaw('CASE WHEN check_in IS NOT NULL THEN 0 ELSE 1 END')
            ->latest('check_in')
            ->paginate(15)
            ->withQueryString();

        return view('super_admin.attendance_summary', compact(
            'selectedDate',
            'totalDaily',
            'presentCount',
            'absentCount',
            'lateCount',
            'leaveCount',
            'officeCount',
            'remoteCount',
            'dayShiftCount',
            'nightShiftCount',
            'attendances'
        ));
    }

    /**
     * 3. MAIN: Workforce Summary
     */
    public function workforceSummary(Request $request): View
    {
        $totalActiveEmployees = Employee::where('status', 'active')->count();
        $totalInactiveEmployees = Employee::where('status', '!=', 'active')->count();
        $totalStaff = Staff::count();

        // Availability Today
        $today = Carbon::today()->toDateString();
        $presentToday = Attendance::whereDate('attendance_date', $today)
            ->whereIn('status', ['present', 'late', 'half_day'])
            ->count();
        $onLeaveToday = Attendance::whereDate('attendance_date', $today)
            ->where('status', 'leave')
            ->count();
        $absentToday = Attendance::whereDate('attendance_date', $today)
            ->where('status', 'absent')
            ->count();
        $offDayToday = Attendance::whereDate('attendance_date', $today)
            ->where('status', 'off_day')
            ->count();

        // Distribution by Department / Role
        $departmentDistribution = Employee::where('status', 'active')
            ->select('job_position', DB::raw('count(*) as count'))
            ->whereNotNull('job_position')
            ->groupBy('job_position')
            ->orderByDesc('count')
            ->get();

        // Distribution by Shift
        $shiftDistribution = Employee::where('status', 'active')
            ->select('assigned_shift_id', DB::raw('count(*) as count'))
            ->with('shift')
            ->groupBy('assigned_shift_id')
            ->get();

        // Read-only workforce directory (No sensitive personal/salary data)
        $employees = Employee::with('shift')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('job_position'), fn ($q) => $q->where('job_position', $request->job_position))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where(function ($sub) use ($request) {
                    $sub->where('full_name', 'like', '%'.$request->search.'%')
                        ->orWhere('employee_id', 'like', '%'.$request->search.'%')
                        ->orWhere('job_position', 'like', '%'.$request->search.'%');
                });
            })
            ->orderBy('full_name')
            ->paginate(15)
            ->withQueryString();

        $departments = Employee::whereNotNull('job_position')->distinct()->pluck('job_position');

        return view('super_admin.workforce_summary', compact(
            'totalActiveEmployees',
            'totalInactiveEmployees',
            'totalStaff',
            'presentToday',
            'onLeaveToday',
            'absentToday',
            'offDayToday',
            'departmentDistribution',
            'shiftDistribution',
            'employees',
            'departments'
        ));
    }

    /**
     * 4. OPERATIONS: Leaves & Extra Work Summary
     */
    public function leavesExtraWorkSummary(Request $request): View
    {
        // Leave request metrics
        $pendingLeaves = LeaveRequest::where('status', 'pending')->count();
        $approvedLeaves = LeaveRequest::where('status', 'approved')->count();
        $rejectedLeaves = LeaveRequest::where('status', 'rejected')->count();

        // Extra work metrics
        $pendingExtraWork = ExtraWork::where('status', 'pending')->count();
        $approvedExtraWork = ExtraWork::where('status', 'approved')->count();
        $rejectedExtraWork = ExtraWork::where('status', 'rejected')->count();

        // Read-only list of recent leave requests
        $leaveRequests = LeaveRequest::with(['employee', 'leaveType'])
            ->when($request->filled('leave_status'), fn ($q) => $q->where('status', $request->leave_status))
            ->latest()
            ->paginate(10, ['*'], 'leaves_page')
            ->withQueryString();

        // Read-only list of recent extra work requests
        $extraWorks = ExtraWork::with('employee')
            ->when($request->filled('extra_status'), fn ($q) => $q->where('status', $request->extra_status))
            ->latest()
            ->paginate(10, ['*'], 'extra_page')
            ->withQueryString();

        return view('super_admin.leaves_extra_work_summary', compact(
            'pendingLeaves',
            'approvedLeaves',
            'rejectedLeaves',
            'pendingExtraWork',
            'approvedExtraWork',
            'rejectedExtraWork',
            'leaveRequests',
            'extraWorks'
        ));
    }

    /**
     * 5. OPERATIONS: Audits & Reports Summary
     */
    public function auditsReportsSummary(Request $request): View
    {
        // Monthly attendance overview
        $currentMonth = Carbon::now()->format('Y-m');
        $monthlySummary = $this->classificationService->getDashboardMonthlySummary($currentMonth);

        // Operational non-financial audit activity log
        $recentAuditActivities = FinanceAuditLog::with('user')
            ->where('module', 'not like', '%finance%')
            ->where('module', 'not like', '%payroll%')
            ->where('module', 'not like', '%salary%')
            ->latest()
            ->take(12)
            ->get();

        // If no non-financial audits exist, provide clean system activity
        $recentUsers = User::latest('last_login_at')->whereNotNull('last_login_at')->take(6)->get();

        return view('super_admin.audits_reports_summary', compact(
            'monthlySummary',
            'recentAuditActivities',
            'recentUsers',
            'currentMonth'
        ));
    }

    /**
     * 6. PROJECTS & TASKS: Task Tracker Summary
     */
    public function tasksSummary(Request $request): View
    {
        $totalTasks = Task::count();
        $activeTasks = Task::where('status', '!=', 'completed')->count();
        $completedTasks = Task::where('status', 'completed')->count();
        $pendingTasks = Task::whereIn('status', ['pending', 'todo', 'in_progress', 'review'])->count();
        $overdueTasks = Task::where('due_date', '<', now())->where('status', '!=', 'completed')->count();
        $taskProgress = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0;

        // Read-only tasks list
        $tasks = Task::with(['project', 'assignee'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->priority))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where(function ($sq) use ($request) {
                    $sq->where('title', 'like', '%'.$request->search.'%')
                        ->orWhere('task_code', 'like', '%'.$request->search.'%');
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('super_admin.tasks_summary', compact(
            'totalTasks',
            'activeTasks',
            'completedTasks',
            'pendingTasks',
            'overdueTasks',
            'taskProgress',
            'tasks'
        ));
    }

    /**
     * 7. PROJECTS & TASKS: Project Progress Summary
     */
    public function projectsSummary(Request $request): View
    {
        $totalProjects = Project::count();
        $activeProjects = Project::whereIn('status', ['active', 'in_progress'])->count();
        $completedProjects = Project::where('status', 'completed')->count();
        $onHoldProjects = Project::where('status', 'on_hold')->count();

        // Read-only projects list with task progress
        $projects = Project::with(['leader', 'members'])
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($q) => $q->where('status', 'completed'),
            ])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->where('name', 'like', '%'.$request->search.'%')
                    ->orWhere('project_code', 'like', '%'.$request->search.'%');
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('super_admin.projects_summary', compact(
            'totalProjects',
            'activeProjects',
            'completedProjects',
            'onHoldProjects',
            'projects'
        ));
    }

    /**
     * 8. SETTINGS: System Settings Overview (Read-only, no mutations)
     */
    public function settingsOverview(): View
    {
        $appInfo = [
            'name' => config('app.name', 'Inscript Workforce & Attendance'),
            'env' => config('app.env', 'production'),
            'debug' => config('app.debug') ? 'Enabled' : 'Disabled',
            'timezone' => config('app.timezone', 'Asia/Colombo'),
            'url' => config('app.url', 'http://localhost'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'db_connection' => config('database.default'),
            'cache_driver' => config('cache.default'),
        ];

        $shiftRules = Shift::where('status', 'active')->get();

        return view('super_admin.settings_overview', compact(
            'appInfo',
            'shiftRules'
        ));
    }
}
