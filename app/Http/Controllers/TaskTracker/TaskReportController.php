<?php

namespace App\Http\Controllers\TaskTracker;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaskReportController extends Controller
{
    public function __construct(
        protected TaskAnalyticsService $analyticsService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['project_id', 'employee_id', 'status', 'priority', 'date_from', 'date_to']);

        $metrics = $this->analyticsService->getSummaryMetrics($user, $filters);
        $chartData = $this->analyticsService->getChartData($user, $filters);

        $projects = Project::active()->orderBy('name')->get();
        $employees = Employee::orderBy('full_name')->get();

        $tasks = Task::with(['project', 'assignee'])
            ->when($filters['project_id'] ?? null, fn ($q, $p) => $q->where('project_id', $p))
            ->when($filters['employee_id'] ?? null, fn ($q, $e) => $q->where('assigned_to', $e))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['priority'] ?? null, fn ($q, $pr) => $q->where('priority', $pr))
            ->when($filters['date_from'] ?? null, fn ($q, $df) => $q->whereDate('due_date', '>=', $df))
            ->when($filters['date_to'] ?? null, fn ($q, $dt) => $q->whereDate('due_date', '<=', $dt))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('tasks.reports.index', [
            'metrics' => $metrics,
            'chartData' => $chartData,
            'tasks' => $tasks,
            'projects' => $projects,
            'employees' => $employees,
            'filters' => $filters,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $filters = $request->only(['project_id', 'employee_id', 'status', 'priority', 'date_from', 'date_to']);

        $tasks = Task::with(['project', 'assignee', 'creator'])
            ->when($filters['project_id'] ?? null, fn ($q, $p) => $q->where('project_id', $p))
            ->when($filters['employee_id'] ?? null, fn ($q, $e) => $q->where('assigned_to', $e))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
            ->when($filters['priority'] ?? null, fn ($q, $pr) => $q->where('priority', $pr))
            ->when($filters['date_from'] ?? null, fn ($q, $df) => $q->whereDate('due_date', '>=', $df))
            ->when($filters['date_to'] ?? null, fn ($q, $dt) => $q->whereDate('due_date', '<=', $dt))
            ->orderBy('project_id')
            ->orderBy('id')
            ->get();

        $fileName = 'task_report_'.now()->format('Y_m_d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($tasks) {
            $handle = fopen('php://output', 'w');

            // Header row
            fputcsv($handle, [
                'Task Code',
                'Title',
                'Project Code',
                'Project Name',
                'Assignee',
                'Priority',
                'Status',
                'Progress %',
                'Estimated Hours',
                'Actual Hours',
                'Due Date',
                'Completed At',
                'Blocker Reason',
            ]);

            foreach ($tasks as $task) {
                fputcsv($handle, [
                    $task->task_code,
                    $task->title,
                    $task->project?->code ?? 'N/A',
                    $task->project?->name ?? 'N/A',
                    $task->assignee?->full_name ?? 'Unassigned',
                    ucfirst($task->priority),
                    $task->status_label,
                    $task->progress_percent.'%',
                    $task->estimated_hours,
                    $task->actual_hours,
                    $task->due_date ? $task->due_date->format('Y-m-d') : 'N/A',
                    $task->completed_at ? $task->completed_at->format('Y-m-d H:i') : 'N/A',
                    $task->blocker_reason ?? '',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    public function monthlySummary(Request $request): View
    {
        $user = $request->user();
        $filters = $request->only(['month', 'project_id', 'search']);
        $summary = $this->analyticsService->getMonthlyProjectSummary($user, $filters);
        $projects = Project::active()->orderBy('name')->get();

        return view('tasks.reports.monthly_summary', [
            'summary' => $summary,
            'projects' => $projects,
            'filters' => $filters,
        ]);
    }

    public function exportMonthlySummaryCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $filters = $request->only(['month', 'project_id', 'search']);
        $summary = $this->analyticsService->getMonthlyProjectSummary($user, $filters);

        $fileName = 'monthly_project_summary_'.($filters['month'] ?? now()->format('Y-m')).'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($summary) {
            $handle = fopen('php://output', 'w');

            // Header row
            fputcsv($handle, [
                'Employee ID',
                'Employee Name',
                'Active Projects',
                'Total Tasks',
                'Completed Tasks',
                'In Progress',
                'Pending Tasks',
                'Overdue Tasks',
                'Blocked Tasks',
                'Pending Reviews',
                'Completion Rate %',
            ]);

            foreach ($summary['rows'] as $row) {
                fputcsv($handle, [
                    $row['employee']->employee_id,
                    $row['employee']->full_name,
                    $row['active_projects'],
                    $row['total_tasks'],
                    $row['completed_tasks'],
                    $row['in_progress'],
                    $row['pending_tasks'],
                    $row['overdue_tasks'],
                    $row['blocked_tasks'],
                    $row['pending_reviews'],
                    $row['completion_rate'].'%',
                ]);
            }

            // Totals row
            fputcsv($handle, [
                'TOTALS',
                'All Employees',
                $summary['totals']['active_projects'],
                $summary['totals']['total_tasks'],
                $summary['totals']['completed_tasks'],
                $summary['totals']['in_progress'],
                $summary['totals']['pending_tasks'],
                $summary['totals']['overdue_tasks'],
                $summary['totals']['blocked_tasks'],
                $summary['totals']['pending_reviews'],
                $summary['totals']['completion_rate'].'%',
            ]);

            fclose($handle);
        }, 200, $headers);
    }
}
