<?php

namespace App\Models\Finance;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryAdjustment extends Model
{
    protected $fillable = [
        'payroll_item_id',
        'employee_id',
        'payroll_month',
        'component',
        'original_amount',
        'adjusted_amount',
        'difference',
        'reason',
        'adjusted_by',
    ];

    protected $casts = [
        'payroll_month' => 'date',
        'original_amount' => 'decimal:2',
        'adjusted_amount' => 'decimal:2',
        'difference' => 'decimal:2',
    ];

    public function payrollItem(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function adjuster(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adjusted_by');
    }
}
