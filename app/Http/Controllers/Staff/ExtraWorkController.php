<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExtraWorkController extends Controller
{
    public function index(Request $request): View
    {
        $today = Carbon::today();

        $selectedMonth = $request->get('month', $today->format('Y-m'));
        try {
            $monthCarbon = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        } catch (\Throwable $e) {
            $selectedMonth = $today->format('Y-m');
            $monthCarbon = $today->copy()->startOfMonth();
        }

        $startOfMonth = $monthCarbon->copy()->startOfMonth()->toDateString();
        $endOfMonth = $monthCarbon->copy()->endOfMonth()->toDateString();

        $activeTab = $request->get('tab', 'summary');

        $query = ExtraWork::with(['employee.shift', 'attendance', 'actionedByUser'])
            ->latest('work_date')
            ->latest('id');

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('work_type')) {
            $query->where('work_type', $request->work_type);
        }

        if ($request->filled('date')) {
            $query->whereDate('work_date', $request->date);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('work_date', [$request->start_date, $request->end_date]);
        }

        $extraWorks = $query->paginate(15)->withQueryString();
        $employees = Employee::with('shift')->where('status', 'active')->orderBy('full_name')->get();

        $monthlyAttendances = Attendance::whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
            ->get()
            ->groupBy('employee_id');

        $monthlyExtraWorks = ExtraWork::whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('work_date', [$startOfMonth, $endOfMonth])
            ->get()
            ->groupBy('employee_id');

        $monthlyEmployeeSummary = $employees->map(function ($emp) use ($monthlyAttendances, $monthlyExtraWorks) {
            $attendances = $monthlyAttendances->get($emp->id, collect());
            $works = $monthlyExtraWorks->get($emp->id, collect());

            $officeHours = (float) $attendances->sum('working_hours');
            $officeDays = $attendances->filter(function ($a) {
                return in_array($a->status, ['present', 'late', 'half_day']) || (float) $a->working_hours > 0;
            })->count();

            $approvedRemote = $works->where('work_type', 'remote_work')->where('status', 'approved');
            $remoteHours = (float) $approvedRemote->sum('duration_hours');
            $remoteDays = $approvedRemote->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->unique()->count();

            $approvedOt = $works->where('work_type', 'overtime')->where('status', 'approved');
            $overtimeHours = (float) $approvedOt->sum('duration_hours');
            $overtimeDays = $approvedOt->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->unique()->count();

            $totalExtraHours = round($remoteHours + $overtimeHours, 2);
            $combinedHours = round($officeHours + $totalExtraHours, 2);

            $pendingWorks = $works->where('status', 'pending');
            $pendingCount = $pendingWorks->count();
            $pendingHours = (float) $pendingWorks->sum('duration_hours');

            return [
                'employee' => $emp,
                'office_hours' => $officeHours,
                'office_days' => $officeDays,
                'remote_hours' => $remoteHours,
                'remote_days' => $remoteDays,
                'overtime_hours' => $overtimeHours,
                'overtime_days' => $overtimeDays,
                'total_extra_hours' => $totalExtraHours,
                'combined_hours' => $combinedHours,
                'pending_count' => $pendingCount,
                'pending_hours' => $pendingHours,
                'total_submissions' => $works->count(),
            ];
        });

        if ($request->filled('employee_id')) {
            $filteredSummary = $monthlyEmployeeSummary->where('employee.id', (int) $request->employee_id);
        } else {
            $filteredSummary = $monthlyEmployeeSummary;
        }

        $monthlyStats = [
            'selected_month' => $selectedMonth,
            'month_label' => $monthCarbon->format('F Y'),
            'prev_month' => $monthCarbon->copy()->subMonth()->format('Y-m'),
            'next_month' => $monthCarbon->copy()->addMonth()->format('Y-m'),
            'is_current_month' => $selectedMonth === $today->format('Y-m'),
            'total_office_hours' => (float) $monthlyEmployeeSummary->sum('office_hours'),
            'total_remote_hours' => (float) $monthlyEmployeeSummary->sum('remote_hours'),
            'total_overtime_hours' => (float) $monthlyEmployeeSummary->sum('overtime_hours'),
            'total_extra_hours' => (float) $monthlyEmployeeSummary->sum('total_extra_hours'),
            'grand_total_hours' => (float) $monthlyEmployeeSummary->sum('combined_hours'),
            'total_pending_count' => (int) $monthlyEmployeeSummary->sum('pending_count'),
            'total_pending_hours' => (float) $monthlyEmployeeSummary->sum('pending_hours'),
            'active_employees_count' => $employees->count(),
            'remote_participants_count' => $monthlyEmployeeSummary->filter(fn ($s) => $s['remote_hours'] > 0)->count(),
            'overtime_participants_count' => $monthlyEmployeeSummary->filter(fn ($s) => $s['overtime_hours'] > 0)->count(),
        ];

        $stats = [
            'pending_count' => ExtraWork::where('status', 'pending')->count(),
            'approved_remote_hours' => (float) ExtraWork::where('status', 'approved')
                ->where('work_type', 'remote_work')
                ->sum('duration_hours'),
            'approved_overtime_hours' => (float) ExtraWork::where('status', 'approved')
                ->where('work_type', 'overtime')
                ->sum('duration_hours'),
            'total_approved_hours' => (float) ExtraWork::where('status', 'approved')
                ->sum('duration_hours'),
        ];

        return view('staff.extra_work.index', compact(
            'extraWorks',
            'employees',
            'stats',
            'monthlyStats',
            'filteredSummary',
            'selectedMonth',
            'activeTab'
        ));
    }

    public function show(ExtraWork $extraWork): View
    {
        $extraWork->load(['employee.shift', 'attendance', 'actionedByUser']);

        return view('staff.extra_work.show', compact('extraWork'));
    }
}
