<?php

namespace App\Models\Finance;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryRevision extends Model
{
    protected $fillable = [
        'employee_id',
        'previous_basic_salary',
        'revised_basic_salary',
        'effective_date',
        'reason',
        'approved_by',
    ];

    protected $casts = [
        'previous_basic_salary' => 'decimal:2',
        'revised_basic_salary' => 'decimal:2',
        'effective_date' => 'date',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
