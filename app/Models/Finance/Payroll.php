<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payroll extends Model
{
    protected $fillable = [
        'payroll_month',
        'title',
        'status',
        'total_employees',
        'total_basic_salary',
        'total_additional_earnings',
        'total_office_time_deductions',
        'total_gross_salary',
        'total_employee_epf',
        'total_other_deductions',
        'total_net_salary',
        'total_company_cost',
        'approved_by',
        'approved_at',
        'paid_by',
        'paid_at',
        'payment_reference',
        'notes',
    ];

    protected $casts = [
        'payroll_month' => 'date',
        'total_employees' => 'integer',
        'total_basic_salary' => 'decimal:2',
        'total_additional_earnings' => 'decimal:2',
        'total_office_time_deductions' => 'decimal:2',
        'total_gross_salary' => 'decimal:2',
        'total_employee_epf' => 'decimal:2',
        'total_other_deductions' => 'decimal:2',
        'total_net_salary' => 'decimal:2',
        'total_company_cost' => 'decimal:2',
        'approved_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    public function epfPayments(): HasMany
    {
        return $this->hasMany(EmployeeEpfPayment::class, 'payroll_id');
    }

    public function isLocked(): bool
    {
        if ($this->status === 'paid') {
            return true;
        }

        $periodKey = $this->payroll_month ? $this->payroll_month->format('Y-m') : null;
        if ($periodKey) {
            return AccountingPeriod::where('period_key', $periodKey)->where('is_locked', true)->exists();
        }

        return false;
    }
}
