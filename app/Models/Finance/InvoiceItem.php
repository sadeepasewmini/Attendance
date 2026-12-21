<?php

namespace App\Models\Finance;

use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'sort_order',
        'description',
        'quantity',
        'unit_price',
        'discount_amount',
        'tax_code_id',
        'tax_rate_percent',
        'tax_amount',
        'line_subtotal',
        'line_total',
    ];

    protected $casts = [
        'sort_order' => 'integer',
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_rate_percent' => 'decimal:3',
        'tax_amount' => 'decimal:2',
        'line_subtotal' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (InvoiceItem $item): void {
            if ($item->invoice && $item->invoice->isImmutable()) {
                throw new DomainException("Cannot add items to issued invoice {$item->invoice->invoice_number}.");
            }
        });

        static::updating(function (InvoiceItem $item): void {
            if ($item->invoice && $item->invoice->isImmutable()) {
                throw new DomainException("Cannot modify items on issued invoice {$item->invoice->invoice_number}.");
            }
        });

        static::deleting(function (InvoiceItem $item): void {
            if ($item->invoice && $item->invoice->isImmutable()) {
                throw new DomainException("Cannot delete items from issued invoice {$item->invoice->invoice_number}.");
            }
        });
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function taxCode(): BelongsTo
    {
        return $this->belongsTo(InvoiceTaxCode::class, 'tax_code_id');
    }
}
