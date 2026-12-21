<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceDelivery extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'invoice_id',
        'recipient_to',
        'recipient_cc',
        'subject',
        'body',
        'delivery_type',
        'status',
        'sent_at',
        'opened_at',
        'error_message',
        'attempts',
        'sent_by',
    ];

    protected $casts = [
        'recipient_cc' => 'array',
        'sent_at' => 'datetime',
        'opened_at' => 'datetime',
        'attempts' => 'integer',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
