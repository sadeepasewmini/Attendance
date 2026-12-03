<?php

namespace App\Models\Finance;

use Illuminate\Database\Eloquent\Model;

class PeriodRecalculationHistory extends Model
{
    protected $fillable = [
        'settings_audit_id',
        'period_key',
        'module',
        'old_totals',
        'new_totals',
        'status',
        'error_message',
        'recalculated_at',
    ];

    protected $casts = [
        'old_totals' => 'array',
        'new_totals' => 'array',
        'recalculated_at' => 'datetime',
    ];
}
