<?php

namespace App\Services;

use App\Mail\LeaveRequestStatusUpdatedMail;
use App\Mail\LeaveRequestSubmittedMail;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

class LeaveNotificationService
{
    /**
     * Send email notification to configured recipients for a newly submitted leave request.
     * Guaranteed never to fail or roll back the calling transaction.
     */
    public function notifyLeaveSubmitted(LeaveRequest $leave, string $submittedBy = 'Employee'): bool
    {
        try {
            // Do not send notifications for rejected requests
            if ($leave->status === 'rejected') {
                return false;
            }

            // 1. Resolve Primary Recipient (TO)
            $to = Setting::get('leave_notification_to_email');
            if (empty($to)) {
                $to = User::where('role', 'super_admin')->value('email')
                    ?: Setting::get('company_email', 'info@inscript.lk');
            }

            $to = is_string($to) ? trim($to) : '';

            // 2. Validate Primary Recipient
            if (empty($to) || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
                Log::warning('Leave request notification skipped: No valid primary recipient (TO) configured.', [
                    'leave_id' => $leave->id,
                    'configured_to' => $to,
                ]);

                return false;
            }

            // 3. Resolve Optional Copy Recipient (CC)
            $rawCc = Setting::get('leave_notification_cc_email');
            $cc = null;
            if (! empty($rawCc) && is_string($rawCc)) {
                $trimmedCc = trim($rawCc);
                if (filter_var($trimmedCc, FILTER_VALIDATE_EMAIL) && strtolower($trimmedCc) !== strtolower($to)) {
                    $cc = $trimmedCc;
                }
            }

            // 4. Dispatch Email Safely (Directs to Super Admin Leaves & Extra Work Summary)
            $viewUrl = Route::has('super_admin.leaves_extra_work.summary')
                ? route('super_admin.leaves_extra_work.summary')
                : url('/super-admin/leaves-extra-work-summary');

            $mailable = new LeaveRequestSubmittedMail($leave, $submittedBy, $viewUrl);

            if ($cc) {
                Mail::to($to)->cc($cc)->send($mailable);
            } else {
                Mail::to($to)->send($mailable);
            }

            Log::info('Leave request notification email dispatched successfully.', [
                'leave_id' => $leave->id,
                'to' => $to,
                'cc' => $cc,
                'submitted_by' => $submittedBy,
            ]);

            return true;
        } catch (\Throwable $e) {
            // Never allow email sending errors to disrupt or roll back leave requests
            Log::warning('Leave request notification email failed to send: '.$e->getMessage(), [
                'leave_id' => $leave->id ?? null,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    /**
     * Notify employee when their leave request status is updated (approved/rejected).
     * Guaranteed never to fail or roll back the calling transaction.
     */
    public function notifyLeaveStatusChanged(
        LeaveRequest $leave,
        string $status,
        ?string $reason = null,
        ?string $actionedByName = null
    ): bool {
        try {
            $leave->loadMissing(['employee.user', 'leaveType', 'actionedByUser']);
            $employee = $leave->employee;
            if (! $employee) {
                return false;
            }

            $recipientEmail = $employee->email ?: $employee->user?->email;
            if (empty($recipientEmail) || ! filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                Log::info('Leave status notification skipped: Employee has no valid email.', [
                    'leave_id' => $leave->id,
                    'employee_id' => $employee->id,
                ]);

                return false;
            }

            $actionedByName = $actionedByName ?? $leave->actionedByUser?->name ?? 'Management';
            $portalUrl = Route::has('employee.leave.index') ? route('employee.leave.index') : url('/');
            $mailable = new LeaveRequestStatusUpdatedMail($leave, $status, $reason, $portalUrl, $actionedByName);
            Mail::to($recipientEmail)->send($mailable);

            Log::info('Leave request status notification email dispatched successfully.', [
                'leave_id' => $leave->id,
                'employee_email' => $recipientEmail,
                'status' => $status,
                'actioned_by' => $actionedByName,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::warning('Leave status notification email failed to send: '.$e->getMessage(), [
                'leave_id' => $leave->id ?? null,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
