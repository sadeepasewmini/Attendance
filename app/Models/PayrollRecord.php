<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PayrollRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_period_id',
        'employee_id',
        'scheduled_working_days',
        'present_days',
        'absent_days',
        'approved_leave_days',
        'late_days',
        'off_days',
        'off_days_worked',
        'required_office_hours',
        'actual_office_hours',
        'ot_hours',
        'night_work_days',
        'remote_hours',
        'shortage_hours',
        'hours_threshold_met',
        'ot_night_reduction_applied',
        'basic_salary',
        'allowances_total',
        'ot_payment_before_adjustment',
        'ot_adjustment_amount',
        'ot_payment_final',
        'night_payment_before_adjustment',
        'night_adjustment_amount',
        'night_payment_final',
        'remote_payment_before_adjustment',
        'remote_adjustment_amount',
        'remote_payment_final',
        'other_earnings',
        'gross_salary',
        'attendance_adjustments_total',
        'authorized_deductions_total',
        'employee_tax',
        'total_deductions',
        'net_salary',
        'payment_status',
        'payment_method',
        'payment_reference',
        'paid_at',
        'notes',
    ];

    protected $casts = [
        'scheduled_working_days' => 'integer',
        'present_days' => 'integer',
        'absent_days' => 'integer',
        'approved_leave_days' => 'decimal:1',
        'late_days' => 'integer',
        'off_days' => 'integer',
        'off_days_worked' => 'integer',
        'required_office_hours' => 'decimal:2',
        'actual_office_hours' => 'decimal:2',
        'ot_hours' => 'decimal:2',
        'night_work_days' => 'integer',
        'remote_hours' => 'decimal:2',
        'shortage_hours' => 'decimal:2',
        'hours_threshold_met' => 'boolean',
        'ot_night_reduction_applied' => 'boolean',
        'basic_salary' => 'decimal:2',
        'allowances_total' => 'decimal:2',
        'ot_payment_before_adjustment' => 'decimal:2',
        'ot_adjustment_amount' => 'decimal:2',
        'ot_payment_final' => 'decimal:2',
        'night_payment_before_adjustment' => 'decimal:2',
        'night_adjustment_amount' => 'decimal:2',
        'night_payment_final' => 'decimal:2',
        'remote_payment_before_adjustment' => 'decimal:2',
        'remote_adjustment_amount' => 'decimal:2',
        'remote_payment_final' => 'decimal:2',
        'other_earnings' => 'decimal:2',
        'gross_salary' => 'decimal:2',
        'attendance_adjustments_total' => 'decimal:2',
        'authorized_deductions_total' => 'decimal:2',
        'employee_tax' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'net_salary' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    public function payrollPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function components(): HasMany
    {
        return $this->hasMany(PayrollComponent::class);
    }

    public function payslip(): HasOne
    {
        return $this->hasOne(Payslip::class);
    }

    /**
     * Determine if attendance shortage 50% reduction was applied across OT, Night & WFH.
     */
    public function getReductionAppliedAttribute(): bool
    {
        return (bool) $this->ot_night_reduction_applied;
    }

    /**
     * Compute total attendance-related deductions (OT + Night + Remote).
     */
    public function getTotalAttendanceAdjustmentsCalculatedAttribute(): float
    {
        return round((float) $this->ot_adjustment_amount + (float) $this->night_adjustment_amount + (float) $this->remote_adjustment_amount, 2);
    }

    public function getAttendanceRateAttribute(): float
    {
        if ($this->scheduled_working_days <= 0) {
            return 100.0;
        }

        $attended = $this->present_days + (float) $this->approved_leave_days;

        return round(min(100.0, ($attended / $this->scheduled_working_days) * 100), 1);
    }
}
