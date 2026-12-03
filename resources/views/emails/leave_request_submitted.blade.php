@php
    // Brand Palette
    $brandNavy = '#0f2a3d';
    $brandRed = '#e0283a';
    $brandGray = '#6b7c8a';
    $brandMuted = '#7a8b99';
    $pageBg = '#eef1f4';
    $cardBg = '#ffffff';
    $dividerColor = '#e4e8ec';
    $boxBg = '#f3f6f9';
    $amberBg = '#fdf0c8';
    $amberBorder = '#f1dc9a';
    $amberText = '#8a6410';
    $dateTileMonthColor = '#7fc4d9';

    // Carbon Dates
    $startDate = \Carbon\Carbon::parse($leave->start_date);
    $endDate = \Carbon\Carbon::parse($leave->end_date);
    $isSingleDay = $startDate->isSameDay($endDate);

    // Date Tile Values (Always start date)
    $dateTileMonth = strtoupper($startDate->format('M'));
    $dateTileDay = $startDate->format('d');

    // Date Strings
    if ($isSingleDay) {
        $fullDateString = $startDate->format('l, M j, Y');
        $leavePeriodString = $startDate->format('M j, Y') . ' to ' . $endDate->format('M j, Y');
    } else {
        $fullDateString = $startDate->format('D, M j') . ' – ' . $endDate->format('D, M j, Y');
        $leavePeriodString = $startDate->format('M j, Y') . ' to ' . $endDate->format('M j, Y');
    }

    // Days Count & Pluralization
    $totalDaysNum = (float) ($leave->days ?? $leave->total_days ?? 1);
    $dayCountFormatted = ($totalDaysNum == (int) $totalDaysNum) ? (int) $totalDaysNum : $totalDaysNum;
    $dayWord = ($totalDaysNum == 1) ? 'working day' : 'working days';

    // Employee & Leave Type models / properties
    $employee = is_object($leave) && isset($leave->employee) ? $leave->employee : null;
    $leaveType = is_object($leave) && isset($leave->leaveType) ? $leave->leaveType : null;

    // Leave Type
    $leaveTypeName = $leaveType?->name ?? ($leave->leave_type ?? 'Standard Leave');

    // Employee Attributes
    $employeeFullName = $employee?->full_name ?? ($leave->employee_name ?? 'Employee');
    $employeeFirstName = $employee?->first_name 
        ?? ($employee?->full_name ? explode(' ', trim($employee->full_name))[0] : null)
        ?? (isset($leave->employee_name) ? explode(' ', trim($leave->employee_name))[0] : null)
        ?? 'Employee';
    $employeeId = $employee?->employee_id ?? ($leave->employee_id ?? 'N/A');
    $jobPosition = $employee?->job_position ?? ($leave->job_position ?? 'Not Assigned');

    // Submitted By Logic (Clean up leading prefix)
    $rawSubmittedBy = $submittedBy ?? $leave->recorded_by ?? 'Self';
    $cleanSubmittedBy = preg_replace('/^(Submitted by:\s*|Recorded by:\s*)/i', '', (string) $rawSubmittedBy);

    // Submitted Timestamp in App Timezone
    $tz = config('app.timezone', 'Asia/Colombo');
    $createdAt = isset($leave->created_at) ? \Carbon\Carbon::parse($leave->created_at) : now();
    $submittedAtFormatted = $createdAt->timezone($tz)->format('M j, Y, g:i A');

    // Review URL
    $actionUrl = $viewUrl ?? $portalUrl ?? (Route::has('super_admin.leaves_extra_work.summary') ? route('super_admin.leaves_extra_work.summary') : url('/super-admin/leaves-extra-work-summary'));
@endphp
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="color-scheme" content="light" />
    <meta name="supported-color-schemes" content="light" />
    <title>{{ $employeeFirstName }} has requested leave</title>
    <style type="text/css">
        :root {
            color-scheme: light;
            supported-color-schemes: light;
        }
        body, table, td, p, a, li, blockquote {
            -webkit-text-size-adjust: 100%;
            -ms-text-size-adjust: 100%;
        }
        table, td {
            mso-table-lspace: 0pt;
            mso-table-rspace: 0pt;
        }
        @media only screen and (max-width: 480px) {
            .email-wrapper {
                padding: 16px 8px !important;
            }
            .card-body {
                padding: 20px !important;
            }
            .summary-box td {
                padding: 18px 14px !important;
            }
            .date-tile-cell {
                display: block !important;
                width: 100% !important;
                text-align: center !important;
                padding-bottom: 12px !important;
            }
            .date-tile {
                margin: 0 auto !important;
            }
            .date-text-cell {
                display: block !important;
                width: 100% !important;
                padding-left: 0 !important;
                text-align: center !important;
            }
            .details-label {
                width: 105px !important;
                font-size: 13px !important;
            }
            .details-value {
                font-size: 13px !important;
            }
            .cta-button {
                display: block !important;
                width: 100% !important;
                box-sizing: border-box !important;
                padding: 16px 20px !important;
            }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: {{ $pageBg }}; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif; -webkit-font-smoothing: antialiased; color: {{ $brandNavy }};">
    <!-- Hidden preheader text for inbox preview -->
    <div style="display: none; max-height: 0px; overflow: hidden; font-size: 1px; line-height: 1px; color: #ffffff; opacity: 0; mso-hide: all;">
        {{ $employeeFirstName }} has requested leave. Please review this request in the admin portal to approve or reject it.
    </div>

    <!-- Main Background Outer Table -->
    <table border="0" cellpadding="0" cellspacing="0" width="100%" class="email-wrapper" role="presentation" style="background-color: {{ $pageBg }}; padding: 32px 12px;">
        <tr>
            <td align="center" valign="top">
                <!-- White Card Container (Max Width: 600px, 16px radius, 5px red top border) -->
                <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="max-width: 600px; background-color: {{ $cardBg }}; border-radius: 16px; overflow: hidden; border-collapse: separate; box-shadow: 0 4px 14px rgba(15, 42, 61, 0.06);">
                    <!-- 1. Top 5px Solid Red Border (#e0283a) -->
                    <tr>
                        <td height="5" style="background-color: {{ $brandRed }}; font-size: 0px; line-height: 5px; mso-line-height-rule: exactly;">
                            &nbsp;
                        </td>
                    </tr>

                    <!-- 2. Card Content Body -->
                    <tr>
                        <td class="card-body" style="padding: 28px 32px 32px 32px;">
                            <!-- Header Row (INSCRIPT Workforce + Awaiting review badge) -->
                            @include('emails.partials.header', [
                                'badgeText' => 'Awaiting review',
                                'badgeBg' => $amberBg,
                                'badgeBorder' => $amberBorder,
                                'badgeColor' => $amberText,
                                'badgeFontSize' => '12px',
                                'badgeFontWeight' => '600',
                            ])

                            <!-- Heading & Subtext -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="margin-bottom: 20px;">
                                <tr>
                                    <td align="left">
                                        <h1 style="margin: 0 0 8px 0; font-size: 24px; font-weight: 700; color: {{ $brandNavy }}; line-height: 1.3;">
                                            {{ $employeeFirstName }} has requested leave
                                        </h1>
                                        <p style="margin: 0; font-size: 15px; color: {{ $brandGray }}; line-height: 1.5;">
                                            Please approve or reject this request in the admin portal.
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <!-- Summary Box (68x68 date tile + date & working days text) -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" class="summary-box" role="presentation" style="background-color: {{ $boxBg }}; border-radius: 16px; margin-bottom: 24px;">
                                <tr>
                                    <td style="padding: 24px;">
                                        <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation">
                                            <tr>
                                                <!-- Left: 68x68px Navy Date Tile -->
                                                <td class="date-tile-cell" width="68" valign="middle" align="center" style="width: 68px;">
                                                    <table border="0" cellpadding="0" cellspacing="0" width="68" height="68" class="date-tile" role="presentation" style="width: 68px; height: 68px; background-color: {{ $brandNavy }}; border-radius: 10px; text-align: center; border-collapse: separate;">
                                                        <tr>
                                                            <td align="center" valign="middle" style="padding: 10px 4px 2px 4px; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif; font-size: 12px; font-weight: 700; color: {{ $dateTileMonthColor }}; text-transform: uppercase; letter-spacing: 1px; line-height: 14px;">
                                                                {{ $dateTileMonth }}
                                                            </td>
                                                        </tr>
                                                        <tr>
                                                            <td align="center" valign="middle" style="padding: 0 4px 10px 4px; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif; font-size: 32px; font-weight: 800; color: #ffffff; line-height: 34px;">
                                                                {{ $dateTileDay }}
                                                            </td>
                                                        </tr>
                                                    </table>
                                                </td>
                                                <!-- Right: Date Range & Leave Type Details -->
                                                <td class="date-text-cell" valign="middle" style="padding-left: 20px;">
                                                    <div class="full-date-title" style="font-size: 18px; font-weight: 700; color: {{ $brandNavy }}; line-height: 1.35; margin-bottom: 4px;">
                                                        {{ $fullDateString }}
                                                    </div>
                                                    <div class="leave-subtext" style="font-size: 14px; color: {{ $brandGray }}; line-height: 1.4;">
                                                        {{ $leaveTypeName }}, <strong style="color: {{ $brandRed }}; font-weight: 700;">{{ $dayCountFormatted }} {{ $dayWord }}</strong>
                                                    </div>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            <!-- Details Table (5 Rows with 1px #e4e8ec dividers) -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" class="details-table" role="presentation" style="margin-bottom: 24px; border-collapse: collapse;">
                                <tr>
                                    <td class="details-label" width="140" valign="top" style="padding: 14px 0; font-size: 14px; color: {{ $brandGray }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        Employee
                                    </td>
                                    <td class="details-value" valign="top" style="padding: 14px 0; font-size: 14px; font-weight: 700; color: {{ $brandNavy }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        {{ $employeeFullName }} ({{ $employeeId }})
                                    </td>
                                </tr>
                                <tr>
                                    <td class="details-label" width="140" valign="top" style="padding: 14px 0; font-size: 14px; color: {{ $brandGray }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        Position
                                    </td>
                                    <td class="details-value" valign="top" style="padding: 14px 0; font-size: 14px; font-weight: 700; color: {{ $brandNavy }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        {{ $jobPosition }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="details-label" width="140" valign="top" style="padding: 14px 0; font-size: 14px; color: {{ $brandGray }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        Leave period
                                    </td>
                                    <td class="details-value" valign="top" style="padding: 14px 0; font-size: 14px; font-weight: 700; color: {{ $brandNavy }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        {{ $leavePeriodString }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="details-label" width="140" valign="top" style="padding: 14px 0; font-size: 14px; color: {{ $brandGray }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        Submitted by
                                    </td>
                                    <td class="details-value" valign="top" style="padding: 14px 0; font-size: 14px; font-weight: 700; color: {{ $brandNavy }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        {{ $cleanSubmittedBy }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="details-label" width="140" valign="top" style="padding: 14px 0; font-size: 14px; color: {{ $brandGray }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        Submitted
                                    </td>
                                    <td class="details-value" valign="top" style="padding: 14px 0; font-size: 14px; font-weight: 700; color: {{ $brandNavy }}; border-bottom: 1px solid {{ $dividerColor }};">
                                        {{ $submittedAtFormatted }}
                                    </td>
                                </tr>
                            </table>

                            <!-- Reason Block (Only if reason exists) -->
                            @if(!empty($leave->reason))
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="margin-bottom: 28px;">
                                <tr>
                                    <td style="border-left: 4px solid {{ $brandNavy }}; padding-left: 16px;">
                                        <div style="font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: {{ $brandGray }}; margin-bottom: 4px;">
                                            Reason
                                        </div>
                                        <div style="font-size: 16px; color: {{ $brandNavy }}; line-height: 1.5; white-space: pre-line;">
                                            {{ $leave->reason }}
                                        </div>
                                    </td>
                                </tr>
                            </table>
                            @endif

                            <!-- Centered Bulletproof CTA Button -->
                            <table border="0" cellpadding="0" cellspacing="0" width="100%" role="presentation" style="margin-bottom: 8px;">
                                <tr>
                                    <td align="center">
                                        <!--[if mso]>
                                        <v:roundrect xmlns:v="urn:schemas-microsoft-com:vml" xmlns:w="urn:schemas-microsoft-com:office:word" href="{{ $actionUrl }}" style="height:48px;v-text-anchor:middle;width:240px;" arcsize="17%" stroke="f" fillcolor="{{ $brandRed }}">
                                        <w:anchorlock/>
                                        <center style="color:#ffffff;font-family:'Segoe UI',sans-serif;font-size:14px;font-weight:bold;">Review leave request</center>
                                        </v:roundrect>
                                        <![endif]-->
                                        <!--[if !mso]><!-- -->
                                        <table border="0" cellpadding="0" cellspacing="0" role="presentation">
                                            <tr>
                                                <td align="center" style="border-radius: 8px; background-color: {{ $brandRed }};">
                                                    <a href="{{ $actionUrl }}" target="_blank" class="cta-button" style="display: inline-block; padding: 16px 36px; font-family: 'Segoe UI', -apple-system, BlinkMacSystemFont, Roboto, Helvetica, Arial, sans-serif; font-size: 14px; font-weight: 700; color: #ffffff; text-decoration: none; border-radius: 8px; background-color: {{ $brandRed }}; line-height: 1.2;">
                                                        Review leave request
                                                    </a>
                                                </td>
                                            </tr>
                                        </table>
                                        <!--<![endif]-->
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- 3. Footer Partial (Divider, automated message, copyright) -->
                    @include('emails.partials.footer', [
                        'notice' => 'This is an automated message from the INSCRIPT Attendance & Workforce Management System. Replies to this email are not monitored.',
                        'showAddress' => false,
                    ])
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
