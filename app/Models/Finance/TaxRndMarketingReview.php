<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class TaxRndMarketingReview extends Model
{
    use BelongsToCompany;

    public const ELIGIBILITY_STATUSES = [
        'pending_review' => 'Pending Review',
        'eligible' => 'Eligible',
        'partially_eligible' => 'Partially Eligible',
        'not_eligible' => 'Not Eligible (Ordinary Expense Only)',
        'requires_professional_review' => 'Requires Professional Review',
    ];

    protected $fillable = [
        'company_id',
        'tax_year',
        'review_type',
        'project_or_campaign_name',
        'description',
        'technical_objective_or_purpose',
        'supplier',
        'period_start',
        'period_end',
        'actual_expenditure',
        'recommended_deduction',
        'approved_deduction',
        'eligibility_status',
        'legal_reference',
        'evidence_reference',
        'reviewer_notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'actual_expenditure' => 'decimal:2',
        'recommended_deduction' => 'decimal:2',
        'approved_deduction' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];
}
