<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Services\WorkTimeClassificationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403);
        }

        $query = Attendance::with('shift')
            ->where('employee_id', $employee->id)
            ->latest('attendance_date');

        if ($request->filled('month')) {
            $date = Carbon::parse($request->month.'-01');
            $query->whereYear('attendance_date', $date->year)
                ->whereMonth('attendance_date', $date->month);
        }

        if ($request->filled('date')) {
            $query->whereDate('attendance_date', $request->date);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('shift', function ($sq) use ($search) {
                    $sq->where('name', 'like', "%{$search}%");
                })->orWhere('late_reason', 'like', "%{$search}%")
                    ->orWhere('late_reason_notes', 'like', "%{$search}%");
            });
        }

        $attendances = $query->paginate(15)->withQueryString();

        $stats = [
            'present' => Attendance::where('employee_id', $employee->id)->where('status', 'present')->count(),
            'late' => Attendance::where('employee_id', $employee->id)->where('status', 'late')->count(),
            'absent' => Attendance::where('employee_id', $employee->id)->where('status', 'absent')->count(),
            'total_hours' => (float) Attendance::where('employee_id', $employee->id)->sum('working_hours'),
        ];

        $datesOnPage = $attendances->getCollection()->pluck('attendance_date')->filter()->map(fn ($d) => Carbon::parse($d)->toDateString());
        $minDate = $datesOnPage->min() ?? Carbon::today()->toDateString();
        $maxDate = $datesOnPage->max() ?? Carbon::today()->toDateString();
        $holidayMap = Holiday::getActiveHolidayMapInRange($minDate, $maxDate);

        return view('employee.attendance.index', compact('attendances', 'stats', 'holidayMap'));
    }

    /**
     * Personal Monthly Summary: Total days worked & strictly classified hours for this employee.
     */
    public function monthlySummary(Request $request, WorkTimeClassificationService $classificationService)
    {
        $employee = auth()->user()->employee;
        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $data = $classificationService->getMonthlySummaryForEmployee($employee, $month);

        $parsedDate = $data['parsed_date'];
        $attendances = $data['attendances'];
        $extraWorks = $data['extra_works'];
        $daysWorked = $data['days_worked'];
        $daysPresent = $data['days_present'];
        $daysLate = $data['days_late'];
        $daysHalfDay = $data['days_half_day'];
        $daysAbsent = $data['days_absent'];
        $daysLeave = $data['days_leave'];
        $daysOff = $data['days_off'];

        // Strictly distinct categories
        $regularOfficeHours = $data['regular_office_hours'];
        $totalHoursWorked = $regularOfficeHours; // strictly regular office work, NEVER mixed with OT/Night/Remote!
        $totalOvertime = $data['overtime_hours'];
        $totalNightHours = 0.00;
        $totalNightDays = $data['night_days'];
        $approvedRemoteHours = $data['remote_hours'];

        // Approved extra aggregates
        $approvedExtraOtHours = (float) $extraWorks->where('status', 'approved')->where('work_type', 'overtime')->sum('duration_hours');
        $approvedExtraNightHours = 0.00;
        $totalApprovedExtraHours = round($approvedExtraOtHours + $approvedRemoteHours, 2);

        $pendingExtraHours = $data['pending_extra_hours'];
        $pendingExtraCount = $data['pending_extra_count'];
        $grandTotalHours = $data['grand_total_hours'];
        $totalLateMinutes = (int) $attendances->sum('late_minutes');

        $extraWorksByDay = $extraWorks->groupBy(function ($ew) {
            return (int) $ew->work_date->format('j');
        });

        $dailyRecords = $data['daily_records'];

        return view('employee.attendance.monthly_summary', compact(
            'employee',
            'month',
            'parsedDate',
            'attendances',
            'daysWorked',
            'totalHoursWorked',
            'regularOfficeHours',
            'daysPresent',
            'daysLate',
            'daysHalfDay',
            'daysAbsent',
            'daysLeave',
            'daysOff',
            'totalOvertime',
            'totalNightHours',
            'totalNightDays',
            'totalLateMinutes',
            'extraWorks',
            'approvedRemoteHours',
            'approvedExtraOtHours',
            'approvedExtraNightHours',
            'totalApprovedExtraHours',
            'pendingExtraHours',
            'pendingExtraCount',
            'grandTotalHours',
            'extraWorksByDay',
            'dailyRecords',
            'data'
        ));
    }

    /**
     * Record or update late arrival reason for the employee's own late shift.
     */
    public function submitLateReason(Request $request, Attendance $attendance)
    {
        $employee = auth()->user()->employee;
        if (! $employee || (int) $attendance->employee_id !== (int) $employee->id) {
            abort(403, 'Unauthorized access to this attendance record.');
        }

        Gate::authorize('manageLateReason', $attendance);

        if ($attendance->status !== 'late' && (int) $attendance->late_minutes <= 0 && empty($attendance->late_reason)) {
            return back()->with('error', 'Late reason is only applicable for late attendance records.');
        }

        $validated = $request->validate([
            'late_reason' => [
                'required',
                'string',
                function ($attribute, $value, $fail) {
                    if (! in_array(Attendance::normalizeLateReason($value), Attendance::PREDEFINED_LATE_REASONS, true)) {
                        $fail('The selected late arrival reason is invalid.');
                    }
                },
            ],
            'late_reason_notes' => 'nullable|string|max:1000',
            'late_reason_other_explanation' => 'nullable|string|max:255',
        ]);

        $normalizedReason = Attendance::normalizeLateReason($validated['late_reason']);
        $otherExplanation = trim($validated['late_reason_other_explanation'] ?? '');
        $notes = trim($validated['late_reason_notes'] ?? '');

        if ($normalizedReason === 'Other') {
            if ($otherExplanation === '' && $notes === '') {
                return back()->withErrors(['late_reason_other_explanation' => 'Please provide an explanation when selecting "Other".'])->withInput();
            }

            if ($otherExplanation !== '') {
                $finalNotes = ($notes !== '' && $notes !== $otherExplanation)
                    ? "{$otherExplanation} — {$notes}"
                    : $otherExplanation;
            } else {
                $finalNotes = $notes;
            }
        } else {
            $finalNotes = $notes !== '' ? $notes : null;
        }

        $isEdit = ! empty($attendance->late_reason);
        $attendance->late_reason = $normalizedReason;
        $attendance->late_reason_notes = $finalNotes;
        $attendance->late_reason_recorded_by = auth()->id();
        $attendance->late_reason_recorded_at = Carbon::now();
        $attendance->save();

        $action = $isEdit ? 'employee_updated_reason' : 'employee_submitted_reason';
        $auditText = ($isEdit ? 'Employee updated reason: ' : 'Employee recorded reason: ').$normalizedReason.(! empty($attendance->late_reason_notes) ? " | Notes: {$attendance->late_reason_notes}" : '');

        $attendance->recordLateArrivalAudit($action, auth()->id(), $auditText);

        $message = $isEdit
            ? 'Late arrival reason updated successfully.'
            : 'Late arrival reason recorded successfully.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'attendance' => $attendance,
            ]);
        }

        return back()->with('success', $message);
    }
}
