NEW LEAVE REQUEST SUBMITTED
INSCRIPT ATTENDANCE & WORKFORCE MANAGEMENT SYSTEM
==================================================

ACTION REQUIRED: A new leave request has been submitted and is currently PENDING review.

LEAVE REQUEST SUMMARY:
--------------------------------------------------
Current Status:       PENDING
Employee Name:        {{ $leave->employee?->full_name ?? 'N/A' }}
Employee ID:          {{ $leave->employee?->employee_id ?? 'N/A' }}
Job Position:         {{ $leave->employee?->job_position ?? 'Not Assigned' }}
Leave Type:           {{ $leave->leaveType?->name ?? 'Standard Leave' }}
Start Date:           {{ \Carbon\Carbon::parse($leave->start_date)->format('D, M d, Y') }}
End Date:             {{ \Carbon\Carbon::parse($leave->end_date)->format('D, M d, Y') }}
Total Duration:       {{ (float) $leave->days == (int) $leave->days ? (int) $leave->days : $leave->days }} {{ \Illuminate\Support\Str::plural('working day', (float) $leave->days) }}
Request Submitted By: {{ $submittedBy }}
Submission Time:      {{ ($leave->created_at ?? now())->format('M d, Y - h:i A') }}

REASON FOR LEAVE:
--------------------------------------------------
{{ $leave->reason }}

TO REVIEW OR ACTION THIS REQUEST:
--------------------------------------------------
{{ $viewUrl }}

==================================================
This is an automated notification from the INSCRIPT Attendance & Workforce Management System.
Please do not reply directly to this email.
(c) {{ date('Y') }} INSCRIPT (PRIVATE) LIMITED. All rights reserved.
