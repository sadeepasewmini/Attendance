<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Route;

class LeaveRequestSubmitted extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public mixed $leave,
        public ?string $portalUrl = null
    ) {
        $this->portalUrl = $portalUrl ?? (Route::has('super_admin.leaves_extra_work.summary') ? route('super_admin.leaves_extra_work.summary') : url('/super-admin/leaves-extra-work-summary'));
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $employee = is_object($this->leave) && isset($this->leave->employee) ? $this->leave->employee : null;
        $firstName = $employee?->first_name
            ?? ($employee?->full_name ? explode(' ', trim($employee->full_name))[0] : null)
            ?? (isset($this->leave->employee_name) ? explode(' ', trim($this->leave->employee_name))[0] : null)
            ?? 'Employee';

        $fullName = $employee?->full_name
            ?? ($this->leave->employee_name ?? $firstName);

        return new Envelope(
            from: new Address(
                config('mail.from.address', 'notifications@inscript.lk'),
                config('mail.from.name', 'INSCRIPT Workforce')
            ),
            subject: "New leave request from {$fullName}",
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
