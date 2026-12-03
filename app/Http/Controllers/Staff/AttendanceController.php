<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $query = Attendance::with(['employee.shift', 'shift'])->whereHas('employee')->latest('attendance_date');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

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
            $query->where('attendance_date', $request->date);
        } elseif ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('attendance_date', [$request->start_date, $request->end_date]);
        }

        $attendances = $query->paginate(15)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('status', 'active')->get();
        $title = 'All Attendance Monitoring';

        $holidayData = $this->resolveHolidaysForCollection($attendances, $request->date);

        return view('staff.attendance.index', array_merge(compact('attendances', 'employees', 'shifts', 'title'), $holidayData));
    }

    public function dayShift(Request $request)
    {
        $query = Attendance::with(['employee.shift', 'shift'])
            ->whereHas('employee')
            ->filterByShift('day')
            ->latest('attendance_date');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->where('attendance_date', $request->date);
        }

        $attendances = $query->paginate(15)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('type', 'day')->get();
        $title = 'Day Shift Attendance Monitoring';

        $holidayData = $this->resolveHolidaysForCollection($attendances, $request->date);

        return view('staff.attendance.index', array_merge(compact('attendances', 'employees', 'shifts', 'title'), $holidayData));
    }

    public function nightShift(Request $request)
    {
        $query = Attendance::with(['employee.shift', 'shift'])
            ->whereHas('employee')
            ->filterByShift('night')
            ->latest('attendance_date');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date')) {
            $query->where('attendance_date', $request->date);
        }

        $attendances = $query->paginate(15)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::where('type', 'night')->get();
        $title = 'Night Shift Attendance Monitoring (Midnight Crossings)';

        $holidayData = $this->resolveHolidaysForCollection($attendances, $request->date);

        return view('staff.attendance.index', array_merge(compact('attendances', 'employees', 'shifts', 'title'), $holidayData));
    }

    protected function resolveHolidaysForCollection($attendances, ?string $filterDate = null): array
    {
        $dates = $attendances->getCollection()->pluck('attendance_date')->filter()->map(fn ($d) => Carbon::parse($d)->toDateString());
        $min = $filterDate ? Carbon::parse($filterDate)->toDateString() : ($dates->min() ?? Carbon::today()->toDateString());
        $max = $filterDate ? Carbon::parse($filterDate)->toDateString() : ($dates->max() ?? Carbon::today()->toDateString());

        $holidayMap = Holiday::getActiveHolidayMapInRange($min, $max);
        $activeFilterHoliday = $filterDate
            ? ($holidayMap[Carbon::parse($filterDate)->toDateString()] ?? null)
            : Holiday::getHolidayForDate(Carbon::today()->toDateString());

        return compact('holidayMap', 'activeFilterHoliday');
    }

    public function show(Attendance $attendance)
    {
        $attendance->load(['employee.shift', 'shift', 'overtime']);

        return view('staff.attendance.show', compact('attendance'));
    }
}
