<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Shift;
use App\Models\SystemNotification;
use App\Services\ActionableNotificationService;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WorkFromHomeController extends Controller
{
    public function index(Request $request): View
    {
        $user = auth()->user();
        $role = $user->role;
        $isSuperAdmin = (bool) ($user->is_super_admin || $role === 'super_admin');
        $isAdmin = $role === 'admin' && ! $isSuperAdmin;
        $isStaff = $role === 'staff';
        $isEmployee = $role === 'employee';

        $employee = $user->employee;
        if ($isEmployee && ! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $query = ExtraWork::with(['employee.shift', 'attendance', 'actionedByUser'])
            ->scheduledWfh()
            ->whereHas('employee')
            ->latest('work_date')
            ->latest('id');

        if ($isEmployee) {
            $query->where('employee_id', $employee->id);
        } else {
            if ($request->filled('employee_id')) {
                $query->where('employee_id', $request->employee_id);
            }
            if ($request->filled('date')) {
                $query->whereDate('work_date', $request->date);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('work_location')) {
            $query->where('work_location', $request->work_location);
        }

        if ($request->filled('day_type')) {
            $query->where('day_type', $request->day_type);
        }

        $wfhRequests = $query->paginate(12)->withQueryString();

        $baseStatsQuery = ExtraWork::scheduledWfh()->whereHas('employee');
        if ($isEmployee) {
            $baseStatsQuery->where('employee_id', $employee->id);
        }

        $todayStr = Carbon::today()->toDateString();
        $approvedItems = (clone $baseStatsQuery)->where('status', 'approved')->get();
        $stats = [
            'total_count' => (clone $baseStatsQuery)->count(),
            'pending_count' => (clone $baseStatsQuery)->where('status', 'pending')->count(),
            'approved_count' => $approvedItems->count(),
            'approved_hours' => round((float) $approvedItems->sum('duration_hours'), 2),
            'approved_days' => $approvedItems->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->unique()->count(),
            'hybrid_days' => $approvedItems->where('work_type', 'hybrid')->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->unique()->count(),
            'rejected_count' => (clone $baseStatsQuery)->where('status', 'rejected')->count(),
            'cancelled_count' => (clone $baseStatsQuery)->where('status', 'cancelled')->count(),
            'wfh_today_count' => (clone $baseStatsQuery)->where('status', 'approved')->where('work_type', 'remote_work')->whereDate('work_date', $todayStr)->distinct('employee_id')->count('employee_id'),
            'hybrid_today_count' => (clone $baseStatsQuery)->where('status', 'approved')->where('work_type', 'hybrid')->whereDate('work_date', $todayStr)->distinct('employee_id')->count('employee_id'),
        ];

        $calendarMonth = $request->get('calendar_month', Carbon::today()->format('Y-m'));
        try {
            $calStart = Carbon::createFromFormat('Y-m', $calendarMonth)->startOfMonth();
        } catch (\Throwable) {
            $calStart = Carbon::today()->startOfMonth();
            $calendarMonth = $calStart->format('Y-m');
        }
        $calEnd = $calStart->copy()->endOfMonth();

        $calendarQuery = ExtraWork::with('employee')
            ->scheduledWfh()
            ->whereHas('employee')
            ->whereBetween('work_date', [$calStart->toDateString(), $calEnd->toDateString()])
            ->orderBy('work_date')
            ->orderBy('start_time');
        if ($isEmployee) {
            $calendarQuery->where('employee_id', $employee->id);
        }
        $calendarEvents = $calendarQuery->get()->groupBy(fn (ExtraWork $ew) => $ew->work_date->toDateString());

        $employees = ($isAdmin || $isStaff || $isSuperAdmin)
            ? Employee::where('status', 'active')->orderBy('full_name')->get()
            : collect();

        $employeeWfhSummary = collect();
        if (! $isEmployee) {
            $monthApprovedWfh = ExtraWork::with('employee')
                ->scheduledWfh()
                ->where('status', 'approved')
                ->whereBetween('work_date', [$calStart->toDateString(), $calEnd->toDateString()])
                ->get()
                ->groupBy('employee_id');

            $employeeWfhSummary = $monthApprovedWfh->map(function ($items) {
                $emp = $items->first()?->employee;
                $wfhDays = $items->where('work_type', 'remote_work')->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->unique()->count();
                $hybridDays = $items->where('work_type', 'hybrid')->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->unique()->count();
                $remoteHours = round((float) $items->sum('duration_hours'), 2);

                return [
                    'employee' => $emp,
                    'wfh_days' => $wfhDays,
                    'hybrid_days' => $hybridDays,
                    'remote_hours' => $remoteHours,
                ];
            })->filter(fn ($row) => $row['employee'] !== null)->sortByDesc('remote_hours')->values();
        }

        $todayAttendance = $isEmployee && $employee
            ? Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', Carbon::today())->first()
            : null;

        return view('work_from_home.index', compact(
            'wfhRequests',
            'stats',
            'calendarEvents',
            'calendarMonth',
            'calStart',
            'calEnd',
            'employees',
            'employeeWfhSummary',
            'employee',
            'todayAttendance',
            'isAdmin',
            'isStaff',
            'isSuperAdmin',
            'isEmployee'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user->is_super_admin || $user->role === 'super_admin');
        $isAdmin = $user->role === 'admin' && ! $isSuperAdmin;
        $isEmployee = $user->role === 'employee';

        if (! $isEmployee && ! $isAdmin) {
            abort(403, 'You do not have permission to submit or create Work From Home requests.');
        }

        $rules = [
            'work_date' => ['required', 'date'],
            'work_location' => ['required', 'in:remote,office_remote,office'],
            'day_type' => ['required', 'in:full_day,half_day,hybrid'],
            'start_time' => ['nullable', 'required_unless:day_type,full_day'],
            'end_time' => ['nullable', 'required_unless:day_type,full_day'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ];

        if ($isAdmin) {
            $rules['employee_id'] = ['required', 'exists:employees,id'];
            $rules['status'] = ['nullable', 'in:pending,approved,rejected,cancelled'];
            $rules['admin_notes'] = ['nullable', 'string', 'max:1000'];
        }

        $validated = $request->validate($rules);

        if (Carbon::parse($validated['work_date'])->isWeekend()) {
            return back()->withErrors(['work_date' => 'Work From Home applies to scheduled Monday–Friday working days only. Use Remote & Extra Work for weekend work (WR/WO).'])->withInput();
        }

        $employee = $isEmployee
            ? $user->employee
            : Employee::findOrFail($validated['employee_id']);

        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $isHybrid = $validated['day_type'] === 'hybrid' || $validated['work_location'] === 'office_remote';
        $isFullDayWfh = ! $isHybrid && $validated['day_type'] === 'full_day';

        if (! $isHybrid && $validated['work_location'] === 'office') {
            return back()->withErrors(['work_location' => 'Office-only work cannot be submitted as Work From Home. Use Extra Work Management for Overtime (OT).'])->withInput();
        }

        // Official INSCRIPT schedule for Full-Day WFH: strictly 09:00 AM - 05:00 PM (8 hours)
        $startTime = $isFullDayWfh ? '09:00' : (string) $validated['start_time'];
        $endTime = $isFullDayWfh ? '17:00' : (string) $validated['end_time'];

        $classification = app(WorkTimeClassificationService::class)->classifyExtraWorkInterval(
            $validated['work_date'],
            $isHybrid ? 'office_remote' : 'remote',
            $startTime,
            $endTime,
            $isHybrid ? 'hybrid' : 'remote_work',
            $isHybrid ? 'hybrid' : $validated['day_type']
        );

        if ($classification['is_weekend']) {
            return back()->withErrors(['work_date' => 'Work From Home applies to scheduled Monday–Friday working days only. Use Extra Work Management for weekend work (WR/WO).'])->withInput();
        }

        if ($classification['crosses_midnight'] || $classification['work_type'] === 'after_hours_remote') {
            return back()->withErrors(['start_time' => 'Work outside 09:00 AM–05:00 PM or crossing midnight cannot be classified as WFH. Please submit it in Extra Work Management as After-Hours Remote (AHR).'])->withInput();
        }

        $workType = $classification['work_type'];
        $workLocation = $classification['work_location'];
        $dayType = $classification['day_type'];
        $duration = $classification['duration_hours'];

        if ($duration <= 0) {
            return back()->withErrors(['end_time' => 'End time must be after start time to record WFH hours.'])->withInput();
        }

        $overlapMsg = ExtraWork::hasOverlappingInterval(
            $employee->id,
            $validated['work_date'],
            $startTime,
            $endTime
        );
        if ($overlapMsg) {
            return back()->withErrors(['start_time' => $overlapMsg])->withInput();
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('wfh-attachments', 'local');
        }

        $status = $isAdmin ? ($validated['status'] ?? 'approved') : 'pending';
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $validated['work_date'])
            ->first();

        $wfh = ExtraWork::create([
            'employee_id' => $employee->id,
            'attendance_id' => $attendance?->id,
            'work_date' => $validated['work_date'],
            'work_type' => $workType,
            'work_location' => $workLocation,
            'day_type' => $dayType,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'duration_hours' => $duration,
            'reason' => $validated['reason'] ?? '',
            'attachment_path' => $attachmentPath,
            'status' => $status,
            'admin_notes' => $isAdmin ? ($validated['admin_notes'] ?? null) : null,
            'actioned_by' => $status !== 'pending' ? $user->id : null,
            'actioned_at' => $status !== 'pending' ? now() : null,
        ]);

        if ($status === 'approved') {
            self::syncAttendanceForApprovedWfh($wfh);
        } else {
            app(ActionableNotificationService::class)->notifyApprovers(
                'wfh',
                $wfh->id,
                'wfh_submitted',
                "New WFH Request: {$employee->full_name}",
                "{$employee->full_name} submitted a Work From Home request for {$wfh->work_date->format('M d, Y')} ({$wfh->formatted_duration}).",
                'house'
            );
        }

        return redirect()->route('work-from-home.index')
            ->with('success', $status === 'approved'
                ? 'Work From Home record created and synced with attendance.'
                : 'Work From Home request submitted for admin approval.');
    }

    public function updateStatus(Request $request, ExtraWork $extraWork): RedirectResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user->is_super_admin || $user->role === 'super_admin');
        if ($user->role !== 'admin' || $isSuperAdmin) {
            abort(403, 'Only administrators can approve or reject Work From Home requests.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected,cancelled'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $extraWork->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $extraWork->admin_notes,
            'actioned_by' => $user->id,
            'actioned_at' => now(),
        ]);

        if ($validated['status'] === 'approved') {
            self::syncAttendanceForApprovedWfh($extraWork);
        }

        app(ActionableNotificationService::class)->completeRequestNotifications(
            'wfh',
            $extraWork->id,
            $extraWork->employee,
            $extraWork->work_date?->format('M d, Y')
        );

        if ($extraWork->employee && $extraWork->employee->user_id) {
            SystemNotification::create([
                'user_id' => $extraWork->employee->user_id,
                'type' => $validated['status'] === 'approved' ? 'wfh_approved' : 'wfh_rejected',
                'title' => 'Work From Home Request '.ucfirst($validated['status']),
                'message' => "Your Work From Home request for {$extraWork->work_date->format('M d, Y')} ({$extraWork->formatted_duration}) has been {$validated['status']}.",
                'is_read' => false,
            ]);
        }

        return redirect()->route('work-from-home.index')
            ->with('success', "Work From Home request {$validated['status']}.");
    }

    public function destroy(ExtraWork $extraWork): RedirectResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user->is_super_admin || $user->role === 'super_admin');
        $isAdmin = $user->role === 'admin' && ! $isSuperAdmin;

        if (! $isAdmin) {
            $employee = $user->employee;
            if (! $employee || $extraWork->employee_id !== $employee->id || $extraWork->status !== 'pending') {
                abort(403, 'You can only cancel your own pending Work From Home requests.');
            }
        }

        if ($extraWork->attachment_path && Storage::disk('local')->exists($extraWork->attachment_path)) {
            Storage::disk('local')->delete($extraWork->attachment_path);
        }

        app(ActionableNotificationService::class)->completeRequestNotifications(
            'wfh',
            $extraWork->id,
            $extraWork->employee,
            $extraWork->work_date?->format('M d, Y')
        );

        $extraWork->delete();

        return redirect()->route('work-from-home.index')
            ->with('success', 'Work From Home request removed.');
    }

    public function attachment(ExtraWork $extraWork): StreamedResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user->is_super_admin || $user->role === 'super_admin');
        $canViewAll = in_array($user->role, ['admin', 'staff', 'super_admin'], true) || $isSuperAdmin;

        if (! $canViewAll) {
            $employee = $user->employee;
            if (! $employee || $extraWork->employee_id !== $employee->id) {
                abort(403, 'Unauthorized access to attachment.');
            }
        }

        if (! $extraWork->attachment_path || ! Storage::disk('local')->exists($extraWork->attachment_path)) {
            abort(404, 'Attachment not found.');
        }

        return Storage::disk('local')->download($extraWork->attachment_path);
    }

    /**
     * Sync an approved WFH request with the attendance ledger without duplicating rows.
     */
    public static function syncAttendanceForApprovedWfh(ExtraWork $wfh): void
    {
        if ($wfh->status !== 'approved') {
            return;
        }

        if (! in_array($wfh->work_type, ['remote_work', 'hybrid'], true) || $wfh->day_type === 'after_hours') {
            return;
        }

        // Guard via centralized classification engine: never sync weekend, office, or after-hours work as WFH.
        $classification = app(WorkTimeClassificationService::class)->classifyExtraWorkInterval(
            $wfh->work_date,
            $wfh->work_location,
            $wfh->start_time,
            $wfh->end_time,
            $wfh->work_type,
            $wfh->day_type
        );
        if ($classification['is_additional_work']) {
            return;
        }

        $dateStr = Carbon::parse($wfh->work_date)->toDateString();
        $employee = $wfh->employee;
        $isHybrid = $wfh->work_type === 'hybrid' || $wfh->day_type === 'hybrid';

        $attendance = Attendance::where('employee_id', $wfh->employee_id)
            ->whereDate('attendance_date', $dateStr)
            ->first();

        if (! $attendance) {
            $shiftId = $employee?->shift_id ?? Shift::value('id');
            $attendance = Attendance::create([
                'employee_id' => $wfh->employee_id,
                'shift_id' => $shiftId,
                'attendance_date' => $dateStr,
                'work_location' => $isHybrid ? 'office_remote' : 'remote',
                'regular_hours' => 0.00,
                'working_hours' => 0.00,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'status' => $isHybrid ? 'hybrid' : 'wfh',
                'notes' => $isHybrid ? 'Approved Hybrid Work' : 'Approved Work From Home',
                'created_by' => auth()->id(),
            ]);
        } elseif ($attendance->status === 'absent' && ! $attendance->check_in && ! $attendance->check_out) {
            $attendance->update([
                'work_location' => $isHybrid ? 'office_remote' : 'remote',
                'regular_hours' => 0.00,
                'working_hours' => 0.00,
                'status' => $isHybrid ? 'hybrid' : 'wfh',
                'notes' => trim(($attendance->notes ? $attendance->notes.' | ' : '').($isHybrid ? 'Approved Hybrid Work' : 'Approved Work From Home')),
            ]);
        } elseif ($isHybrid && in_array($attendance->status, ['present', 'late', 'half_day', 'wfh'], true)) {
            $attendance->update([
                'work_location' => 'office_remote',
                'status' => 'hybrid',
                'notes' => trim(($attendance->notes ? $attendance->notes.' | ' : '').'Approved Hybrid Work'),
            ]);
        }

        if ($wfh->attendance_id !== $attendance->id) {
            $wfh->update(['attendance_id' => $attendance->id]);
        }
    }
}
