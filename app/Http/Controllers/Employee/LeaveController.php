<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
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

        if ($days === 0) {
            return back()->withErrors(['leave' => 'Selected dates fall entirely on non-working weekend days (Saturday/Sunday). Leave is only needed for working days (Mon – Fri).'])->withInput();
        }

        if ($days > $employee->remaining_leave_days) {
            return back()->withErrors(['leave' => 'Requested leave duration ('.$days.' working days) exceeds your remaining leave quota ('.$employee->remaining_leave_days.' days).'])->withInput();
        }

        LeaveRequest::create([
            'employee_id' => $employee->id,
            'leave_type_id' => $validated['leave_type_id'],
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'days' => $days,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return redirect()->route('employee.leave.index')->with('success', 'Leave request submitted successfully. Awaiting administrator review.');
    }
}
