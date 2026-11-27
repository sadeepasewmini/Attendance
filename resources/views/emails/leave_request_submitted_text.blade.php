@php
    $startDate = \Carbon\Carbon::parse($leave->start_date);
    $endDate = \Carbon\Carbon::parse($leave->end_date);
    $isSingleDay = $startDate->isSameDay($endDate);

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

    $rawSubmittedBy = $submittedBy ?? $leave->recorded_by ?? 'Self';
    $cleanSubmittedBy = preg_replace('/^(Submitted by:\s*|Recorded by:\s*)/i', '', (string) $rawSubmittedBy);

    $tz = config('app.timezone', 'Asia/Colombo');
    $createdAt = isset($leave->created_at) ? \Carbon\Carbon::parse($leave->created_at) : now();
    $submittedAtFormatted = $createdAt->timezone($tz)->format('M j, Y, g:i A');

    $actionUrl = $viewUrl ?? $portalUrl ?? (Route::has('super_admin.leaves_extra_work.summary') ? route('super_admin.leaves_extra_work.summary') : url('/super-admin/leaves-extra-work-summary'));
@endphp
NEW LEAVE REQUEST SUBMITTED
INSCRIPT WORKFORCE
==================================================

{{ $employeeFirstName }} has requested leave.
Please approve or reject this request in the admin portal.

LEAVE SUMMARY:
--------------------------------------------------
Status:       Awaiting review
Employee:     {{ $employeeFullName }} ({{ $employeeId }})
Position:     {{ $jobPosition }}
Leave Type:   {{ $leaveTypeName }}
Leave Period: {{ $startDate->format('M j, Y') }} to {{ $endDate->format('M j, Y') }} ({{ $dayCountFormatted }} {{ $dayWord }})
Submitted By: {{ $cleanSubmittedBy }}
Submitted:    {{ $submittedAtFormatted }}

@if(!empty($leave->reason))
REASON FOR LEAVE:
--------------------------------------------------
{{ $leave->reason }}

@endif
TO REVIEW THIS REQUEST:
--------------------------------------------------
{{ $actionUrl }}

==================================================
This is an automated message from the INSCRIPT Attendance & Workforce Management System.
Replies to this email are not monitored.
(c) {{ date('Y') }} INSCRIPT (Private) Limited. All rights reserved.
