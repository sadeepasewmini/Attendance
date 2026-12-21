<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxFinancialYear extends Model
{
    use BelongsToCompany;

    public const STATUSES = [
        'open' => 'Open',
        'in_progress' => 'In Progress',
        'under_review' => 'Under Review',
        'approved' => 'Approved',
        'finalized' => 'Finalized',
        'closed' => 'Closed',
    ];

    protected $fillable = [
        'company_id',
        'year_label',
        'start_date',
        'end_date',
        'status',
        'opening_loss_balance',
        'opening_credit_balance',
        'rule_version',
        'legislation_verified',
        'notes',
        'prepared_by',
        'approved_by',
        'approved_at',
        'finalized_by',
        'finalized_at',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'opening_loss_balance' => 'decimal:2',
        'opening_credit_balance' => 'decimal:2',
        'legislation_verified' => 'boolean',
        'approved_at' => 'datetime',
        'finalized_at' => 'datetime',
    ];

    public function isLocked(): bool
    {
        return in_array($this->status, ['finalized', 'closed'], true);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
