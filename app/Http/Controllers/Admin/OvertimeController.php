<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Overtime;
use App\Models\Shift;
use App\Services\ActionableNotificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OvertimeController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();

        $query = Overtime::with(['employee', 'shift', 'actionedByUser'])->latest('date');

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('shift_id')) {
            $query->filterByShift($request->shift_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->where('date', $request->date);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }

        $overtimes = $query->paginate(15)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('status', 'active')->get();

        $stats = [
            'today' => (float) Overtime::where('date', $today->toDateString())->where('status', 'approved')->sum('overtime_hours'),
            'week' => (float) Overtime::whereBetween('date', [$today->copy()->startOfWeek()->toDateString(), $today->copy()->endOfWeek()->toDateString()])->where('status', 'approved')->sum('overtime_hours'),
            'month' => (float) Overtime::whereYear('date', $today->year)->whereMonth('date', $today->month)->where('status', 'approved')->sum('overtime_hours'),
            'total' => (float) Overtime::where('status', 'approved')->sum('overtime_hours'),
        ];

        return view('admin.overtime.index', compact('overtimes', 'employees', 'shifts', 'stats'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'shift_id' => 'required|exists:shifts,id',
            'date' => 'required|date',
            'regular_hours' => 'required|numeric|min:0',
            'overtime_hours' => 'required|numeric|min:0.25',
            'reason' => 'required|string|max:500',
            'notes' => 'nullable|string|max:500',
            'status' => 'required|in:approved,pending,rejected',
        ]);

        $overtime = Overtime::create([
            'employee_id' => $validated['employee_id'],
            'shift_id' => $validated['shift_id'],
            'date' => $validated['date'],
            'regular_hours' => $validated['regular_hours'],
            'overtime_hours' => $validated['overtime_hours'],
            'reason' => $validated['reason'],
            'notes' => $validated['notes'] ?? null,
            'status' => $validated['status'],
            'actioned_by' => auth()->id(),
        ]);

        if ($validated['status'] === 'pending') {
            $emp = Employee::find($validated['employee_id']);
            $empName = $emp?->full_name ?? 'Employee';
            app(ActionableNotificationService::class)->notifyApprovers(
                'overtime',
                $overtime->id,
                'overtime_submitted',
                "New Overtime Request: {$empName}",
                "{$empName} has a pending overtime record for ".Carbon::parse($validated['date'])->format('M d, Y').'.',
                'clock'
            );
        }

        return redirect()->route('admin.overtime.index')->with('success', 'Overtime record created successfully.');
    }

    public function updateStatus(Request $request, Overtime $overtime)
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
        ]);

        $overtime->update([
            'status' => $validated['status'],
            'actioned_by' => auth()->id(),
        ]);

        app(ActionableNotificationService::class)->completeRequestNotifications(
            'overtime',
            $overtime->id,
            $overtime->employee,
            $overtime->date ? Carbon::parse($overtime->date)->format('M d, Y') : null
        );

        return redirect()->route('admin.overtime.index')->with('success', 'Overtime status updated to '.$validated['status']);
    }

    public function destroy(Overtime $overtime)
    {
        app(ActionableNotificationService::class)->completeRequestNotifications(
            'overtime',
            $overtime->id,
            $overtime->employee,
            $overtime->date ? Carbon::parse($overtime->date)->format('M d, Y') : null
        );

        $overtime->delete();

        return redirect()->route('admin.overtime.index')->with('success', 'Overtime record deleted successfully.');
    }
}
