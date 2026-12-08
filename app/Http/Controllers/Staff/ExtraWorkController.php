<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\ExtraWork;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExtraWorkController extends Controller
{
    public function index(Request $request): View
    {
        $today = Carbon::today();

        $query = ExtraWork::with(['employee.shift', 'attendance', 'actionedByUser'])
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
            $query->where('work_type', $request->work_type);
        }

        if ($request->filled('date')) {
            $query->whereDate('work_date', $request->date);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('work_date', [$request->start_date, $request->end_date]);
        }

        $extraWorks = $query->paginate(15)->withQueryString();
        ExtraWork::hydrateMissingAttendances($extraWorks->getCollection());
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();

        $stats = [
            'pending_count' => ExtraWork::where('status', 'pending')->count(),
            'approved_remote_hours' => (float) ExtraWork::where('status', 'approved')
                ->where('work_type', 'remote_work')
                ->sum('duration_hours'),
            'approved_overtime_hours' => (float) ExtraWork::where('status', 'approved')
                ->where('work_type', 'overtime')
                ->sum('duration_hours'),
            'total_approved_hours' => (float) ExtraWork::where('status', 'approved')
                ->sum('duration_hours'),
        ];

        return view('staff.extra_work.index', compact('extraWorks', 'employees', 'stats'));
    }

    public function show(ExtraWork $extraWork): View
    {
        $extraWork->load(['employee.shift', 'attendance', 'actionedByUser']);

        return view('staff.extra_work.show', compact('extraWork'));
    }
}
