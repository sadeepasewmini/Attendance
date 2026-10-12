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
    public function index(): View
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $extraWorks = ExtraWork::with('actionedByUser')
            ->where('employee_id', $employee->id)
            ->latest('work_date')
            ->latest('id')
            ->paginate(10);

        $today = Carbon::today();

        // Today's office attendance for quick reference
        $todayAttendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->first();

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
            'approved_night_hours' => (float) ExtraWork::where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->where('work_type', 'night_work')
                ->sum('duration_hours'),
            'total_approved_hours' => (float) ExtraWork::where('employee_id', $employee->id)
                ->where('status', 'approved')
                ->sum('duration_hours'),
        ];

        return view('employee.extra_work.index', compact('employee', 'extraWorks', 'todayAttendance', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $validated = $request->validate([
            'work_date' => 'required|date|before_or_equal:today',
            'work_type' => 'required|in:remote_work,overtime,night_work',
            'work_location' => 'nullable|in:office,remote',
            'start_time' => 'required',
            'end_time' => 'required',
            'reason' => 'required|string|max:1000',
        ]);

        $duration = ExtraWork::calculateDuration($validated['start_time'], $validated['end_time']);

        if ($duration <= 0) {
            return back()->withErrors(['end_time' => 'End time must be different from start time to record work duration.'])->withInput();
        }

        $workLocation = $validated['work_location'] ?? ($validated['work_type'] === 'remote_work' ? 'remote' : 'office');
        $workType = $validated['work_type'];

        // Strict classification rule: Any work from Home/Remote is classified as remote_work
        if ($workLocation === 'remote') {
            $workType = 'remote_work';
        }

        // Link with office attendance record if one exists on that date
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $validated['work_date'])
            ->first();

        $extraWork = ExtraWork::create([
            'employee_id' => $employee->id,
            'attendance_id' => $attendance?->id,
            'work_date' => $validated['work_date'],
            'work_type' => $workType,
            'work_location' => $workLocation,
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
