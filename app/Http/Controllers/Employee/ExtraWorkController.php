<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\ExtraWork;
use App\Services\ActionableNotificationService;
use App\Services\WorkTimeClassificationService;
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
            ->additionalWork()
            ->where('employee_id', $employee->id)
            ->latest('work_date')
            ->latest('id')
            ->paginate(10);

        $today = Carbon::today();

        // Today's office attendance for quick reference
        $todayAttendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $today)
            ->first();

        $empBase = ExtraWork::additionalWork()->where('employee_id', $employee->id);
        $stats = [
            'pending_count' => (clone $empBase)->where('status', 'pending')->count(),
            'ahr_hours' => (float) (clone $empBase)->where('status', 'approved')->where('work_type', 'after_hours_remote')->sum('duration_hours'),
            'emr_hours' => (float) (clone $empBase)->where('status', 'approved')->where('work_type', 'early_morning_remote')->sum('duration_hours'),
            'emo_hours' => (float) (clone $empBase)->where('status', 'approved')->where('work_type', 'early_morning_office')->sum('duration_hours'),
            'aho_hours' => (float) (clone $empBase)->where('status', 'approved')->whereIn('work_type', ['after_hours_office', 'overtime'])->sum('duration_hours'),
            'wr_hours' => (float) (clone $empBase)->where('status', 'approved')->where('work_type', 'weekend_remote')->sum('duration_hours'),
            'wo_hours' => (float) (clone $empBase)->where('status', 'approved')->where('work_type', 'weekend_office')->sum('duration_hours'),
            'approved_remote_hours' => (float) (clone $empBase)
                ->where('status', 'approved')
                ->whereIn('work_type', ['after_hours_remote', 'weekend_remote', 'remote_work'])
                ->sum('duration_hours'),
            'approved_overtime_hours' => (float) (clone $empBase)
                ->where('status', 'approved')
                ->whereIn('work_type', ['after_hours_office', 'overtime'])
                ->sum('duration_hours'),
            'approved_night_hours' => (float) (clone $empBase)
                ->where('status', 'approved')
                ->where('work_type', 'night_work')
                ->sum('duration_hours'),
            'total_approved_hours' => (float) (clone $empBase)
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
            'work_type' => 'required|in:after_hours_remote,early_morning_remote,early_morning_office,overtime,weekend_remote,weekend_office',
            'work_location' => 'nullable|in:office,remote',
            'start_time' => 'required',
            'end_time' => 'required',
            'reason' => 'required|string|max:1000',
        ]);

        $workType = $validated['work_type'];
        $workLocation = $validated['work_location'] ?? match ($workType) {
            'after_hours_remote', 'early_morning_remote', 'weekend_remote' => 'remote',
            default => 'office',
        };

        $classification = app(WorkTimeClassificationService::class)->classifyExtraWorkInterval(
            $validated['work_date'],
            $workLocation,
            $validated['start_time'],
            $validated['end_time'],
            $workType
        );

        $duration = $classification['duration_hours'];

        if ($duration <= 0) {
            return back()->withErrors(['end_time' => 'End time must be different from start time to record work duration.'])->withInput();
        }

        $workDateObj = Carbon::parse($validated['work_date'], 'Asia/Colombo');
        if (in_array($workType, ['weekend_remote', 'weekend_office'], true) && ! $workDateObj->isWeekend()) {
            return back()->withErrors(['work_date' => 'Weekend Remote / Weekend Office work can only be submitted for Saturday or Sunday.'])->withInput();
        }
        if (in_array($workType, ['after_hours_remote', 'overtime'], true) && $workDateObj->isWeekend()) {
            return back()->withErrors(['work_date' => 'Weekday After-Hours Remote / Overtime cannot be submitted on Saturday or Sunday. Use Weekend Remote (WR) or Weekend Office (WO).'])->withInput();
        }

        $workType = $classification['work_type'];
        $workLocation = $classification['work_location'];
        $dayType = $classification['day_type'];

        $overlapMsg = ExtraWork::hasOverlappingInterval(
            $employee->id,
            $validated['work_date'],
            $validated['start_time'],
            $validated['end_time'],
            null,
            in_array($workType, ['after_hours_remote', 'overtime'], true)
        );
        if ($overlapMsg) {
            return back()->withErrors(['start_time' => $overlapMsg])->withInput();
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
            'day_type' => $dayType,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'duration_hours' => $duration,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        $typeLabel = $extraWork->type_badge['label'];

        app(ActionableNotificationService::class)->notifyApprovers(
            'extra_work',
            $extraWork->id,
            'extra_work_submitted',
            "New Extra Work: {$employee->full_name}",
            "{$employee->full_name} submitted {$typeLabel} for {$extraWork->work_date->format('M d, Y')} ({$extraWork->formatted_duration}). Awaiting review.",
            'clock'
        );

        return redirect()->back()
            ->with('success', 'Extra work record submitted successfully. Awaiting administrator review.');
    }
}
