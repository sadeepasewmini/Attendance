<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfitLossStatementItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'profit_loss_statement_id',
        'section',
        'category',
        'description',
        'amount',
        'sort_order',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function statement(): BelongsTo
    {
        return $this->belongsTo(ProfitLossStatement::class, 'profit_loss_statement_id');
    }
}
