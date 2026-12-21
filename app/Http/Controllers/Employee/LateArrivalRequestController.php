<?php

namespace App\Http\Controllers\Employee;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\LateArrivalRequest;
use App\Services\ActionableNotificationService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LateArrivalRequestController extends Controller
{
    public function index(Request $request): View
    {
        $employee = auth()->user()?->employee;
        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $query = LateArrivalRequest::with('actionedByUser')
            ->where('employee_id', $employee->id)
            ->latest('attendance_date')
            ->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }
        if ($request->filled('attendance_date')) {
            $query->whereDate('attendance_date', $request->get('attendance_date'));
        }
        if ($request->filled('reason_category')) {
            $query->where('reason_category', $request->get('reason_category'));
        }

        $requests = $query->paginate(12)->withQueryString();

        $baseStats = LateArrivalRequest::where('employee_id', $employee->id);
        $stats = [
            'pending_count' => (clone $baseStats)->where('status', 'pending')->count(),
            'approved_count' => (clone $baseStats)->where('status', 'approved')->count(),
            'rejected_count' => (clone $baseStats)->where('status', 'rejected')->count(),
            'total_count' => (clone $baseStats)->count(),
        ];

        return view('employee.late_arrival_requests.index', compact('requests', 'stats', 'employee'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = auth()->user();
        $employee = $user?->employee;
        if (! $employee) {
            abort(403, 'Employee profile not associated with this account.');
        }

        $validated = $request->validate([
            'attendance_date' => ['required', 'date', 'after_or_equal:'.Carbon::today()->toDateString()],
            'expected_arrival_time' => ['required', 'date_format:H:i'],
            'reason_category' => ['required', Rule::in(LateArrivalRequest::REASON_CATEGORIES)],
            'reason_explanation' => ['nullable', 'string', 'max:1000', 'required_if:reason_category,Other'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:5120'],
        ], [
            'reason_explanation.required_if' => 'Please provide an explanation when selecting Other.',
        ]);

        $date = Carbon::parse($validated['attendance_date'])->startOfDay();
        $dateStr = $date->toDateString();

        // Scheduled working day check (Mon-Fri, non-holiday)
        if ($date->isWeekend()) {
            return back()->withErrors(['attendance_date' => 'Advance Late Arrival Requests can only be submitted for scheduled Monday–Friday working days.'])->withInput();
        }

        if (Holiday::getHolidayForDate($dateStr)) {
            return back()->withErrors(['attendance_date' => 'Advance Late Arrival Requests cannot be submitted for public or company holidays.'])->withInput();
        }

        // Expected arrival time must be later than 09:00 AM
        if ($validated['expected_arrival_time'] <= '09:00') {
            return back()->withErrors(['expected_arrival_time' => 'Expected arrival time must be later than the official 09:00 AM start time.'])->withInput();
        }

        // Check existing attendance for that date
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateStr)
            ->first();

        if ($attendance && ! is_null($attendance->check_in)) {
            return back()->withErrors(['attendance_date' => 'You have already checked in for this date. Please use the post-arrival late reason submission option instead.'])->withInput();
        }

        // Must be submitted before 09:00 AM on the target day
        $now = Carbon::now();
        if ($date->isToday() && $now->format('H:i') >= '09:00') {
            return back()->withErrors(['attendance_date' => 'Advance Late Arrival Requests for today must be submitted before 09:00 AM. Please submit a late reason after checking in.'])->withInput();
        }

        // Prevent duplicate active (pending or approved) requests for the same date
        $duplicate = LateArrivalRequest::where('employee_id', $employee->id)
            ->whereDate('attendance_date', $dateStr)
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($duplicate) {
            return back()->withErrors(['attendance_date' => 'You already have an active (pending or approved) Late Arrival Request for this date.'])->withInput();
        }

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('late-arrival-attachments', 'local');
        }

        $lateRequest = LateArrivalRequest::create([
            'employee_id' => $employee->id,
            'attendance_id' => $attendance?->id,
            'attendance_date' => $dateStr,
            'expected_arrival_time' => $validated['expected_arrival_time'],
            'reason_category' => $validated['reason_category'],
            'reason_explanation' => $validated['reason_explanation'] ?? null,
            'attachment_path' => $attachmentPath,
            'status' => 'pending',
        ]);

        app(ActionableNotificationService::class)->notifyApprovers(
            'late_arrival',
            $lateRequest->id,
            'late_arrival_submitted',
            "New Late Arrival Request: {$employee->full_name}",
            "{$employee->full_name} expects to arrive at {$lateRequest->formatted_expected_arrival_time} on {$lateRequest->attendance_date->format('M d, Y')} ({$lateRequest->reason_category}).",
            'clock'
        );

        return back()->with('success', 'Advance Late Arrival Request submitted for administrator review.');
    }

    public function cancel(LateArrivalRequest $lateArrivalRequest): RedirectResponse
    {
        $employee = auth()->user()?->employee;
        if (! $employee || (int) $lateArrivalRequest->employee_id !== (int) $employee->id) {
            abort(403, 'Unauthorized access to late arrival request.');
        }

        if ($lateArrivalRequest->status !== 'pending') {
            return back()->withErrors(['late_arrival' => 'Only pending Late Arrival Requests can be cancelled.']);
        }

        $lateArrivalRequest->update(['status' => 'cancelled']);

        app(ActionableNotificationService::class)->completeRequestNotifications(
            'late_arrival',
            $lateArrivalRequest->id,
            $employee,
            $lateArrivalRequest->attendance_date?->format('M d, Y')
        );

        return back()->with('success', 'Pending Late Arrival Request cancelled.');
    }

    public function attachment(LateArrivalRequest $lateArrivalRequest): StreamedResponse
    {
        $employee = auth()->user()?->employee;
        if (! $employee || (int) $lateArrivalRequest->employee_id !== (int) $employee->id) {
            abort(403, 'Unauthorized access to attachment.');
        }

        if (! $lateArrivalRequest->attachment_path || ! Storage::disk('local')->exists($lateArrivalRequest->attachment_path)) {
            abort(404, 'Attachment not found.');
        }

        return Storage::disk('local')->download($lateArrivalRequest->attachment_path);
    }
}
