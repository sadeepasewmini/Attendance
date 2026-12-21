<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use BelongsToCompany;

    public const STATUSES = [
        'draft' => 'Draft',
        'issued' => 'Issued',
        'sent' => 'Sent',
        'viewed' => 'Viewed',
        'partially_paid' => 'Partially Paid',
        'paid' => 'Paid',
        'overdue' => 'Overdue',
        'cancelled' => 'Cancelled',
    ];

    /**
     * Core financial/commercial fields that are strictly immutable once issued.
     *
     * @var array<int, string>
     */
    public const IMMUTABLE_FIELDS = [
        'company_id',
        'customer_id',
        'series_id',
        'project_id',
        'service_export_contract_id',
        'invoice_number',
        'issue_date',
        'due_date',
        'currency',
        'exchange_rate',
        'exchange_rate_source',
        'exchange_rate_date',
        'subtotal',
        'discount_total',
        'tax_total',
        'tax_breakdown',
        'total',
        'lkr_total',
        'notes',
        'terms',
        'snapshot',
        'issued_by',
        'issued_at',
    ];

    protected $fillable = [
        'company_id',
        'customer_id',
        'series_id',
        'project_id',
        'service_export_contract_id',
        'invoice_number',
        'status',
        'issue_date',
        'due_date',
        'currency',
        'exchange_rate',
        'exchange_rate_source',
        'exchange_rate_date',
        'subtotal',
        'discount_total',
        'tax_total',
        'tax_breakdown',
        'total',
        'lkr_total',
        'amount_paid',
        'wht_deducted_total',
        'notes',
        'terms',
        'snapshot',
        'pdf_path',
        'created_by',
        'issued_by',
        'issued_at',
        'cancelled_by',
        'cancelled_at',
        'cancellation_reason',
        'is_locked',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'exchange_rate' => 'decimal:6',
        'exchange_rate_date' => 'date',
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'tax_breakdown' => 'array',
        'total' => 'decimal:2',
        'lkr_total' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'wht_deducted_total' => 'decimal:2',
        'snapshot' => 'array',
        'issued_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'is_locked' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::updating(function (Invoice $invoice): void {
            if (! $invoice->getOriginal('is_locked')) {
                return;
            }

            foreach (self::IMMUTABLE_FIELDS as $field) {
                if ($invoice->isDirty($field)) {
                    throw new DomainException("Issued invoice {$invoice->invoice_number} is immutable; field '{$field}' cannot be modified. Issue a credit note instead.");
                }
            }
        });

        static::deleting(function (Invoice $invoice): void {
            if ($invoice->is_locked || $invoice->status !== 'draft') {
                throw new DomainException("Issued or non-draft invoice {$invoice->invoice_number} cannot be deleted.");
            }
        });
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(InvoiceSeries::class, 'series_id');
    }

    public function serviceExportContract(): BelongsTo
    {
        return $this->belongsTo(TaxServiceExportContract::class, 'service_export_contract_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id')->orderBy('sort_order')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class, 'invoice_id')->orderBy('payment_date')->orderBy('id');
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(CreditNote::class, 'invoice_id')->orderByDesc('id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(InvoiceDelivery::class, 'invoice_id')->orderByDesc('id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(InvoiceAuditLog::class, 'invoice_id')->orderByDesc('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft' && ! $this->is_locked;
    }

    public function isImmutable(): bool
    {
        return (bool) $this->is_locked || $this->status !== 'draft';
    }

    public function getBalanceDueAttribute(): float
    {
        $credited = (float) $this->creditNotes()->where('status', '!=', 'cancelled')->sum('total');
        $settled = (float) $this->amount_paid + (float) $this->wht_deducted_total + $credited;

        return max(0.0, round((float) $this->total - $settled, 2));
    }

    public function getLkrBalanceDueAttribute(): float
    {
        $rate = max(0.000001, (float) $this->exchange_rate);

        return round($this->balance_due * $rate, 2);
    }
}
