<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ExtraWork;
use App\Models\SystemNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExtraWorkController extends Controller
{
    public function index(Request $request): View
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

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

        $query = ExtraWork::with('actionedByUser')
            ->where('employee_id', $employee->id)
            ->latest('work_date')
            ->latest('id');

        if ($request->filled('filter_month')) {
            $query->whereBetween('work_date', [$startOfMonth, $endOfMonth]);
        }

        $extraWorks = $query->paginate(10)->withQueryString();

        // Today's office attendance for quick reference
        $todayAttendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->first();

        // Employee's attendances in selected month
        $monthlyAttendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', [$startOfMonth, $endOfMonth])
            ->get();

        $monthlyOfficeHours = (float) $monthlyAttendances->sum('working_hours');
        $monthlyOfficeDays = $monthlyAttendances->filter(function ($a) {
            return in_array($a->status, ['present', 'late', 'half_day']) || (float) $a->working_hours > 0;
        })->count();

        // Employee's extra works in selected month
        $monthlyExtraWorks = ExtraWork::where('employee_id', $employee->id)
            ->whereBetween('work_date', [$startOfMonth, $endOfMonth])
            ->get();

        $monthlyApprovedRemote = $monthlyExtraWorks->where('work_type', 'remote_work')->where('status', 'approved');
        $monthlyRemoteHours = (float) $monthlyApprovedRemote->sum('duration_hours');
        $monthlyRemoteDays = $monthlyApprovedRemote->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->unique()->count();

        $monthlyApprovedOt = $monthlyExtraWorks->where('work_type', 'overtime')->where('status', 'approved');
        $monthlyOvertimeHours = (float) $monthlyApprovedOt->sum('duration_hours');
        $monthlyOvertimeDays = $monthlyApprovedOt->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->unique()->count();

        $monthlyTotalExtraHours = round($monthlyRemoteHours + $monthlyOvertimeHours, 2);
        $monthlyCombinedHours = round($monthlyOfficeHours + $monthlyTotalExtraHours, 2);

        $monthlyPendingWorks = $monthlyExtraWorks->where('status', 'pending');
        $monthlyPendingCount = $monthlyPendingWorks->count();
        $monthlyPendingHours = (float) $monthlyPendingWorks->sum('duration_hours');

        $monthlyStats = [
            'selected_month' => $selectedMonth,
            'month_label' => $monthCarbon->format('F Y'),
            'prev_month' => $monthCarbon->copy()->subMonth()->format('Y-m'),
            'next_month' => $monthCarbon->copy()->addMonth()->format('Y-m'),
            'is_current_month' => $selectedMonth === $today->format('Y-m'),
            'office_hours' => $monthlyOfficeHours,
            'office_days' => $monthlyOfficeDays,
            'remote_hours' => $monthlyRemoteHours,
            'remote_days' => $monthlyRemoteDays,
            'overtime_hours' => $monthlyOvertimeHours,
            'overtime_days' => $monthlyOvertimeDays,
            'total_extra_hours' => $monthlyTotalExtraHours,
            'combined_hours' => $monthlyCombinedHours,
            'pending_count' => $monthlyPendingCount,
            'pending_hours' => $monthlyPendingHours,
            'submissions_count' => $monthlyExtraWorks->count(),
            'monthly_extra_works' => $monthlyExtraWorks,
        ];

        $stats = [
            'pending_count' => ExtraWork::where('employee_id', $employee->id)->where('status', 'pending')->count(),
            'approved_remote_hours' => (float) ExtraWork::where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->where('work_type', 'remote_work')
                ->sum('duration_hours'),
            'approved_overtime_hours' => (float) ExtraWork::where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->where('work_type', 'overtime')
                ->sum('duration_hours'),
            'total_approved_hours' => (float) ExtraWork::where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->sum('duration_hours'),
        ];

        return view('employee.extra_work.index', compact(
            'employee',
            'extraWorks',
            'todayAttendance',
            'stats',
            'monthlyStats',
            'selectedMonth'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $validated = $request->validate([
            'work_date' => 'required|date|before_or_equal:today',
            'work_type' => 'required|in:remote_work,overtime',
            'start_time' => 'required',
            'end_time' => 'required',
            'reason' => 'required|string|max:1000',
        ]);

        $duration = ExtraWork::calculateDuration($validated['start_time'], $validated['end_time']);

        if ($duration <= 0) {
            return back()->withErrors(['end_time' => 'End time must be different from start time to record work duration.'])->withInput();
        }

        // Link with office attendance record if one exists on that date
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $validated['work_date'])
            ->first();

        $extraWork = ExtraWork::create([
            'employee_id' => $employee->id,
            'attendance_id' => $attendance?->id,
            'work_date' => $validated['work_date'],
            'work_type' => $validated['work_type'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'duration_hours' => $duration,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        // Send notification to all admin users
        $adminUsers = User::where('role', 'admin')->get();
        $typeLabel = $extraWork->type_badge['label'];

        foreach ($adminUsers as $admin) {
            SystemNotification::create([
                'user_id' => $admin->id,
                'type' => 'extra_work_submitted',
                'title' => "New Extra Work: {$employee->full_name}",
                'message' => "{$employee->full_name} submitted {$typeLabel} for {$extraWork->work_date->format('M d, Y')} ({$extraWork->formatted_duration}). Awaiting review.",
                'is_read' => false,
            ]);
        }

        return redirect()->back()
            ->with('success', 'Extra work record submitted successfully. Awaiting administrator review.');
    }
}
