@php
    $startDate = \Carbon\Carbon::parse($leave->start_date);
    $endDate = \Carbon\Carbon::parse($leave->end_date);
    $isSingleDay = $startDate->isSameDay($endDate);
    $totalDaysNum = (float) ($leave->days ?? $leave->total_days ?? 1);
    $dayCountFormatted = ($totalDaysNum == (int) $totalDaysNum) ? (int) $totalDaysNum : $totalDaysNum;
    $dayWord = ($totalDaysNum == 1) ? 'day' : 'days';

    $statusLower = strtolower($status);
    $isApproved = ($statusLower === 'approved');
    $isRejected = ($statusLower === 'rejected');

    if ($isApproved) {
        $badgeBg = '#d1fae5';
        $badgeText = '#065f46';
        $badgeBorder = '#a7f3d0';
        $topBarColor = '#10B981';
        $badgeLabel = 'APPROVED';
        $headline = 'Your leave request has been approved.';
        $subline = 'Your leave application has been approved by management and recorded on the attendance ledger.';
    } elseif ($isRejected) {
        $badgeBg = '#fee2e2';
        $badgeText = '#991b1b';
        $badgeBorder = '#fecaca';
        $topBarColor = '#e02b35';
        $badgeLabel = 'REJECTED';
        $headline = 'Your leave request has been rejected.';
        $subline = 'Your leave application has been reviewed and declined by management.';
    } else {
        $badgeBg = '#fdf0c8';
        $badgeText = '#8a6410';
        $badgeBorder = '#f6d896';
        $topBarColor = '#d99a0b';
        $badgeLabel = 'PENDING';
        $headline = 'Your leave request is pending review.';
        $subline = 'Your leave application is currently awaiting management review.';
    }

    $actionedUserDisplay = $actionedByName ?? $leave->actionedByUser?->name ?? 'Management';
    $actionedTimeDisplay = $leave->actioned_at 
        ? \Carbon\Carbon::parse($leave->actioned_at)->timezone(config('app.timezone', 'Asia/Colombo'))->format('M j, Y \a\t g:i A')
        : now()->timezone(config('app.timezone', 'Asia/Colombo'))->format('M j, Y \a\t g:i A');
@endphp
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $headline }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #eef1f4; font-family: 'Segoe UI', Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased; color: #0b2a3b;">
    <!-- Hidden Preheader -->
    <div style="display: none; max-height: 0px; overflow: hidden; font-size: 1px; line-height: 1px; color: #ffffff; opacity: 0; mso-hide: all;">
        {{ $headline }} Leave period: {{ $startDate->format('M j, Y') }} ({{ $dayCountFormatted }} {{ $dayWord }}).
    </div>

    <!-- Page Wrapper -->
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #eef1f4; padding: 32px 12px;">
        <tr>
            <td align="center" valign="top">
                <!-- Email Container Card -->
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; border-radius: 14px; overflow: hidden; border-collapse: separate; box-shadow: 0 4px 14px rgba(11, 42, 59, 0.06);">
                    <!-- 1. Top Color Bar -->
                    <tr>
                        <td height="5" style="background-color: {{ $topBarColor }}; font-size: 0px; line-height: 5px; mso-line-height-rule: exactly;">
                            &nbsp;
                        </td>
                    </tr>

                    <!-- 2. Main Content Card -->
                    <tr>
                        <td style="padding: 28px 32px 32px 32px;">
                            <!-- Brand Row -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 24px;">
                                <tr>
                                    <td align="left" valign="middle">
                                        <span style="font-size: 15px; font-weight: 700; color: #0b2a3b; letter-spacing: 0.2px;">
                                            INSCRIPT Workforce
                                        </span>
                                    </td>
                                    <td align="right" valign="middle">
                                        <span style="display: inline-block; background-color: {{ $badgeBg }}; color: {{ $badgeText }}; border: 1px solid {{ $badgeBorder }}; font-size: 11px; font-weight: 800; padding: 4px 12px; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.5px;">
                                            {{ $badgeLabel }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <!-- Headline & Subline -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 22px;">
                                <tr>
                                    <td align="left">
                                        <h1 style="margin: 0 0 6px 0; font-size: 20px; font-weight: 700; color: #0b2a3b; line-height: 1.35;">
                                            {{ $headline }}
                                        </h1>
                                        <p style="margin: 0; font-size: 13px; color: #6b7a88; line-height: 1.45;">
                                            {{ $subline }}
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <!-- Leave Period Highlight Box -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f8fafc; border: 1px solid #e6ebf0; border-radius: 10px; margin-bottom: 22px;">
                                <tr>
                                    <td style="padding: 16px;">
                                        <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                            <tr>
                                                <td width="54" valign="middle" align="center" style="background-color: #0b2a3b; border-radius: 8px; padding: 8px 4px; color: #ffffff;">
                                                    <div style="font-size: 10px; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px; opacity: 0.85;">
                                                        {{ $startDate->format('M') }}
                                                    </div>
                                                    <div style="font-size: 20px; font-weight: 800; line-height: 1.1;">
                                                        {{ $startDate->format('d') }}
                                                    </div>
                                                </td>
                                                <td style="padding-left: 14px;" valign="middle">
                                                    <div style="font-size: 14px; font-weight: 700; color: #0b2a3b; margin-bottom: 2px;">
                                                        @if($isSingleDay)
                                                            {{ $startDate->format('l, F j, Y') }}
                                                        @else
                                                            {{ $startDate->format('M j, Y') }} &ndash; {{ $endDate->format('M j, Y') }}
                                                        @endif
                                                    </div>
                                                    <div style="font-size: 12px; color: #6b7a88;">
                                                        {{ $leave->leaveType?->name ?? 'Standard Leave' }},
                                                        <span style="color: {{ $isApproved ? '#065f46' : '#e02b35' }}; font-weight: 700;">
                                                            {{ $dayCountFormatted }} working {{ $dayWord }}
                                                        </span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Details Table -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 22px; border-collapse: collapse;">
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; font-size: 13px; color: #6b7a88; border-bottom: 1px solid #e6ebf0;">
                                        Employee
                                    </td>
                                    <td valign="top" style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #0b2a3b; border-bottom: 1px solid #e6ebf0;">
                                        {{ $leave->employee?->full_name ?? 'N/A' }}
                                        <span style="font-size: 11px; color: #6b7a88; font-weight: 400; font-family: monospace;">
                                            ({{ $leave->employee?->employee_id ?? 'EMP' }})
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; font-size: 13px; color: #6b7a88; border-bottom: 1px solid #e6ebf0;">
                                        Leave Type
                                    </td>
                                    <td valign="top" style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #0b2a3b; border-bottom: 1px solid #e6ebf0;">
                                        {{ $leave->leaveType?->name ?? 'Standard Leave' }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; font-size: 13px; color: #6b7a88; border-bottom: 1px solid #e6ebf0;">
                                        Current Status
                                    </td>
                                    <td valign="top" style="padding: 10px 0; font-size: 13px; border-bottom: 1px solid #e6ebf0;">
                                        <span style="display: inline-block; background-color: {{ $badgeBg }}; color: {{ $badgeText }}; border: 1px solid {{ $badgeBorder }}; font-size: 10px; font-weight: 800; padding: 2px 8px; border-radius: 9999px; text-transform: uppercase;">
                                            {{ $badgeLabel }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; font-size: 13px; color: #6b7a88; border-bottom: 1px solid #e6ebf0;">
                                        {{ $isApproved ? 'Approved By' : ($isRejected ? 'Rejected By' : 'Reviewed By') }}
                                    </td>
                                    <td valign="top" style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #0b2a3b; border-bottom: 1px solid #e6ebf0;">
                                        {{ $actionedUserDisplay }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="140" valign="top" style="padding: 10px 0; font-size: 13px; color: #6b7a88; border-bottom: 1px solid #e6ebf0;">
                                        {{ $isApproved ? 'Approval Date & Time' : ($isRejected ? 'Rejection Date & Time' : 'Decision Date & Time') }}
                                    </td>
                                    <td valign="top" style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #0b2a3b; border-bottom: 1px solid #e6ebf0;">
                                        {{ $actionedTimeDisplay }}
                                    </td>
                                </tr>
                            </table>

                            <!-- Rejection Reason Box (if applicable) -->
                            @if(!empty($reason))
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: {{ $isRejected ? '#fef2f2' : '#f8fafc' }}; border-left: 4px solid {{ $isRejected ? '#e02b35' : '#0b2a3b' }}; border-radius: 4px; margin-bottom: 22px;">
                                <tr>
                                    <td style="padding: 12px 16px;">
                                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: {{ $isRejected ? '#991b1b' : '#6b7a88' }}; margin-bottom: 4px;">
                                            {{ $isRejected ? 'Reason for Rejection' : 'Reviewer Notes' }}
                                        </div>
                                        <div style="font-size: 13px; color: #0b2a3b; line-height: 1.55;">
                                            {{ $reason }}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            @endif

                            <!-- Centered Red Button Linking to Portal -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 8px;">
                                <tr>
                                    <td align="center">
                                        <table border="0" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td align="center" style="border-radius: 8px; background-color: #e02b35;">
                                                    <a href="{{ $portalUrl }}" target="_blank" style="display: inline-block; padding: 13px 32px; font-family: 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 14px; font-weight: 700; color: #ffffff; text-decoration: none; border-radius: 8px; background-color: #e02b35; line-height: 1.2;">
                                                        View Leave Requests &rarr;
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e6ebf0; padding: 22px 32px; text-align: center;">
                            <p style="margin: 0 0 6px 0; font-size: 12px; color: #6b7a88; line-height: 1.5;">
                                This is an automated notification from the INSCRIPT Attendance &amp; Workforce Management System. Please do not reply directly to this email.
                            </p>
                            <p style="margin: 0; font-size: 12px; color: #6b7a88; line-height: 1.5;">
                                &copy; {{ date('Y') }} INSCRIPT (Private) Limited. All rights reserved.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
