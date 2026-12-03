<?php

namespace App\Models\Finance;

use App\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeSalary extends Model
{
    protected $fillable = [
        'employee_id',
        'basic_salary',
        'ot_hourly_rate',
        'weekend_daily_rate',
        'wfh_daily_allowance',
        'overnight_hourly_rate',
        'bank_name',
        'account_number',
        'account_name',
        'branch_name',
        'payment_method',
        'is_active',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'ot_hourly_rate' => 'decimal:2',
        'weekend_daily_rate' => 'decimal:2',
        'wfh_daily_allowance' => 'decimal:2',
        'overnight_hourly_rate' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(SalaryRevision::class, 'employee_id', 'employee_id');
    }
}
