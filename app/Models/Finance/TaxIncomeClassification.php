<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxIncomeClassification extends Model
{
    use BelongsToCompany;

    public const CATEGORIES = [
        'local_service' => 'Local Service Income',
        'foreign_service' => 'Foreign Service Income',
        'qualifying_service_export' => 'Qualifying Service-Export Income (15%)',
        'other_qualifying_foreign' => 'Other Qualifying Foreign-Source Income (15%)',
        'non_qualifying_foreign' => 'Non-Qualifying Foreign Income (30%)',
        'hosting' => 'Hosting Income',
        'subscription' => 'Subscription Income',
        'maintenance' => 'Maintenance Income',
        'software_development' => 'Software Development Income',
        'other_business' => 'Other Business Income',
    ];

    public const ELIGIBILITY_STATUSES = [
        'not_reviewed' => 'Not Reviewed',
        'pending_evidence' => 'Pending Evidence',
        'under_review' => 'Under Review',
        'eligible' => 'Eligible (15%)',
        'not_eligible' => 'Not Eligible (30%)',
        'requires_professional_review' => 'Requires Professional Review',
    ];

    protected $fillable = [
        'company_id',
        'tax_year',
        'finance_transaction_id',
        'project_id',
        'income_reference',
        'customer_name',
        'customer_country',
        'service_description',
        'income_category',
        'currency_code',
        'foreign_amount',
        'exchange_rate',
        'lkr_amount',
        'payment_date',
        'bank_reference',
        'recognition_date',
        'recognised_amount',
        'utilised_outside_sl',
        'utilisation_location',
        'remitted_through_sl_bank',
        'qualifying_amount',
        'eligibility_status',
        'tax_review_status',
        'notes',
        'reviewed_by',
        'reviewed_at',
    ];

    protected $casts = [
        'foreign_amount' => 'decimal:2',
        'exchange_rate' => 'decimal:6',
        'lkr_amount' => 'decimal:2',
        'recognised_amount' => 'decimal:2',
        'qualifying_amount' => 'decimal:2',
        'payment_date' => 'date',
        'recognition_date' => 'date',
        'utilised_outside_sl' => 'boolean',
        'remitted_through_sl_bank' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(FinanceTransaction::class, 'finance_transaction_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }
}
