<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MonthlyPlLine extends Model
{
    protected $fillable = [
        'statement_id',
        'section',
        'label',
        'is_standard',
        'is_linked',
        'link_source',
        'override_reason',
        'service_revenue',
        'service_expense',
        'amount',
        'note',
        'sort_order',
    ];

    protected $casts = [
        'is_standard' => 'boolean',
        'is_linked' => 'boolean',
        'service_revenue' => 'decimal:2',
        'service_expense' => 'decimal:2',
        'amount' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function statement(): BelongsTo
    {
        return $this->belongsTo(MonthlyPlStatement::class, 'statement_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(PlAttachment::class, 'line_id');
    }
}
