<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\WorkFromHomeController;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\SystemNotification;
use App\Services\ActionableNotificationService;
use App\Services\WorkTimeClassificationService;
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
            ->additionalWork()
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
            if ($request->work_type === 'overtime') {
                $query->whereIn('work_type', ['overtime', 'after_hours_office']);
            } else {
                $query->where('work_type', $request->work_type);
            }
        }

        if ($request->filled('date')) {
            $query->whereDate('work_date', $request->date);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('work_date', [$request->start_date, $request->end_date]);
        }

        $extraWorks = $query->paginate(15)->withQueryString();
        ExtraWork::hydrateMissingAttendances($extraWorks->getCollection());
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();

        $baseStats = ExtraWork::additionalWork()->whereHas('employee');
        $stats = [
            'total_count' => (clone $baseStats)->count(),
            'pending_count' => (clone $baseStats)->where('status', 'pending')->count(),
            'approved_count' => (clone $baseStats)->where('status', 'approved')->count(),
            'ahr_hours' => (float) (clone $baseStats)->where('status', 'approved')->where('work_type', 'after_hours_remote')->sum('duration_hours'),
            'emr_hours' => (float) (clone $baseStats)->where('status', 'approved')->where('work_type', 'early_morning_remote')->sum('duration_hours'),
            'emo_hours' => (float) (clone $baseStats)->where('status', 'approved')->where('work_type', 'early_morning_office')->sum('duration_hours'),
            'aho_hours' => (float) (clone $baseStats)->where('status', 'approved')->whereIn('work_type', ['after_hours_office', 'overtime'])->sum('duration_hours'),
            'wr_hours' => (float) (clone $baseStats)->where('status', 'approved')->where('work_type', 'weekend_remote')->sum('duration_hours'),
            'wo_hours' => (float) (clone $baseStats)->where('status', 'approved')->where('work_type', 'weekend_office')->sum('duration_hours'),
            'approved_remote_hours' => (float) (clone $baseStats)->where('status', 'approved')
                ->whereIn('work_type', ['after_hours_remote', 'weekend_remote', 'remote_work'])
                ->sum('duration_hours'),
            'approved_overtime_hours' => (float) (clone $baseStats)->where('status', 'approved')
                ->whereIn('work_type', ['after_hours_office', 'overtime'])
                ->sum('duration_hours'),
            'approved_night_hours' => (float) (clone $baseStats)->where('status', 'approved')
                ->where('work_type', 'night_work')
                ->sum('duration_hours'),
            'total_approved_hours' => (float) (clone $baseStats)->where('status', 'approved')
                ->sum('duration_hours'),
        ];

        return view('admin.extra_work.index', compact('extraWorks', 'employees', 'stats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'work_date' => 'required|date',
            'work_type' => 'required|in:after_hours_remote,early_morning_remote,early_morning_office,overtime,weekend_remote,weekend_office,remote_work,night_work',
            'work_location' => 'nullable|in:office,remote',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i',
            'reason' => 'required|string|max:1000',
            'status' => 'required|in:pending,approved,rejected,cancelled',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $workType = $validated['work_type'];
        $workLocation = $validated['work_location'] ?? match ($workType) {
            'after_hours_remote', 'early_morning_remote', 'weekend_remote', 'remote_work' => 'remote',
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
            return back()->withErrors(['end_time' => 'End time must be after start time.'])->withInput();
        }

        $workDateObj = Carbon::parse($validated['work_date'], 'Asia/Colombo');
        if (in_array($workType, ['weekend_remote', 'weekend_office'], true) && ! $workDateObj->isWeekend()) {
            return back()->withErrors(['work_date' => 'Weekend Remote / Weekend Office work can only be recorded on Saturday or Sunday.'])->withInput();
        }
        if (in_array($workType, ['after_hours_remote', 'overtime'], true) && $workDateObj->isWeekend()) {
            return back()->withErrors(['work_date' => 'Weekday After-Hours Remote / Overtime cannot be recorded on Saturday or Sunday. Use Weekend Remote (WR) or Weekend Office (WO).'])->withInput();
        }

        $workType = $classification['work_type'];
        $workLocation = $classification['work_location'];
        $dayType = $classification['day_type'];

        $overlapMsg = ExtraWork::hasOverlappingInterval(
            (int) $validated['employee_id'],
            $validated['work_date'],
            $validated['start_time'],
            $validated['end_time'],
            null,
            in_array($workType, ['after_hours_remote', 'overtime'], true)
        );
        if ($overlapMsg) {
            return back()->withErrors(['start_time' => $overlapMsg])->withInput();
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
            'day_type' => $dayType,
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
            'duration_hours' => $duration,
            'reason' => $validated['reason'],
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'actioned_by' => auth()->id(),
            'actioned_at' => $validated['status'] !== 'pending' ? now() : null,
        ]);

        if ($extraWork->status === 'approved' && $extraWork->work_type === 'remote_work' && $extraWork->day_type !== 'after_hours') {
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
            'status' => 'required|in:approved,rejected,cancelled',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        if ($validated['status'] === 'rejected' && trim((string) ($validated['admin_notes'] ?? '')) === '') {
            return back()->withErrors(['admin_notes' => 'A rejection reason is required.']);
        }

        $extraWork->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $extraWork->admin_notes,
            'actioned_by' => auth()->id(),
            'actioned_at' => now(),
        ]);

        if ($validated['status'] === 'approved' && $extraWork->work_type === 'remote_work' && $extraWork->day_type !== 'after_hours') {
            WorkFromHomeController::syncAttendanceForApprovedWfh($extraWork);
        }

        $notifSvc = app(ActionableNotificationService::class);
        $notifSvc->completeRequestNotifications('extra_work', $extraWork->id, $extraWork->employee, $extraWork->work_date?->format('M d, Y'));
        $notifSvc->completeRequestNotifications('wfh', $extraWork->id, $extraWork->employee, $extraWork->work_date?->format('M d, Y'));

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

        $notifSvc = app(ActionableNotificationService::class);
        $notifSvc->completeRequestNotifications('extra_work', $extraWork->id, $extraWork->employee, $extraWork->work_date?->format('M d, Y'));
        $notifSvc->completeRequestNotifications('wfh', $extraWork->id, $extraWork->employee, $extraWork->work_date?->format('M d, Y'));

        $extraWork->delete();

        return redirect()->route('admin.extra-work.index')
            ->with('success', 'Extra work record deleted successfully.');
    }
}
