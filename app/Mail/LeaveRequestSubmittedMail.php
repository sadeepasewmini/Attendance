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

class LeaveRequestSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public LeaveRequest $leave,
        public string $submittedBy = 'Employee',
        public ?string $viewUrl = null
    ) {
        $this->leave->loadMissing(['employee', 'leaveType']);
        $this->viewUrl = $viewUrl ?? route('super_admin.leaves_extra_work.summary');
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address(
                config('mail.from.address', 'notifications@inscript.lk'),
                config('mail.from.name', 'INSCRIPT Attendance System')
            ),
            subject: 'New Leave Request Submitted | INSCRIPT Attendance System',
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.leave_request_submitted',
            text: 'emails.leave_request_submitted_text',
            with: [
                'leave' => $this->leave,
                'submittedBy' => $this->submittedBy,
                'viewUrl' => $this->viewUrl,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
