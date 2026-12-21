<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\ActionableNotificationService;
use App\Services\LeaveAttendanceSynchronizationService;
use App\Services\LeaveNotificationService;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(
        protected LeaveAttendanceSynchronizationService $syncService,
        protected LeaveNotificationService $notificationService
    ) {}

    public function index()
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403);
        }

        $leaveRequests = LeaveRequest::with('leaveType')
            ->where('employee_id', $employee->id)
            ->latest('start_date')
            ->paginate(10);

        $leaveTypes = LeaveType::all();

        return view('employee.leave.index', compact('employee', 'leaveRequests', 'leaveTypes'));
    }

    public function store(Request $request)
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403);
        }

        $validated = $request->validate([
            'leave_type_id' => 'required|exists:leave_types,id',
            'start_date' => 'required|date|after_or_equal:today',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
        ]);

        // Prevent duplicate / overlapping active leave requests
        if ($this->syncService->hasOverlappingLeave($employee->id, $validated['start_date'], $validated['end_date'])) {
            return back()->withErrors([
                'start_date' => 'You already have an active (pending or approved) leave request covering these dates.',
            ])->withInput();
        }

        $days = $this->syncService->calculateWorkingDays($validated['start_date'], $validated['end_date']);

        if ($days === 0) {
            return back()->withErrors([
                'leave' => 'Selected dates fall entirely on non-working weekend days (Saturday/Sunday). Leave is only needed for working days (Mon – Fri).',
            ])->withInput();
        }

        if ($days > $employee->remaining_leave_days) {
            return back()->withErrors([
                'leave' => 'Requested leave duration ('.$days.' working days) exceeds your remaining leave quota ('.$employee->remaining_leave_days.' days).',
            ])->withInput();
        }

        $leave = LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $validated['leave_type_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'days' => $days,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        $this->notificationService->notifyLeaveSubmitted(
            $leave,
            "Submitted by: {$employee->full_name} (Self)"
        );

        app(ActionableNotificationService::class)->notifyApprovers(
            'leave',
            $leave->id,
            'leave_submitted',
            "New Leave Request: {$employee->full_name}",
            "{$employee->full_name} requested {$days} day(s) of leave starting {$leave->start_date->format('M d, Y')}.",
            'calendar-days'
        );

        return redirect()->route('employee.leave.index')->with('success', 'Leave request submitted successfully. Awaiting administrator review.');
    }

    public function destroy(LeaveRequest $leave)
    {
        $employee = auth()->user()->employee;
        if (! $employee || $leave->employee_id !== $employee->id) {
            abort(403);
        }

        if ($leave->status !== 'pending') {
            return back()->withErrors([
                'leave' => 'Only pending leave requests can be cancelled directly. Please contact an administrator for approved leaves.',
            ]);
        }

        app(ActionableNotificationService::class)->completeRequestNotifications(
            'leave',
            $leave->id,
            $employee,
            $leave->start_date?->format('M d, Y')
        );

        $leave->delete();

        return redirect()->route('employee.leave.index')->with('success', 'Pending leave request cancelled successfully.');
    }
}
