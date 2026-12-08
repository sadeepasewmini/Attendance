<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MonthlyWorkSummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $summaryData
     * @param  array<int, array{data: string, name: string, mime: string}>  $fileAttachments
     */
    public function __construct(
        public array $summaryData,
        public string $monthStr,
        public string $monthLabel,
        public string $reportUrl,
        public array $fileAttachments = [],
        public bool $isTestSend = false
    ) {}

    public function envelope(): Envelope
    {
        $prefix = $this->isTestSend ? '[Test] ' : '';

        return new Envelope(
            subject: "{$prefix}INSCRIPT Monthly Work Summary — {$this->monthLabel}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.monthly_work_summary',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return array_map(
            fn (array $file): Attachment => Attachment::fromData(
                fn (): string => $file['data'],
                $file['name']
            )->withMime($file['mime']),
            $this->fileAttachments
        );
    }
}
