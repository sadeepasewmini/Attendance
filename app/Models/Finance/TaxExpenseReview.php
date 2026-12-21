<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxExpenseReview extends Model
{
    use BelongsToCompany;

    public const CATEGORIES = [
        'operating' => 'Allowable Operating Expense (Sec. 11)',
        'interest_sec12' => 'Business Loan Interest (Sec. 12)',
        'rnd_sec15' => 'Research & Development (Sec. 15)',
        'marketing_sec15a' => 'Marketing & Communication (Sec. 15A)',
        'capital_in_pnl' => 'Capital Expenditure Expensed in P&L (Disallowed Sec. 11)',
        'private_non_business' => 'Private / Non-Business Cost (Disallowed Sec. 10)',
        'unsupported' => 'Unsupported / Unvouched Expense (Disallowed)',
        'other' => 'Other Expense Adjustment',
    ];

    protected $fillable = [
        'company_id',
        'assessment_id',
        'finance_transaction_id',
        'tax_category',
        'classification',
        'allowable_amount',
        'disallowed_amount',
        'supporting_document_path',
        'legal_reference',
        'review_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'allowable_amount' => 'decimal:2',
        'disallowed_amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(TaxAssessment::class, 'assessment_id');
    }

    /**
     * Extra deduction beyond P&L (stored in classification = 'extra_allowable' with verified legal_reference).
     */
    public function getExtraAllowableDeductionAttribute(): float
    {
        if ($this->classification !== 'extra_allowable') {
            return 0.00;
        }

        return max(0.00, round((float) $this->allowable_amount, 2));
    }
}
