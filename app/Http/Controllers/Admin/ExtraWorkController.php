<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\SystemNotification;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExtraWorkController extends Controller
{
    public function index(Request $request): View
    {
        $today = Carbon::today();

        // Selected month handling (default to current month: YYYY-MM)
        $selectedMonth = $request->get('month', $today->format('Y-m'));
        try {
            $monthCarbon = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        } catch (\Throwable $e) {
            $selectedMonth = $today->format('Y-m');
            $monthCarbon = $today->copy()->startOfMonth();
        }

        $startOfMonth = $monthCarbon->copy()->startOfMonth()->toDateString();
        $endOfMonth = $monthCarbon->copy()->endOfMonth()->toDateString();

        // Active tab: 'summary' (Monthly Work Summary) or 'registry' (Detailed records table)
        $activeTab = $request->get('tab', 'summary');

        // Detailed registry query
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

        // Eager-loaded monthly summary data for all active employees (single batch queries, no N+1)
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

            $rejectedCount = $works->where('status', 'rejected')->count();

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
                'rejected_count' => $rejectedCount,
                'total_submissions' => $works->count(),
            ];
        });

        // Filter employee summary if employee_id is specified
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

        // Overall lifetime stats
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

        return view('admin.extra_work.index', compact(
            'extraWorks',
            'employees',
            'stats',
            'monthlyStats',
            'filteredSummary',
            'selectedMonth',
            'activeTab'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'work_date' => 'required|date',
            'work_type' => 'required|in:remote_work,overtime',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'reason' => 'required|string|max:1000',
            'status' => 'required|in:pending,approved,rejected',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $duration = ExtraWork::calculateDuration($validated['start_time'], $validated['end_time']);

        // Check if an office attendance record exists for this employee on this date
        $attendance = Attendance::where('employee_id', $validated['employee_id'])
            ->whereDate('attendance_date', $validated['work_date'])
            ->first();

        ExtraWork::create([
            'employee_id' => $validated['employee_id'],
            'attendance_id' => $attendance?->id,
            'work_date' => $validated['work_date'],
            'work_type' => $validated['work_type'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'duration_hours' => $duration,
            'reason' => $validated['reason'],
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'actioned_by' => auth()->id(),
            'actioned_at' => $validated['status'] !== 'pending' ? now() : null,
        ]);

        return redirect()->route('admin.extra-work.index')
            ->with('success', 'Extra work record created successfully.');
    }

    public function updateStatus(Request $request, ExtraWork $extraWork): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $extraWork->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $extraWork->admin_notes,
            'actioned_by' => auth()->id(),
            'actioned_at' => now(),
        ]);

        // Send system notification to employee if they have a linked user
        if ($extraWork->employee && $extraWork->employee->user_id) {
            $label = $extraWork->type_badge['label'];
            SystemNotification::create([
                'user_id' => $extraWork->employee->user_id,
                'type' => $validated['status'] === 'approved' ? 'extra_work_approved' : 'extra_work_rejected',
                'title' => "Extra Work ({$label}) {$validated['status']}",
                'message' => "Your extra work submission for {$extraWork->work_date->format('M d, Y')} ({$extraWork->formatted_duration}) has been {$validated['status']} by Admin.",
                'is_read' => false,
            ]);
        }

        return redirect()->back()
            ->with('success', "Extra work record has been {$validated['status']}.");
    }

    public function destroy(ExtraWork $extraWork): RedirectResponse
    {
        $extraWork->delete();

        return redirect()->route('admin.extra-work.index')
            ->with('success', 'Extra work record deleted successfully.');
    }
}
