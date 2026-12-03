<?php

namespace App\Mail;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Route;

class LeaveRequestStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public LeaveRequest $leave,
        public string $status,
        public ?string $reason = null,
        public ?string $portalUrl = null,
        public ?string $actionedByName = null
    ) {
        $this->leave->loadMissing(['employee.user', 'leaveType', 'actionedByUser']);
        $this->portalUrl = $portalUrl ?? (Route::has('employee.leave.index') ? route('employee.leave.index') : url('/'));
        $this->actionedByName = $actionedByName ?? $this->leave->actionedByUser?->name ?? 'Management';
    }

    public function envelope(): Envelope
    {
        $statusLabel = ucfirst(strtolower($this->status));

        return new Envelope(
            from: new Address(
                config('mail.from.address', 'notifications@inscript.lk'),
                config('mail.from.name', 'INSCRIPT Workforce')
            ),
            subject: "Your leave request has been {$this->status} | INSCRIPT Workforce",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.leave_request_status_updated',
            with: [
                'leave' => $this->leave,
                'status' => $this->status,
                'reason' => $this->reason,
                'portalUrl' => $this->portalUrl,
                'actionedByName' => $this->actionedByName,
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
