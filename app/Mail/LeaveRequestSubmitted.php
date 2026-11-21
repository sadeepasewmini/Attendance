<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeaveRequestSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public mixed $leave,
        public string $portalUrl
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $employeeName = $this->leave->employee_name
            ?? $this->leave->employee?->full_name
            ?? 'Employee';

        return new Envelope(
            from: new Address(
                config('mail.from.address', 'notifications@inscript.lk'),
                config('mail.from.name', 'INSCRIPT Workforce')
            ),
            subject: "New leave request from {$employeeName}",
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.leave-request-submitted',
            with: [
                'leave' => $this->leave,
                'portalUrl' => $this->portalUrl,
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
