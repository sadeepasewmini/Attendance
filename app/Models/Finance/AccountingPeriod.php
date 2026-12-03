<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccountingPeriod extends Model
{
    protected $fillable = [
        'year',
        'month',
        'period_key',
        'is_locked',
        'locked_at',
        'locked_by',
        'reopened_at',
        'reopened_by',
        'reopen_reason',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'is_locked' => 'boolean',
        'locked_at' => 'datetime',
        'reopened_at' => 'datetime',
    ];

    public function locker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    public function reopener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by');
    }

    public static function isPeriodLocked(int $year, int $month): bool
    {
        $key = sprintf('%04d-%02d', $year, $month);
        $period = static::where('period_key', $key)->first();

        return $period ? (bool) $period->is_locked : false;
    }
}
