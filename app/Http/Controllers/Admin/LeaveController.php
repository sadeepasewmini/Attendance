<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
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

        $start = Carbon::parse($validated['start_date']);
        $end = Carbon::parse($validated['end_date']);

        $days = 0;
        $curr = $start->copy();
        while ($curr->lte($end)) {
            if (! $curr->isWeekend()) {
                $days++;
            }
            $curr->addDay();
        }

        // If only weekend was selected, default to 0 working days
        $days = max(0, $days);

        LeaveRequest::create([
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

        return redirect()->route('admin.leave.index')->with('success', 'Leave request recorded successfully.');
    }

    public function updateStatus(Request $request, LeaveRequest $leave)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $leave->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? null,
            'actioned_by' => auth()->id(),
            'actioned_at' => Carbon::now(),
        ]);

        return redirect()->route('admin.leave.index')->with('success', "Leave request marked as {$validated['status']}.");
    }

    public function destroy(LeaveRequest $leave)
    {
        $leave->delete();

        return redirect()->route('admin.leave.index')->with('success', 'Leave record removed.');
    }
}
