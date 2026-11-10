<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeSalaryStructure extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'currency',
        'basic_salary',
        'fixed_allowances',
        'transport_allowance',
        'meal_allowance',
        'accommodation_allowance',
        'hourly_rate',
        'ot_rate_multiplier',
        'night_daily_rate',
        'remote_hourly_rate',
        'payment_method',
        'bank_name',
        'bank_account_number',
        'bank_branch',
        'effective_date',
        'status',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'fixed_allowances' => 'decimal:2',
        'transport_allowance' => 'decimal:2',
        'meal_allowance' => 'decimal:2',
        'accommodation_allowance' => 'decimal:2',
        'hourly_rate' => 'decimal:2',
        'ot_rate_multiplier' => 'decimal:2',
        'night_daily_rate' => 'decimal:2',
        'remote_hourly_rate' => 'decimal:2',
        'effective_date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SalaryRevision::class, 'employee_id', 'employee_id');
    }

    /**
     * Compute effective hourly rate (standard: Basic / 200 hours, or explicit hourly_rate).
     */
    public function getEffectiveHourlyRateAttribute(): float
    {
        if ($this->hourly_rate && $this->hourly_rate > 0) {
            return (float) $this->hourly_rate;
        }

        $basic = (float) $this->basic_salary;

        return $basic > 0 ? round($basic / 200, 2) : 0.0;
    }

    /**
     * Compute effective remote / work-from-home hourly rate.
     */
    public function getEffectiveRemoteHourlyRateAttribute(): float
    {
        if ($this->remote_hourly_rate && $this->remote_hourly_rate > 0) {
            return (float) $this->remote_hourly_rate;
        }

        return $this->effective_hourly_rate;
    }

    /**
     * Total standard monthly guaranteed earnings (Basic + Fixed Allowances).
     */
    public function getTotalFixedEarningsAttribute(): float
    {
        return (float) ($this->basic_salary + $this->fixed_allowances + $this->transport_allowance + $this->meal_allowance + $this->accommodation_allowance);
    }
}
