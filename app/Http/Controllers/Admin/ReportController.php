<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Overtime;
use App\Models\Shift;
use App\Services\AttendanceAnalyticsService;
use App\Services\MonthlySummaryPdfService;
use App\Services\WorkTimeClassificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        protected WorkTimeClassificationService $classificationService
    ) {}

    public function index(Request $request)
    {
        $type = $request->get('type', 'attendance');
        $startDate = $request->get('start_date', Carbon::today()->subDays(14)->toDateString());
        $endDate = $request->get('end_date', Carbon::today()->toDateString());
        $employeeId = $request->get('employee_id');
        $shiftId = $request->get('shift_id');
        $status = $request->get('status');

        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();
        $shifts = Shift::all();

        $data = [];

        switch ($type) {
            case 'late':
                $q = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('late_minutes', '>', 0)
                    ->latest('attendance_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->filterByShift($shiftId);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'absence':
                $q = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('status', 'absent')
                    ->latest('attendance_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->filterByShift($shiftId);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'overtime':
                $q = Overtime::with(['employee', 'shift'])
                    ->whereBetween('date', [$startDate, $endDate])
                    ->latest('date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->filterByShift($shiftId);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'leave':
                $q = LeaveRequest::with(['employee', 'leaveType'])
                    ->where(function ($query) use ($startDate, $endDate) {
                        $query->whereBetween('start_date', [$startDate, $endDate])
                            ->orWhereBetween('end_date', [$startDate, $endDate]);
                    })
                    ->latest('start_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($status) {
                    $q->where('status', $status);
                }
                $data = $q->paginate(15)->withQueryString();
                break;

            case 'attendance':
            default:
                $q = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->latest('attendance_date');
                if ($employeeId) {
                    $q->where('employee_id', $employeeId);
                }
                if ($shiftId) {
                    $q->filterByShift($shiftId);
                }
                if ($status) {
                    $q->where('status', $status);
                }
                $data = $q->paginate(15)->withQueryString();
                break;
        }

        return view('admin.reports.index', compact(
            'type',
            'startDate',
            'endDate',
            'employeeId',
            'shiftId',
            'status',
            'employees',
            'shifts',
            'data'
        ));
    }

    /**
     * Resolve date range filter parameters (defaults to Last 30 Days).
     */
    protected function resolveDateRange(Request $request): array
    {
        $tz = config('app.timezone', 'Asia/Colombo');
        $now = Carbon::now($tz);

        $range = $request->get('range');

        // Backward compatibility: if month is provided and range is not, use month
        if (! $range && $request->filled('month')) {
            $month = $request->get('month');
            $parsedMonth = Carbon::parse($month.'-01', $tz);
            $startDate = $parsedMonth->copy()->startOfMonth()->startOfDay();
            $endDate = $parsedMonth->copy()->endOfMonth()->endOfDay();

            return [
                'range' => 'month',
                'rangeLabel' => $parsedMonth->format('F Y'),
                'startDate' => $startDate,
                'endDate' => $endDate,
                'dateRangeFormatted' => $startDate->format('F j, Y').' – '.$endDate->format('F j, Y'),
                'month' => $parsedMonth->format('Y-m'),
                'parsedDate' => $parsedMonth,
            ];
        }

        if (! $range) {
            $range = 'this_month';
        }

        switch ($range) {
            case 'today':
                $rangeLabel = 'Today';
                $startDate = $now->copy()->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;

            case 'yesterday':
                $rangeLabel = 'Yesterday';
                $startDate = $now->copy()->subDay()->startOfDay();
                $endDate = $now->copy()->subDay()->endOfDay();
                break;

            case 'last_7_days':
                $rangeLabel = 'Last 7 Days';
                $startDate = $now->copy()->subDays(6)->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;

            case 'last_30_days':
                $rangeLabel = 'Last 30 Days';
                $startDate = $now->copy()->subDays(29)->startOfDay();
                $endDate = $now->copy()->endOfDay();
                break;

            case 'this_month':
                $rangeLabel = 'This Month';
                $startDate = $now->copy()->startOfMonth()->startOfDay();
                $endDate = $now->copy()->endOfMonth()->endOfDay();
                break;

            case 'last_month':
                $rangeLabel = 'Last Month';
                $startDate = $now->copy()->subMonthNoOverflow()->startOfMonth()->startOfDay();
                $endDate = $now->copy()->subMonthNoOverflow()->endOfMonth()->endOfDay();
                break;

            case 'last_year':
                $rangeLabel = 'Last Year';
                $startDate = $now->copy()->subYear()->startOfYear()->startOfDay();
                $endDate = $now->copy()->subYear()->endOfYear()->endOfDay();
                break;

            case 'custom':
                $rangeLabel = 'Custom Range';
                if ($request->filled('start_date') && $request->filled('end_date')) {
                    $customStart = Carbon::parse($request->get('start_date'), $tz)->startOfDay();
                    $customEnd = Carbon::parse($request->get('end_date'), $tz)->endOfDay();
                    if ($customStart->lte($customEnd)) {
                        $startDate = $customStart;
                        $endDate = $customEnd;
                    } else {
                        $range = 'this_month';
                        $rangeLabel = 'This Month';
                        $startDate = $now->copy()->startOfMonth()->startOfDay();
                        $endDate = $now->copy()->endOfMonth()->endOfDay();
                    }
                } else {
                    $startDate = $now->copy()->startOfMonth()->startOfDay();
                    $endDate = $now->copy()->endOfMonth()->endOfDay();
                }
                break;

            default:
                $range = 'this_month';
                $rangeLabel = 'This Month';
                $startDate = $now->copy()->startOfMonth()->startOfDay();
                $endDate = $now->copy()->endOfMonth()->endOfDay();
                break;
        }

        $dateRangeFormatted = $startDate->isSameDay($endDate)
            ? $startDate->format('F j, Y')
            : $startDate->format('F j, Y').' – '.$endDate->format('F j, Y');

        return [
            'range' => $range,
            'rangeLabel' => $rangeLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dateRangeFormatted' => $dateRangeFormatted,
            'month' => $endDate->format('Y-m'),
            'parsedDate' => $endDate->copy()->startOfMonth(),
        ];
    }

    /**
     * End of Month Report: Complete Monthly Work Summary of all employees in one sheet.
     */
    public function monthly(Request $request)
    {
        $rangeInfo = $this->resolveDateRange($request);
        $search = $request->get('search');
        $shiftId = $request->get('shift_id') ? (int) $request->get('shift_id') : null;

        $data = $this->classificationService->getWorkforceSummaryForDateRange(
            $rangeInfo['startDate'],
            $rangeInfo['endDate'],
            $search,
            $shiftId,
            $rangeInfo['range']
        );
        $shifts = Shift::all();

        $startDate = $rangeInfo['startDate'];
        $endDate = $rangeInfo['endDate'];
        $range = $rangeInfo['range'];
        $rangeLabel = $rangeInfo['rangeLabel'];
        $dateRangeFormatted = $rangeInfo['dateRangeFormatted'];

        return view('admin.reports.monthly', array_merge($data, [
            'shifts' => $shifts,
            'search' => $search,
            'shiftId' => $shiftId,
            'range' => $range,
            'rangeLabel' => $rangeLabel,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'dateRangeFormatted' => $dateRangeFormatted,
            'month' => $rangeInfo['month'],
            'parsedDate' => $rangeInfo['parsedDate'],
            'totalWorkingDaysInMonth' => $data['working_days'],
            'totalCalendarDays' => $data['total_calendar_days'] ?? ($data['working_days'] + $data['weekend_days'] + ($data['holiday_weekdays'] ?? 0)),
            'totalWeekendDaysInMonth' => $data['weekend_days'],
            'nonHolidayWeekends' => $data['non_holiday_weekends'] ?? ($data['weekend_days'] - ($data['weekend_holidays'] ?? 0)),
            'weekendHolidays' => $data['weekend_holidays'] ?? 0,
            'totalHolidaysInMonth' => $data['total_holidays'] ?? 0,
            'totalHolidayWeekdaysInMonth' => $data['holiday_weekdays'] ?? 0,
            'holidayMap' => $data['holiday_map'] ?? [],
            'totalRegularOfficeHoursAll' => $data['total_regular_office_hours_all'],
            'totalOvertimeAll' => $data['total_overtime_all'],
            'totalNightHoursAll' => 0.00,
            'totalNightDaysAll' => $data['total_night_days_all'],
            'totalApprovedRemoteHoursAll' => $data['total_approved_remote_hours_all'],
            'totalApprovedExtraOtHoursAll' => $data['total_approved_extra_ot_hours_all'],
            'totalApprovedExtraHoursAll' => $data['total_approved_extra_hours_all'],
            'totalPendingExtraCountAll' => $data['total_pending_extra_count_all'],
            'totalPendingExtraHoursAll' => $data['total_pending_extra_hours_all'],
            'totalDaysWorkedAll' => $data['total_days_worked_all'],
            'totalRegularOfficeDaysAll' => $data['total_regular_office_days_all'] ?? $data['total_days_worked_all'],
            'totalOtDaysAll' => $data['total_ot_days_all'] ?? 0,
            'totalRemoteDaysAll' => $data['total_remote_days_all'] ?? 0,
            'totalLateDaysAll' => $data['total_late_days_all'],
            'totalAbsentDaysAll' => $data['total_absent_days_all'],
            'totalLeaveDaysAll' => $data['total_leave_days_all'],
            'totalOffDaysWorkedAll' => $data['total_off_days_worked_all'] ?? 0,
            'uniqueOffDaysWorked' => $data['unique_off_days_worked'] ?? 0,
            'employeeOffDayWorkRecords' => $data['employee_off_day_work_records'] ?? ($data['total_off_days_worked_all'] ?? 0),
            'totalHolidayDaysWorkedAll' => $data['total_holiday_days_worked_all'] ?? 0,
            'totalOffDayHoursAll' => $data['total_off_day_hours_all'] ?? 0.0,
            'employeesWithOffDayWork' => $data['employees_with_off_day_work'] ?? 0,
            'totalCumulativeHours' => $data['total_regular_office_hours_all'],
            'employeesWithExtraWork' => $data['employees_with_extra_work'],
        ]));
    }

    /**
     * Export Monthly Work Summary as CSV.
     */
    public function exportMonthly(Request $request): StreamedResponse
    {
        $rangeInfo = $this->resolveDateRange($request);
        $search = $request->get('search');
        $shiftId = $request->get('shift_id') ? (int) $request->get('shift_id') : null;

        $data = $this->classificationService->getWorkforceSummaryForDateRange(
            $rangeInfo['startDate'],
            $rangeInfo['endDate'],
            $search,
            $shiftId,
            $rangeInfo['range']
        );

        $month = $rangeInfo['month'];
        $range = $rangeInfo['range'];
        $startDateStr = $rangeInfo['startDate']->toDateString();
        $endDateStr = $rangeInfo['endDate']->toDateString();

        $filename = "monthly_work_summary_{$month}.csv";
        if ($range !== 'this_month' && $range !== 'month') {
            $filename = "monthly_work_summary_{$range}_{$startDateStr}_to_{$endDateStr}.csv";
        }

        return new StreamedResponse(function () use ($data) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            fputcsv($handle, [
                'Employee ID',
                'Employee Name',
                'Shift',
                'Working Days',
                'Weekend Off-Days',
                'Holiday Weekdays',
                'Total Holidays',
                'Expected Hours',
                'Regular Office Days',
                'Regular Office Hours',
                'OT Days',
                'Overtime (OT) Hours',
                'Night Work (Days)',
                'Remote Days',
                'Full-Day WFH',
                'Half-Day WFH',
                'Hybrid Days',
                'Scheduled Remote Hours',
                'AHR Days',
                'AHR Hours',
                'AHO Days',
                'AHO Hours',
                'WR Days',
                'WR Hours',
                'WO Days',
                'WO Hours',
                'Total Additional Hours',
                'Scheduled Off Days',
                'Off Days Worked',
                'Holiday Days Worked',
                'Off-Day Work Hours',
                'Off-Day Work %',
                'Combined Productive Hours',
                'Leave Days',
                'Late Days',
                'Attendance %',
            ]);

            foreach ($data['summary'] as $row) {
                $emp = $row['employee'];
                fputcsv($handle, [
                    $emp->employee_id,
                    $emp->full_name,
                    $row['shift_name'],
                    $row['working_days'],
                    $data['weekend_days'] ?? 0,
                    $data['holiday_weekdays'] ?? 0,
                    $row['total_holidays'] ?? 0,
                    format_hours_hm($row['expected_hours']),
                    $row['regular_office_days'] ?? $row['days_worked'],
                    format_hours_hm($row['regular_office_hours']),
                    $row['ot_days'] ?? 0,
                    format_hours_hm($row['total_overtime']),
                    $row['night_days'],
                    $row['remote_days'] ?? 0,
                    $row['full_day_wfh_days'] ?? 0,
                    $row['half_day_wfh_days'] ?? 0,
                    $row['hybrid_days'] ?? 0,
                    format_hours_hm($row['scheduled_remote_hours'] ?? $row['remote_work_hours'] ?? 0),
                    $row['ahr_days'] ?? 0,
                    format_hours_hm($row['ahr_hours'] ?? 0),
                    $row['aho_days'] ?? 0,
                    format_hours_hm($row['aho_hours'] ?? 0),
                    $row['wr_days'] ?? 0,
                    format_hours_hm($row['wr_hours'] ?? 0),
                    $row['wo_days'] ?? 0,
                    format_hours_hm($row['wo_hours'] ?? 0),
                    format_hours_hm($row['total_additional_hours'] ?? 0),
                    $row['scheduled_off_days'] ?? 0,
                    $row['off_days_worked'] ?? 0,
                    $row['holiday_days_worked'] ?? 0,
                    format_hours_hm($row['off_day_hours'] ?? 0),
                    number_format($row['off_day_work_percentage'] ?? 0, 1).'%',
                    format_hours_hm($row['combined_total_hours']),
                    $row['days_leave'],
                    $row['days_late'],
                    number_format($row['attendance_percentage'] ?? 0, 1).'%',
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Export Monthly / Custom Range Work Summary as a 2-page A4 PDF report.
     */
    public function exportMonthlyPdf(Request $request, MonthlySummaryPdfService $pdfService): Response
    {
        $rangeInfo = $this->resolveDateRange($request);
        $search = $request->get('search');
        $shiftId = $request->get('shift_id') ? (int) $request->get('shift_id') : null;

        $payload = $pdfService->build(
            $rangeInfo['startDate'],
            $rangeInfo['endDate'],
            $rangeInfo['rangeLabel'],
            $search,
            $shiftId
        );

        $logoPath = public_path('images/inscript-logo-official.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('admin.reports.monthly-pdf', array_merge($payload, [
            'logoBase64' => $logoBase64,
        ]))->setPaper('a4', 'portrait');

        $startStr = $rangeInfo['startDate']->toDateString();
        $endStr = $rangeInfo['endDate']->toDateString();

        if ($payload['isFullMonth']) {
            $filename = 'monthly-work-summary-'.$rangeInfo['startDate']->format('Y-m').'.pdf';
        } elseif ($startStr === $endStr) {
            $filename = "work-summary-{$startStr}.pdf";
        } else {
            $filename = "work-summary-{$startStr}_to_{$endStr}.pdf";
        }

        return $pdf->download($filename);
    }

    public function export(Request $request): StreamedResponse
    {
        $type = $request->get('type', 'attendance');
        $startDate = $request->get('start_date', Carbon::today()->subDays(14)->toDateString());
        $endDate = $request->get('end_date', Carbon::today()->toDateString());
        $employeeId = $request->get('employee_id');
        $shiftId = $request->get('shift_id');
        $status = $request->get('status');

        $filename = "{$type}_report_{$startDate}_to_{$endDate}.csv";

        return new StreamedResponse(function () use ($type, $startDate, $endDate, $employeeId, $shiftId, $status) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            if ($type === 'late') {
                fputcsv($handle, [
                    'Employee ID',
                    'Employee Name',
                    'Shift',
                    'Date',
                    'Expected Check-in',
                    'Actual Check-in',
                    'Late (Minutes)',
                    'Late Reason',
                    'Reason Notes',
                    'Notes',
                ]);
                $records = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where(function ($q) {
                        $q->where('late_minutes', '>', 0)
                            ->orWhere('status', 'late')
                            ->orWhereNotNull('late_reason');
                    })
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->filterByShift($shiftId))
                    ->get();

                foreach ($records as $r) {
                    $expected = $r->shift ? Carbon::parse($r->shift->start_time)->format('h:i A') : 'N/A';
                    $actual = $r->check_in ? $r->check_in->format('h:i A') : 'N/A';
                    fputcsv($handle, [
                        $r->employee?->employee_id ?? 'N/A',
                        $r->employee?->full_name ?? 'Former Employee',
                        $r->shift?->name ?? 'Standard Shift',
                        $r->attendance_date->format('Y-m-d'),
                        $expected,
                        $actual,
                        $r->late_minutes,
                        $r->late_reason ?? 'Unspecified',
                        $r->late_reason_notes ?? '',
                        $r->notes ?? '',
                    ]);
                }
            } elseif ($type === 'absence') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Shift', 'Date', 'Status', 'Notes']);
                $records = Attendance::with(['employee', 'shift'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->where('status', 'absent')
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->filterByShift($shiftId))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee?->employee_id ?? 'N/A',
                        $r->employee?->full_name ?? 'Former Employee',
                        $r->shift?->name ?? 'Standard Shift',
                        $r->attendance_date->format('Y-m-d'),
                        'Absent',
                        $r->notes ?? '',
                    ]);
                }
            } elseif ($type === 'overtime') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Shift', 'Date', 'Regular Hours', 'Overtime Hours', 'Reason', 'Status']);
                $records = Overtime::with(['employee', 'shift'])
                    ->whereBetween('date', [$startDate, $endDate])
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->filterByShift($shiftId))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee?->employee_id ?? 'N/A',
                        $r->employee?->full_name ?? 'Former Employee',
                        $r->shift?->name ?? 'Standard Shift',
                        $r->date->format('Y-m-d'),
                        $r->regular_hours,
                        $r->overtime_hours,
                        $r->reason ?? '',
                        ucfirst($r->status),
                    ]);
                }
            } elseif ($type === 'leave') {
                fputcsv($handle, ['Employee ID', 'Employee Name', 'Leave Type', 'Start Date', 'End Date', 'Days', 'Reason', 'Status', 'Admin Notes']);
                $records = LeaveRequest::with(['employee', 'leaveType'])
                    ->where(function ($query) use ($startDate, $endDate) {
                        $query->whereBetween('start_date', [$startDate, $endDate])
                            ->orWhereBetween('end_date', [$startDate, $endDate]);
                    })
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee?->employee_id ?? 'N/A',
                        $r->employee?->full_name ?? 'Former Employee',
                        $r->leaveType?->name ?? 'N/A',
                        $r->start_date->format('Y-m-d'),
                        $r->end_date->format('Y-m-d'),
                        $r->days,
                        $r->reason,
                        ucfirst($r->status),
                        $r->admin_notes ?? '',
                    ]);
                }
            } else {
                fputcsv($handle, [
                    'Employee ID',
                    'Employee Name',
                    'Shift',
                    'Date',
                    'Check-In',
                    'Check-Out',
                    'Working Hours',
                    'Late (Mins)',
                    'Late Reason',
                    'Review Status',
                    'Early Dep (Mins)',
                    'Overtime Hours',
                    'Status',
                    'Notes',
                ]);
                $records = Attendance::with(['employee', 'shift', 'lateReviewedByUser'])
                    ->whereBetween('attendance_date', [$startDate, $endDate])
                    ->when($employeeId, fn ($q) => $q->where('employee_id', $employeeId))
                    ->when($shiftId, fn ($q) => $q->filterByShift($shiftId))
                    ->when($status, fn ($q) => $q->where('status', $status))
                    ->get();

                foreach ($records as $r) {
                    fputcsv($handle, [
                        $r->employee?->employee_id ?? 'N/A',
                        $r->employee?->full_name ?? 'Former Employee',
                        $r->shift?->name ?? 'Standard Shift',
                        $r->attendance_date->format('Y-m-d'),
                        $r->check_in ? $r->check_in->format('Y-m-d h:i A') : '',
                        $r->check_out ? $r->check_out->format('Y-m-d h:i A') : '',
                        $r->working_hours,
                        $r->late_minutes,
                        $r->late_reason ?? '',
                        $r->late_review_badge['label'] ?? ($r->late_review_status ? ucfirst($r->late_review_status) : ''),
                        $r->early_departure_minutes,
                        $r->overtime_hours,
                        ucfirst($r->status),
                        $r->notes ?? '',
                    ]);
                }
            }

            fclose($handle);
        }, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /**
     * Dedicated Employee Attendance Analytics & Monthly Breakdown.
     */
    public function employeeAnalytics(Request $request, AttendanceAnalyticsService $analyticsService)
    {
        $search = $request->get('search');
        $employeesQuery = Employee::with('shift')->where('status', 'active');

        if ($search) {
            $employeesQuery->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('employee_id', 'like', "%{$search}%");
            });
        }

        $employees = $employeesQuery->orderBy('full_name')->get();

        // Determine employee
        $employeeId = $request->get('employee_id');
        $selectedEmployee = null;
        if ($employeeId) {
            $selectedEmployee = Employee::with('shift')->find($employeeId);
        }
        if (! $selectedEmployee) {
            $selectedEmployee = $employees->first() ?? Employee::with('shift')->where('status', 'active')->first();
        }

        // Determine month and year
        $year = $request->get('year');
        $month = $request->get('month');

        if ($month && str_contains($month, '-')) {
            $parts = explode('-', $month);
            $year = $parts[0];
            $month = $parts[1];
        }

        $now = Carbon::now();
        $year = $year ? (int) $year : (int) $now->format('Y');
        $monthNum = $month ? (int) $month : (int) $now->format('m');
        $monthStr = sprintf('%04d-%02d', $year, $monthNum);

        $analytics = null;
        if ($selectedEmployee) {
            $analytics = $analyticsService->calculateMonthlyAnalytics($selectedEmployee, $monthStr);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'employee' => $selectedEmployee,
                'analytics' => $analytics,
            ]);
        }

        $availableMonths = $analyticsService->getAvailableMonths();
        $availableYears = $analyticsService->getAvailableYears();
        $allActiveEmployees = Employee::with('shift')->where('status', 'active')->orderBy('full_name')->get();

        return view('admin.reports.analytics', compact(
            'selectedEmployee',
            'employees',
            'allActiveEmployees',
            'analytics',
            'year',
            'monthNum',
            'monthStr',
            'search',
            'availableMonths',
            'availableYears'
        ));
    }
}
