<?php

namespace App\Models\Finance;

use App\Models\User;
use App\Services\Finance\CompanyContext;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class FinanceAuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'company_id',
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

    protected static function booted(): void
    {
        static::creating(function (FinanceAuditLog $log): void {
            if ($log->module === 'tax' && empty($log->company_id) && Schema::hasColumn('finance_audit_logs', 'company_id')) {
                $log->company_id = CompanyContext::currentId();
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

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
                str_contains($lower, 'percent') ||
                str_contains($lower, 'epf_rate') ||
                str_contains($lower, 'etf_rate') ||
                str_contains($lower, 'tax_rate')
            ) {
                return number_format((float) $val, 1).'%';
            }

            if (
                str_contains($lower, 'salary') ||
                str_contains($lower, 'rate') ||
                str_contains($lower, 'amount') ||
                str_contains($lower, 'net') ||
                str_contains($lower, 'gross') ||
                str_contains($lower, 'epf') ||
                str_contains($lower, 'etf') ||
                str_contains($lower, 'cost') ||
                str_contains($lower, 'deduction') ||
                str_contains($lower, 'allowance') ||
                str_contains($lower, 'difference') ||
                str_contains($lower, 'diff') ||
                str_contains($lower, 'payable') ||
                str_contains($lower, 'profit') ||
                str_contains($lower, 'expense') ||
                str_contains($lower, 'income') ||
                str_contains($lower, 'tax_payment')
            ) {
                return finance_money((float) $val);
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

                $hasDiff = false;
                if ($oldVal === null && $newVal === null) {
                    $hasDiff = false;
                } elseif ($oldVal === null || $newVal === null) {
                    $hasDiff = true;
                } elseif (is_numeric($oldVal) && is_numeric($newVal)) {
                    $hasDiff = abs((float) $oldVal - (float) $newVal) > 0.0001;
                } else {
                    $hasDiff = (string) $oldVal !== (string) $newVal;
                }

                if ($hasDiff) {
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
                'badge_color' => 'bg-amber-500/20 text-amber-300 border-amber-400/30',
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
                'badge_color' => 'bg-emerald-500/20 text-emerald-300 border-emerald-400/30',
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
                'badge_color' => 'bg-rose-500/20 text-rose-300 border-rose-400/30',
                'changes' => array_values($changes),
            ];
        }

        return [
            'type' => 'none',
            'badge' => 'Logged',
            'badge_color' => 'bg-slate-500/20 text-slate-300 border-slate-400/30',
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
