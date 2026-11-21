<?php

namespace App\Services;

use App\Mail\LeaveRequestSubmittedMail;
use App\Models\LeaveRequest;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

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

            // 4. Dispatch Email Safely
            $mailable = new LeaveRequestSubmittedMail($leave, $submittedBy);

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
}
