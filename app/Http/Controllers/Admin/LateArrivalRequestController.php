<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\LateArrivalRequest;
use App\Models\SystemNotification;
use App\Services\ActionableNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LateArrivalRequestController extends Controller
{
    public function index(Request $request): View
    {
        $query = LateArrivalRequest::with(['employee', 'attendance', 'actionedByUser'])
            ->whereHas('employee')
            ->latest('attendance_date')
            ->latest('id');

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->integer('employee_id'));
        }
        if ($request->filled('attendance_date')) {
            $query->whereDate('attendance_date', $request->get('attendance_date'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->get('status'));
        }
        if ($request->filled('reason_category')) {
            $query->where('reason_category', $request->get('reason_category'));
        }

        $requests = $query->paginate(15)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('full_name')->get();

        $stats = [
            'pending_count' => LateArrivalRequest::where('status', 'pending')->count(),
            'approved_count' => LateArrivalRequest::where('status', 'approved')->count(),
            'rejected_count' => LateArrivalRequest::where('status', 'rejected')->count(),
            'total_count' => LateArrivalRequest::count(),
        ];

        return view('admin.late_arrival_requests.index', compact('requests', 'employees', 'stats'));
    }

    public function updateStatus(Request $request, LateArrivalRequest $lateArrivalRequest): RedirectResponse
    {
        $user = auth()->user();
        $isSuperAdmin = (bool) ($user->is_super_admin || $user->role === 'super_admin');
        if ($user->role !== 'admin' || $isSuperAdmin) {
            abort(403, 'Only administrators can approve or reject Late Arrival Requests.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        // Critical Rule: Approving/rejecting an advance request records permission only;
        // it NEVER modifies attendance check-in time, late_minutes, status, or payroll.
        $lateArrivalRequest->update([
            'status' => $validated['status'],
            'admin_notes' => $validated['admin_notes'] ?? $lateArrivalRequest->admin_notes,
            'actioned_by' => $user->id,
            'actioned_at' => now(),
        ]);

        app(ActionableNotificationService::class)->completeRequestNotifications(
            'late_arrival',
            $lateArrivalRequest->id,
            $lateArrivalRequest->employee,
            $lateArrivalRequest->attendance_date?->format('M d, Y')
        );

        if ($lateArrivalRequest->employee && $lateArrivalRequest->employee->user_id) {
            $notifType = $validated['status'] === 'approved' ? 'late_arrival_approved' : 'late_arrival_rejected';
            $notesSuffix = ($validated['status'] === 'rejected' && filled($validated['admin_notes']))
                ? " Reason: {$validated['admin_notes']}"
                : '';
            SystemNotification::create([
                'user_id' => $lateArrivalRequest->employee->user_id,
                'type' => $notifType,
                'title' => 'Late Arrival Request '.ucfirst($validated['status']),
                'message' => "Your advance Late Arrival Request for {$lateArrivalRequest->attendance_date->format('M d, Y')} ({$lateArrivalRequest->formatted_expected_arrival_time}) has been {$validated['status']}.{$notesSuffix}",
                'icon' => 'clock',
                'is_read' => false,
                'data' => [
                    'request_type' => 'late_arrival',
                    'request_id' => $lateArrivalRequest->id,
                ],
            ]);
        }

        return back()->with('success', "Late Arrival Request {$validated['status']}.");
    }

    public function attachment(LateArrivalRequest $lateArrivalRequest): StreamedResponse
    {
        if (! $lateArrivalRequest->attachment_path || ! Storage::disk('local')->exists($lateArrivalRequest->attachment_path)) {
            abort(404, 'Attachment not found.');
        }

        return Storage::disk('local')->download($lateArrivalRequest->attachment_path);
    }
}
