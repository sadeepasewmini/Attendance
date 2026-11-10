<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryAdjustment extends Model
{
    use HasFactory;

    public const EARNING_CATEGORIES = [
        'transport_allowance' => 'Transport Allowance',
        'meal_allowance' => 'Meal Allowance',
        'accommodation_allowance' => 'Accommodation Allowance',
        'special_allowance' => 'Special Allowance',
        'performance_bonus' => 'Performance Bonus',
        'commission' => 'Commission',
        'other_earning' => 'Other Earnings',
    ];

    public const DEDUCTION_CATEGORIES = [
        'advance_recovery' => 'Approved Advance Salary Recovery',
        'loan_recovery' => 'Loan Recovery',
        'employee_tax' => 'Applicable Employee Tax',
        'other_deduction' => 'Other Authorized Deductions',
    ];

    protected $fillable = [
        'employee_id',
        'payroll_period_id',
        'year_month',
        'type',
        'category',
        'title',
        'amount',
        'description',
        'status',
        'created_by',
        'approved_by',
        'approved_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function payrollPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isEarning(): bool
    {
        return $this->type === 'earning';
    }

    public function isDeduction(): bool
    {
        return $this->type === 'deduction';
    }
}
