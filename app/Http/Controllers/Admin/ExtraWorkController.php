<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\WorkFromHomeController;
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

        $query = ExtraWork::with(['employee.shift', 'attendance', 'actionedByUser'])
            ->whereHas('employee')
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
        ExtraWork::hydrateMissingAttendances($extraWorks->getCollection());
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();

        $stats = [
            'pending_count' => ExtraWork::where('status', 'pending')->count(),
            'approved_remote_hours' => (float) ExtraWork::where('status', 'approved')
                ->where('work_type', 'remote_work')
                ->sum('duration_hours'),
            'approved_overtime_hours' => (float) ExtraWork::where('status', 'approved')
                ->where('work_type', 'overtime')
                ->sum('duration_hours'),
            'approved_night_hours' => (float) ExtraWork::where('status', 'approved')
                ->where('work_type', 'night_work')
                ->sum('duration_hours'),
            'total_approved_hours' => (float) ExtraWork::where('status', 'approved')
                ->sum('duration_hours'),
        ];

        return view('admin.extra_work.index', compact('extraWorks', 'employees', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'work_date' => 'required|date',
            'work_type' => 'required|in:remote_work,overtime,night_work',
            'work_location' => 'nullable|in:office,remote',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'reason' => 'required|string|max:1000',
            'status' => 'required|in:pending,approved,rejected',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $duration = ExtraWork::calculateDuration($validated['start_time'], $validated['end_time']);

        $workLocation = $validated['work_location'] ?? ($validated['work_type'] === 'remote_work' ? 'remote' : 'office');
        $workType = $validated['work_type'];

        // Strict classification rule: Any work from Home/Remote is classified as remote_work
        if ($workLocation === 'remote') {
            $workType = 'remote_work';
        }

        // Check if an office attendance record exists for this employee on this date
        $attendance = Attendance::where('employee_id', $validated['employee_id'])
            ->whereDate('attendance_date', $validated['work_date'])
            ->first();

        $extraWork = ExtraWork::create([
            'employee_id' => $validated['employee_id'],
            'attendance_id' => $attendance?->id,
            'work_date' => $validated['work_date'],
            'work_type' => $workType,
            'work_location' => $workLocation,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'duration_hours' => $duration,
            'reason' => $validated['reason'],
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'actioned_by' => auth()->id(),
            'actioned_at' => $validated['status'] !== 'pending' ? now() : null,
        ]);

        if ($extraWork->status === 'approved' && ($extraWork->work_type === 'remote_work' || in_array($extraWork->work_location, ['remote', 'office_remote'], true))) {
            WorkFromHomeController::syncAttendanceForApprovedWfh($extraWork);
        }

        return redirect()->route('admin.extra-work.index')
            ->with('success', 'Extra work record created successfully.');
    }

    public function updateStatus(Request $request, int|string $extraWork): RedirectResponse
    {
        $extraWork = ExtraWork::find($extraWork);
        if (! $extraWork) {
            return redirect()->route('admin.extra-work.index')
                ->with('error', 'This extra work record no longer exists (it may have already been deleted).');
        }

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

        if ($validated['status'] === 'approved' && ($extraWork->work_type === 'remote_work' || in_array($extraWork->work_location, ['remote', 'office_remote'], true))) {
            WorkFromHomeController::syncAttendanceForApprovedWfh($extraWork);
        }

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

    public function destroy(int|string $extra_work): RedirectResponse
    {
        $extraWork = ExtraWork::find($extra_work);
        if (! $extraWork) {
            return redirect()->route('admin.extra-work.index')
                ->with('info', 'This extra work record was already deleted.');
        }

        $extraWork->delete();

        return redirect()->route('admin.extra-work.index')
            ->with('success', 'Extra work record deleted successfully.');
    }
}
