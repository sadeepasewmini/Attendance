<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlAuditLog extends Model
{
    protected $fillable = [
        'statement_id',
        'action',
        'line_key',
        'old_value',
        'new_value',
        'reason',
        'user_id',
        'ip_address',
    ];

    public function statement(): BelongsTo
    {
        return $this->belongsTo(MonthlyPlStatement::class, 'statement_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
