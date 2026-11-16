<?php

namespace App\Models\Finance;

use App\Models\User;
use Carbon\Carbon;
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
        $customLabels = [
            'fy_start_month' => 'Financial Year Start Month',
            'auto_lock_days' => 'Auto-Lock Window Days',
            'currency' => 'Currency Code',
            'currency_symbol' => 'Currency Symbol',
            'default_ot_hourly_rate' => 'Default OT Rate (Hr)',
            'default_weekend_daily_rate' => 'Default Weekend Rate (Day)',
            'default_wfh_daily_allowance' => 'Default WFH Allowance (Day)',
            'default_overnight_hourly_rate' => 'Default Night Rate (Day)',
            'office_reduction_penalty_percent' => 'Office Shortfall Penalty %',
            'employee_epf_rate' => 'Employee EPF Rate %',
            'corporate_tax_rate' => 'Corporate Tax Rate %',
            'basic_salary' => 'Basic Salary',
            'ot_hourly_rate' => 'OT Rate (Hr)',
            'weekend_daily_rate' => 'Weekend Rate (Day)',
            'wfh_daily_allowance' => 'WFH Allowance (Day)',
            'overnight_hourly_rate' => 'Night Rate (Day)',
            'total_net' => 'Net Salary',
            'total_gross' => 'Gross Salary',
            'total_employee_epf' => 'Employee EPF Total',
            'employees' => 'Employees Count',
            'employee_id' => 'Employee ID',
            'payroll_month' => 'Payroll Month',
            'component' => 'Component',
            'original_amount' => 'Original Amount',
            'adjusted_amount' => 'Adjusted Amount',
            'difference' => 'Difference',
            'diff' => 'Difference',
        ];

        return $customLabels[$key] ?? ucwords(str_replace(['_', '-'], ' ', $key));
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
                str_contains($lower, 'difference') ||
                str_contains($lower, 'diff')
            ) {
                if (str_contains($lower, 'percent')) {
                    return number_format((float) $val, 1).'%';
                }

                return 'Rs. '.number_format((float) $val, 2);
            }

            if ($key === 'employees') {
                return (int) $val.' Employees';
            }

            return (string) $val;
        }

        if (is_array($val)) {
            return json_encode($val);
        }

        // Check if value is a date like YYYY-MM or YYYY-MM-DD
        if (is_string($val) && preg_match('/^\d{4}-\d{2}(-\d{2})?$/', $val)) {
            try {
                return Carbon::parse($val)->format(strlen($val) > 7 ? 'M d, Y' : 'M Y');
            } catch (\Throwable $e) {
            }
        }

        return (string) $val;
    }

    /**
     * Compute full structured diff for display and modal.
     */
    public function getDiffAttribute(): array
    {
        $old = is_array($this->old_value) ? $this->old_value : [];
        $new = is_array($this->new_value) ? $this->new_value : [];

        // Modification / Update
        if (! empty($old) && ! empty($new)) {
            $changes = [];
            $allKeys = array_unique(array_merge(array_keys($old), array_keys($new)));
            foreach ($allKeys as $k) {
                $oldVal = $old[$k] ?? null;
                $newVal = $new[$k] ?? null;
                if ($oldVal != $newVal) {
                    $changes[$k] = [
                        'key' => $k,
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
                'badge' => 'Modified',
                'badge_color' => 'bg-amber-50 text-amber-700 border-amber-200',
                'changes' => array_values($changes),
            ];
        }

        // Creation / Add
        if (! empty($new)) {
            $changes = [];
            foreach ($new as $k => $v) {
                $changes[$k] = [
                    'key' => $k,
                    'type' => 'created',
                    'label' => static::formatKey($k),
                    'new' => static::formatValue($k, $v),
                    'raw_new' => $v,
                ];
            }

            return [
                'type' => 'create',
                'badge' => 'Created',
                'badge_color' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                'changes' => array_values($changes),
            ];
        }

        // Deletion
        if (! empty($old)) {
            $changes = [];
            foreach ($old as $k => $v) {
                $changes[$k] = [
                    'key' => $k,
                    'type' => 'deleted',
                    'label' => static::formatKey($k),
                    'old' => static::formatValue($k, $v),
                    'raw_old' => $v,
                ];
            }

            return [
                'type' => 'delete',
                'badge' => 'Deleted',
                'badge_color' => 'bg-rose-50 text-rose-700 border-rose-200',
                'changes' => array_values($changes),
            ];
        }

        return [
            'type' => 'none',
            'badge' => 'Logged',
            'badge_color' => 'bg-slate-100 text-slate-700 border-slate-200',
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
