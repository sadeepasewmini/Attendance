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
            'total_approved_hours' => (float) (clone $baseStats)->where('status', 'approved')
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
