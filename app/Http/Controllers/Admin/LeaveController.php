<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\ActionableNotificationService;
use App\Services\LeaveAttendanceSynchronizationService;
use App\Services\LeaveNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveController extends Controller
{
    public function __construct(
        protected LeaveAttendanceSynchronizationService $syncService,
        protected LeaveNotificationService $notificationService
    ) {}

    public function index(Request $request)
    {
        $query = LeaveRequest::with(['employee', 'leaveType', 'actionedByUser'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('leave_type_id')) {
            $query->where('leave_type_id', $request->leave_type_id);
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('reason', 'like', $term)
                    ->orWhere('admin_notes', 'like', $term)
                    ->orWhereHas('employee', function ($eq) use ($term) {
                        $eq->where('full_name', 'like', $term)
                            ->orWhere('employee_id', 'like', $term);
                    });
            });
        }

        $leaveRequests = $query->paginate(12)->withQueryString();
        $leaveTypes = LeaveType::all();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();

        $stats = [
            'total' => LeaveRequest::count(),
            'pending' => LeaveRequest::where('status', 'pending')->count(),
            'approved' => LeaveRequest::where('status', 'approved')->count(),
            'rejected' => LeaveRequest::where('status', 'rejected')->count(),
        ];

        return view('admin.leave.index', compact('leaveRequests', 'leaveTypes', 'employees', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
            'status' => 'required|in:pending,approved,rejected',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        // Prevent duplicate or overlapping active leave requests for this employee
        if ($this->syncService->hasOverlappingLeave($validated['employee_id'], $validated['start_date'], $validated['end_date'])) {
            return back()->withErrors([
                'start_date' => 'This employee already has an active (pending or approved) leave request covering the selected dates.',
            ])->withInput();
        }

        $days = $this->syncService->calculateWorkingDays($validated['start_date'], $validated['end_date']);

        $leave = DB::transaction(function () use ($validated, $days) {
            $leaveRequest = LeaveRequest::create([
                'employee_id' => $validated['employee_id'],
                'leave_type_id' => $validated['leave_type_id'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'days' => $days,
                'reason' => $validated['reason'],
                'status' => $validated['status'],
                'admin_notes' => $validated['admin_notes'] ?? null,
                'actioned_by' => $validated['status'] !== 'pending' ? auth()->id() : null,
                'actioned_at' => $validated['status'] !== 'pending' ? Carbon::now() : null,
            ]);

            // If directly created as approved, immediately synchronize with Attendance Ledger
            if ($validated['status'] === 'approved') {
                $this->syncService->syncApprovedLeave($leaveRequest);
            }

            return $leaveRequest;
        });

        // Trigger notification after transaction successfully commits (except when rejected)
        if ($leave->status !== 'rejected') {
            $adminName = auth()->user()?->name ?? 'Administrator';
            $this->notificationService->notifyLeaveSubmitted(
                $leave,
                "Recorded by: {$adminName} (Administrator)"
            );
        }

        $msg = $leave->status === 'approved'
            ? 'Leave request recorded and synchronized with attendance ledger.'
            : 'Leave request recorded successfully.';

        return redirect()->route('admin.leave.index')->with('success', $msg);
    }

    public function edit(LeaveRequest $leave)
    {
        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'leave' => $leave->load(['employee', 'leaveType']),
            ]);
        }

        $leaveTypes = LeaveType::all();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();

        return view('admin.leave.edit', compact('leave', 'leaveTypes', 'employees'));
    }

    public function update(Request $request, LeaveRequest $leave)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
            'status' => 'required|in:pending,approved,rejected',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        // Prevent overlap with OTHER requests
        if ($this->syncService->hasOverlappingLeave($validated['employee_id'], $validated['start_date'], $validated['end_date'], $leave->id)) {
            return back()->withErrors([
                'start_date' => 'The updated dates overlap with another active leave request for this employee.',
            ])->withInput();
        }

        DB::transaction(function () use ($validated, $leave) {
            $oldStart = $leave->start_date ? Carbon::parse($leave->start_date)->toDateString() : null;
            $oldEnd = $leave->end_date ? Carbon::parse($leave->end_date)->toDateString() : null;
            $oldStatus = $leave->status;

            $newDays = $this->syncService->calculateWorkingDays($validated['start_date'], $validated['end_date']);

            $auditNote = sprintf(
                '[Updated on %s by %s: %s -> %s (%s)]',
                Carbon::now()->format('Y-m-d H:i'),
                auth()->user()?->name ?? 'Admin',
                $oldStart.' to '.$oldEnd,
                $validated['start_date'].' to '.$validated['end_date'],
                $validated['status']
            );

            $notes = trim(($validated['admin_notes'] ?? '')."\n".$auditNote);

            $actionedBy = $validated['status'] !== 'pending' ? auth()->id() : null;
            $actionedAt = $validated['status'] !== 'pending' ? ($leave->actioned_at ?? Carbon::now()) : null;

            $leave->update([
                'employee_id' => $validated['employee_id'],
                'leave_type_id' => $validated['leave_type_id'],
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'],
                'days' => $newDays,
                'reason' => $validated['reason'],
                'status' => $validated['status'],
                'admin_notes' => $notes,
                'actioned_by' => $actionedBy,
                'actioned_at' => $actionedAt,
            ]);

            // Handle synchronization state transitions
            if ($oldStatus === 'approved' && $validated['status'] === 'approved') {
                // Dates modified on approved leave
                $this->syncService->syncEditedLeave($leave, $oldStart, $oldEnd);
            } elseif ($oldStatus !== 'approved' && $validated['status'] === 'approved') {
                // Newly approved
                $this->syncService->syncApprovedLeave($leave);
            } elseif ($oldStatus === 'approved' && $validated['status'] !== 'approved') {
                // Was approved, now cancelled/rejected/pending
                $this->syncService->reverseLeaveAttendance($leave, $oldStart, $oldEnd);
            }
        });

        if ($validated['status'] !== 'pending') {
            app(ActionableNotificationService::class)->completeRequestNotifications(
                'leave',
                $leave->id,
                $leave->employee,
                $leave->start_date?->format('M d, Y')
            );
        }

        return redirect()->route('admin.leave.index')->with('success', 'Leave request updated successfully and attendance ledger synchronized.');
    }

    public function updateStatus(Request $request, LeaveRequest $leave)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $oldStatus = $leave->status;
        $newStatus = $validated['status'];

        if ($oldStatus === $newStatus) {
            return redirect()->route('admin.leave.index')->with('info', "Leave request is already {$newStatus}.");
        }

        DB::transaction(function () use ($validated, $leave, $oldStatus, $newStatus) {
            $leave->update([
                'status' => $newStatus,
                'admin_notes' => $validated['admin_notes'] ?? $leave->admin_notes,
                'actioned_by' => auth()->id(),
                'actioned_at' => Carbon::now(),
            ]);

            if ($newStatus === 'approved') {
                $this->syncService->syncApprovedLeave($leave);
            } elseif ($newStatus === 'rejected' && $oldStatus === 'approved') {
                $this->syncService->reverseLeaveAttendance($leave);
            }
        });

        // Safely notify employee outside transaction
        $this->notificationService->notifyLeaveStatusChanged(
            $leave,
            $newStatus,
            $validated['admin_notes'] ?? null,
            auth()->user()?->name
        );

        app(ActionableNotificationService::class)->completeRequestNotifications(
            'leave',
            $leave->id,
            $leave->employee,
            $leave->start_date?->format('M d, Y')
        );

        return redirect()->route('admin.leave.index')->with('success', "Leave request marked as {$validated['status']} and synchronized with attendance ledger.");
    }

    public function destroy(LeaveRequest $leave)
    {
        DB::transaction(function () use ($leave) {
            if ($leave->status === 'approved') {
                $this->syncService->reverseLeaveAttendance($leave);
            }

            $leave->delete();
        });

        app(ActionableNotificationService::class)->completeRequestNotifications(
            'leave',
            $leave->id,
            $leave->employee,
            $leave->start_date?->format('M d, Y')
        );

        return redirect()->route('admin.leave.index')->with('success', 'Leave record removed and attendance ledger updated.');
    }
}
