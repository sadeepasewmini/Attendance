@php
    $startDate = \Carbon\Carbon::parse($leave->start_date);
    $endDate = \Carbon\Carbon::parse($leave->end_date);
    $isSingleDay = $startDate->isSameDay($endDate);
    $totalDaysNum = (float) $leave->total_days;
    $dayCountFormatted = ($totalDaysNum == (int) $totalDaysNum) ? (int) $totalDaysNum : $totalDaysNum;
    $dayWord = ($totalDaysNum == 1) ? 'day' : 'days';
@endphp
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>New leave request from {{ $leave->employee_name }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #eef1f4; font-family: 'Segoe UI', Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased; color: #0b2a3b;">
    <!-- Hidden preheader text for inbox preview -->
    <div style="display: none; max-height: 0px; overflow: hidden; font-size: 1px; line-height: 1px; color: #ffffff; opacity: 0; mso-hide: all;">
        {{ $leave->employee_name }} has requested leave. Please review this request in the portal to approve or reject it.
    </div>

    <!-- Main Background Table -->
    <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #eef1f4; padding: 32px 12px;">
        <tr>
            <td align="center" valign="top">
                <!-- Email Card Container (Max Width: 600px, 14px rounded corners) -->
                <table border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 600px; background-color: #ffffff; border-radius: 14px; overflow: hidden; border-collapse: separate; box-shadow: 0 4px 14px rgba(11, 42, 59, 0.06);">
                    <!-- 1. Top 5px Red Accent Bar -->
                    <tr>
                        <td height="5" style="background-color: #e02b35; font-size: 0px; line-height: 5px; mso-line-height-rule: exactly;">
                            &nbsp;
                        </td>
                    </tr>

                    <!-- Card Body -->
                    <tr>
                        <td style="padding: 28px 32px 32px 32px;">
                            <!-- 2. Brand Row -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 24px;">
                                <tr>
                                    <td align="left" valign="middle">
                                        <span style="font-size: 15px; font-weight: 700; color: #0b2a3b; letter-spacing: 0.2px;">
                                            INSCRIPT Workforce
                                        </span>
                                    </td>
                                    <td align="right" valign="middle">
                                        <span style="display: inline-block; background-color: #fef3c7; color: #92400e; font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 9999px; text-transform: uppercase; letter-spacing: 0.5px;">
                                            Awaiting review
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <!-- 3. Headline & Subline -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 22px;">
                                <tr>
                                    <td align="left">
                                        <h1 style="margin: 0 0 6px 0; font-size: 20px; font-weight: 700; color: #0b2a3b; line-height: 1.35;">
                                            {{ $leave->employee_name }} has requested leave
                                        </h1>
                                        <p style="margin: 0; font-size: 13px; color: #6b7a88; line-height: 1.45;">
                                            Please review this request in the portal to approve or reject it.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <!-- 4. Date Highlight Box -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f8fafc; border: 1px solid #e6ebf0; border-radius: 10px; margin-bottom: 24px;">
                                <tr>
                                    <td style="padding: 14px 16px;">
                                        <table border="0" cellpadding="0" cellspacing="0" width="100%">
                                            <tr>
                                                <!-- Navy Date Tile (Month small, Day large) -->
                                                <td width="52" valign="middle" align="center">
                                                    <table border="0" cellpadding="0" cellspacing="0" style="background-color: #0b2a3b; border-radius: 8px; width: 50px; text-align: center;">
                                                        <tr>
                                                            <td style="padding: 6px 2px 2px 2px; font-size: 10px; font-weight: 700; color: #ffffff; text-transform: uppercase; letter-spacing: 0.5px; opacity: 0.85; line-height: 11px;">
                                                                {{ $startDate->format('M') }}
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td style="padding: 0 2px 6px 2px; font-size: 20px; font-weight: 800; color: #ffffff; line-height: 22px;">
                                                                {{ $startDate->format('d') }}
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                                <!-- Date & Leave Type Details -->
                                                <td valign="middle" style="padding-left: 14px;">
                                                    <div style="font-size: 15px; font-weight: 700; color: #0b2a3b; line-height: 1.35; margin-bottom: 3px;">
                                                        @if($isSingleDay)
                                                            {{ $startDate->format('l, F j, Y') }}
                                                        @else
                                                            {{ $startDate->format('M j, Y') }} &ndash; {{ $endDate->format('M j, Y') }}
                                                        @endif
                                                    </div>
                                                    <div style="font-size: 13px; color: #6b7a88; line-height: 1.35;">
                                                        {{ $leave->leave_type }}, <span style="color: #e02b35; font-weight: 700;">{{ $dayCountFormatted }} working {{ $dayWord }}</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- 5. Details List with Thin Dividers -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 22px; border-collapse: collapse;">
                                <tr>
                                    <td width="130" valign="top" style="padding: 10px 0; font-size: 13px; color: #6b7a88; border-bottom: 1px solid #e6ebf0;">
                                        Employee
                                    </td>
                                    <td valign="top" style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #0b2a3b; border-bottom: 1px solid #e6ebf0;">
                                        {{ $leave->employee_name }} ({{ $leave->employee_id }})
                                    </td>
                                </tr>
                                <tr>
                                    <td width="130" valign="top" style="padding: 10px 0; font-size: 13px; color: #6b7a88; border-bottom: 1px solid #e6ebf0;">
                                        Position
                                    </td>
                                    <td valign="top" style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #0b2a3b; border-bottom: 1px solid #e6ebf0;">
                                        {{ $leave->job_position }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="130" valign="top" style="padding: 10px 0; font-size: 13px; color: #6b7a88; border-bottom: 1px solid #e6ebf0;">
                                        Leave period
                                    </td>
                                    <td valign="top" style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #0b2a3b; border-bottom: 1px solid #e6ebf0;">
                                        @if($isSingleDay)
                                            {{ $startDate->format('M j, Y') }} (1 working day)
                                        @else
                                            {{ $startDate->format('M j, Y') }} to {{ $endDate->format('M j, Y') }} ({{ $dayCountFormatted }} working {{ $dayWord }})
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td width="130" valign="top" style="padding: 10px 0; font-size: 13px; color: #6b7a88; border-bottom: 1px solid #e6ebf0;">
                                        Recorded by
                                    </td>
                                    <td valign="top" style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #0b2a3b; border-bottom: 1px solid #e6ebf0;">
                                        {{ $leave->recorded_by }}
                                    </td>
                                </tr>
                                <tr>
                                    <td width="130" valign="top" style="padding: 10px 0; font-size: 13px; color: #6b7a88; border-bottom: 1px solid #e6ebf0;">
                                        Submitted
                                    </td>
                                    <td valign="top" style="padding: 10px 0; font-size: 13px; font-weight: 600; color: #0b2a3b; border-bottom: 1px solid #e6ebf0;">
                                        {{ \Carbon\Carbon::parse($leave->created_at)->format('M j, Y, g:i A') }}
                                    </td>
                                </tr>
                            </table>

                            <!-- 6. Reason Box with 4px Navy Vertical Bar -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 28px;">
                                <tr>
                                    <td style="border-left: 4px solid #0b2a3b; padding-left: 14px;">
                                        <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #6b7a88; margin-bottom: 4px;">
                                            Reason
                                        </div>
                                        <div style="font-size: 13px; color: #0b2a3b; line-height: 1.55;">
                                            {{ $leave->reason }}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            <!-- 7. Centered Red Button Linking to Portal -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom: 8px;">
                                <tr>
                                    <td align="center">
                                        <table border="0" cellpadding="0" cellspacing="0">
                                            <tr>
                                                <td align="center" style="border-radius: 8px; background-color: #e02b35;">
                                                    <a href="{{ $portalUrl }}" target="_blank" style="display: inline-block; padding: 13px 32px; font-family: 'Segoe UI', Helvetica, Arial, sans-serif; font-size: 14px; font-weight: 700; color: #ffffff; text-decoration: none; border-radius: 8px; background-color: #e02b35; line-height: 1.2;">
                                                        Review leave request
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- 8. Footer -->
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
