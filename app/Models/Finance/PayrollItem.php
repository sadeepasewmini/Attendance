<?php

namespace App\Models\Finance;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollItem extends Model
{
    protected $fillable = [
        'payroll_id',
        'employee_id',
        'payslip_number',
        'basic_salary',
        'required_office_hours',
        'actual_office_hours',
        'shortfall_hours',
        'is_office_time_reduced',
        'ot_hours',
        'calculated_ot_amount',
        'adjusted_ot_amount',
        'weekend_days',
        'calculated_weekend_amount',
        'adjusted_weekend_amount',
        'wfh_days',
        'calculated_wfh_allowance',
        'adjusted_wfh_allowance',
        'overnight_hours',
        'calculated_overnight_amount',
        'adjusted_overnight_amount',
        'total_additional_earnings',
        'office_time_deduction_amount',
        'gross_salary',
        'epf_calculation_base',
        'employee_epf_rate',
        'employee_epf_amount',
        'other_deductions',
        'other_deductions_notes',
        'net_salary',
        'total_company_cost',
        'payment_status',
        'adjustment_reason',
        'adjusted_by',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'required_office_hours' => 'decimal:2',
        'actual_office_hours' => 'decimal:2',
        'shortfall_hours' => 'decimal:2',
        'is_office_time_reduced' => 'boolean',
        'ot_hours' => 'decimal:2',
        'calculated_ot_amount' => 'decimal:2',
        'adjusted_ot_amount' => 'decimal:2',
        'weekend_days' => 'decimal:2',
        'calculated_weekend_amount' => 'decimal:2',
        'adjusted_weekend_amount' => 'decimal:2',
        'wfh_days' => 'decimal:2',
        'calculated_wfh_allowance' => 'decimal:2',
        'adjusted_wfh_allowance' => 'decimal:2',
        'overnight_hours' => 'decimal:2',
        'calculated_overnight_amount' => 'decimal:2',
        'adjusted_overnight_amount' => 'decimal:2',
        'total_additional_earnings' => 'decimal:2',
        'office_time_deduction_amount' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'epf_calculation_base' => 'decimal:2',
        'employee_epf_rate' => 'decimal:2',
        'employee_epf_amount' => 'decimal:2',
        'other_deductions' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'total_company_cost' => 'decimal:2',
    ];

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function adjuster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(SalaryAdjustment::class);
    }
}
