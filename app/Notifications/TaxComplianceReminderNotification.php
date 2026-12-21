<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaxComplianceReminderNotification extends Notification
{
    use Queueable;

    /**
     * @param  array<string, mixed>  $obligation
     */
    public function __construct(
        public string $taxYear,
        public array $obligation
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $statusLabel = $this->obligation['status'] === 'overdue' ? 'OVERDUE' : 'DUE SOON';

        return [
            'type' => 'tax_compliance_reminder',
            'tax_year' => $this->taxYear,
            'tax_type' => $this->obligation['tax_type'],
            'title' => "[{$statusLabel}] {$this->obligation['title']}",
            'message' => "Due {$this->obligation['due_date']} · Outstanding: LKR ".number_format((float) $this->obligation['outstanding'], 2),
            'due_date' => $this->obligation['due_date'],
            'outstanding' => $this->obligation['outstanding'],
            'url' => route('admin.finance.tax.index', ['tax_year' => $this->taxYear]),
        ];
    }
}
