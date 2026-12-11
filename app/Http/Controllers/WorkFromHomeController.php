<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ExtraWork;
use App\Models\Shift;
use App\Models\SystemNotification;
use App\Models\User;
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
            ->remoteWork()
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

        $wfhRequests = $query->paginate(12)->withQueryString();

        $baseStatsQuery = ExtraWork::remoteWork()->whereHas('employee');
        if ($isEmployee) {
            $baseStatsQuery->where('employee_id', $employee->id);
        }

        $approvedItems = (clone $baseStatsQuery)->where('status', 'approved')->get();
        $stats = [
            'pending_count' => (clone $baseStatsQuery)->where('status', 'pending')->count(),
            'approved_count' => $approvedItems->count(),
            'approved_hours' => round((float) $approvedItems->sum('duration_hours'), 2),
            'approved_days' => $approvedItems->pluck('work_date')->map(fn ($d) => Carbon::parse($d)->toDateString())->unique()->count(),
            'rejected_count' => (clone $baseStatsQuery)->where('status', 'rejected')->count(),
        ];

        $employees = ($isAdmin || $isStaff || $isSuperAdmin)
            ? Employee::where('status', 'active')->orderBy('full_name')->get()
            : collect();

        $todayAttendance = $isEmployee && $employee
            ? Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', Carbon::today())->first()
            : null;

        return view('work_from_home.index', compact(
            'wfhRequests',
            'stats',
            'employees',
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
            'day_type' => ['required', 'in:full_day,half_day'],
            'start_time' => ['required'],
            'end_time' => ['required'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ];

        if ($isAdmin) {
            $rules['employee_id'] = ['required', 'exists:employees,id'];
            $rules['status'] = ['nullable', 'in:pending,approved,rejected'];
            $rules['admin_notes'] = ['nullable', 'string', 'max:1000'];
        }

        $validated = $request->validate($rules);

        $employee = $isEmployee
            ? $user->employee
            : Employee::findOrFail($validated['employee_id']);

        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $duration = ExtraWork::calculateDuration($validated['start_time'], $validated['end_time']);
        if ($duration <= 0) {
            return back()->withErrors(['end_time' => 'End time must be after start time to record WFH hours.'])->withInput();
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
            'work_type' => 'remote_work',
            'work_location' => $validated['work_location'],
            'day_type' => $validated['day_type'],
            'start_time' => $validated['start_time'],
            'end_time' => $validated['end_time'],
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
            $adminUsers = User::where('role', 'admin')->get();
            foreach ($adminUsers as $admin) {
                SystemNotification::create([
                    'user_id' => $admin->id,
                    'type' => 'wfh_submitted',
                    'title' => "New WFH Request: {$employee->full_name}",
                    'message' => "{$employee->full_name} submitted a Work From Home request for {$wfh->work_date->format('M d, Y')} ({$wfh->formatted_duration}).",
                    'is_read' => false,
                ]);
            }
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
            'status' => ['required', 'in:approved,rejected'],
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

        if (! in_array($wfh->work_location, ['remote', 'office_remote'], true) && $wfh->work_type !== 'remote_work') {
            return;
        }

        $dateStr = Carbon::parse($wfh->work_date)->toDateString();
        $employee = $wfh->employee;

        $attendance = Attendance::where('employee_id', $wfh->employee_id)
            ->whereDate('attendance_date', $dateStr)
            ->first();

        if (! $attendance) {
            $shiftId = $employee?->shift_id ?? Shift::value('id');
            $isOfficeRemote = $wfh->work_location === 'office_remote';
            $attendance = Attendance::create([
                'employee_id' => $wfh->employee_id,
                'shift_id' => $shiftId,
                'attendance_date' => $dateStr,
                'work_location' => $isOfficeRemote ? 'office_remote' : 'remote',
                'regular_hours' => 0.00,
                'working_hours' => 0.00,
                'overtime_hours' => 0.00,
                'night_hours' => 0.00,
                'status' => $isOfficeRemote ? 'present' : 'wfh',
                'notes' => 'Approved Work From Home',
                'created_by' => auth()->id(),
            ]);
        } elseif ($attendance->status === 'absent' && ! $attendance->check_in && ! $attendance->check_out) {
            $isOfficeRemote = $wfh->work_location === 'office_remote';
            $attendance->update([
                'work_location' => $isOfficeRemote ? 'office_remote' : 'remote',
                'regular_hours' => 0.00,
                'working_hours' => 0.00,
                'status' => $isOfficeRemote ? 'present' : 'wfh',
                'notes' => trim(($attendance->notes ? $attendance->notes.' | ' : '').'Approved Work From Home'),
            ]);
        }

        if ($wfh->attendance_id !== $attendance->id) {
            $wfh->update(['attendance_id' => $attendance->id]);
        }
    }
}
