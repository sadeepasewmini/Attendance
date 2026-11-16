<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceAuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'action_type',
        'module',
        'record_id',
        'record_type',
        'old_value',
        'new_value',
        'reason',
        'ip_address',
    ];

    protected $casts = [
        'old_value' => 'array',
        'new_value' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function log(
        string $actionType,
        string $module,
        ?int $recordId = null,
        ?string $recordType = null,
        ?array $oldValue = null,
        ?array $newValue = null,
        ?string $reason = null
    ): self {
        return static::create([
            'user_id' => auth()->id(),
            'action_type' => $actionType,
            'module' => $module,
            'record_id' => $recordId,
            'record_type' => $recordType,
            'old_value' => $oldValue,
            'new_value' => $newValue,
            'reason' => $reason,
            'ip_address' => request()->ip(),
        ]);
    }
}
