@include('emails.leave_request_submitted', [
    'leave' => $leave,
    'portalUrl' => $portalUrl ?? null,
    'viewUrl' => $portalUrl ?? ($viewUrl ?? null),
    'submittedBy' => $submittedBy ?? ($leave->recorded_by ?? null),
])
