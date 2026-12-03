<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeEpfPayment extends Model
{
    protected $fillable = [
        'payroll_id',
        'period_month',
        'total_employee_epf_amount',
        'amount_paid',
        'payment_date',
        'payment_reference',
        'submission_reference',
        'bank_name',
        'status',
        'receipt_file_path',
        'recorded_by',
        'notes',
    ];

    protected $casts = [
        'period_month' => 'date',
        'total_employee_epf_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'payment_date' => 'date',
    ];

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
