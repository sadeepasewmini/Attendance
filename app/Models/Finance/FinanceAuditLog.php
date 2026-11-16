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

    public static function formatKey(string $key): string
    {
        return ucwords(str_replace(['_', '-'], ' ', $key));
    }

    public static function formatValue(string $key, mixed $val): string
    {
        if ($val === null) {
            return '—';
        }
        if (is_bool($val)) {
            return $val ? 'Yes' : 'No';
        }
        if (is_numeric($val)) {
            $lower = strtolower($key);
            if (
                str_contains($lower, 'salary') ||
                str_contains($lower, 'rate') ||
                str_contains($lower, 'amount') ||
                str_contains($lower, 'net') ||
                str_contains($lower, 'gross') ||
                str_contains($lower, 'epf') ||
                str_contains($lower, 'cost') ||
                str_contains($lower, 'deduction') ||
                str_contains($lower, 'allowance') ||
                str_contains($lower, 'difference')
            ) {
                return 'Rs. '.number_format((float) $val, 2);
            }

            return (string) $val;
        }
        if (is_array($val)) {
            return json_encode($val);
        }

        return (string) $val;
    }

    public function getDiffAttribute(): array
    {
        $old = is_array($this->old_value) ? $this->old_value : [];
        $new = is_array($this->new_value) ? $this->new_value : [];

        // If both old and new exist -> update / modification
        if (! empty($old) && ! empty($new)) {
            $changes = [];
            $allKeys = array_unique(array_merge(array_keys($old), array_keys($new)));
            foreach ($allKeys as $k) {
                $oldVal = $old[$k] ?? null;
                $newVal = $new[$k] ?? null;
                if ($oldVal != $newVal) {
                    $changes[$k] = [
                        'type' => 'modified',
                        'label' => static::formatKey($k),
                        'old' => static::formatValue($k, $oldVal),
                        'new' => static::formatValue($k, $newVal),
                        'raw_old' => $oldVal,
                        'raw_new' => $newVal,
                    ];
                }
            }

            return [
                'type' => 'update',
                'changes' => $changes,
            ];
        }

        // If only new exists -> created
        if (! empty($new)) {
            $changes = [];
            foreach ($new as $k => $v) {
                $changes[$k] = [
                    'type' => 'created',
                    'label' => static::formatKey($k),
                    'new' => static::formatValue($k, $v),
                    'raw_new' => $v,
                ];
            }

            return [
                'type' => 'create',
                'changes' => $changes,
            ];
        }

        // If only old exists -> deleted
        if (! empty($old)) {
            $changes = [];
            foreach ($old as $k => $v) {
                $changes[$k] = [
                    'type' => 'deleted',
                    'label' => static::formatKey($k),
                    'old' => static::formatValue($k, $v),
                    'raw_old' => $v,
                ];
            }

            return [
                'type' => 'delete',
                'changes' => $changes,
            ];
        }

        return [
            'type' => 'none',
            'changes' => [],
        ];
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
