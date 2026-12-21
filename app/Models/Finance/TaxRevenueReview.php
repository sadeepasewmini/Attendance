<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxRevenueReview extends Model
{
    use BelongsToCompany;

    public const CATEGORIES = [
        'invoiced_not_commenced' => 'Invoices issued; project not commenced',
        'commenced_incomplete' => 'Project commenced; work incomplete',
        'completed_unpaid' => 'Project completed; invoice unpaid',
        'hosting_subscriptions_maintenance' => 'Hosting, subscriptions and maintenance',
    ];

    protected $fillable = [
        'company_id',
        'invoice_id',
        'tax_year',
        'assessment_id',
        'customer_name',
        'project_name',
        'contract_reference',
        'invoice_number',
        'invoice_date',
        'start_date',
        'completion_date',
        'contract_value',
        'amount_invoiced',
        'amount_received',
        'amount_outstanding',
        'category',
        'accounting_revenue_recognised',
        'taxable_income_recognised',
        'slfrs15_basis',
        'tax_basis',
        'completion_evidence',
        'notes',
        'is_confirmed',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'invoice_date' => 'date',
        'start_date' => 'date',
        'completion_date' => 'date',
        'contract_value' => 'decimal:2',
        'amount_invoiced' => 'decimal:2',
        'amount_received' => 'decimal:2',
        'amount_outstanding' => 'decimal:2',
        'accounting_revenue_recognised' => 'decimal:2',
        'taxable_income_recognised' => 'decimal:2',
        'is_confirmed' => 'boolean',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(TaxAssessment::class, 'assessment_id');
    }

    /**
     * Timing difference between taxable income (Sec. 21/23) and accounting revenue (SLFRS 15).
     * Positive means taxable income exceeds accounting revenue (an addition to accounting profit).
     */
    public function getTimingDifferenceAttribute(): float
    {
        return round((float) $this->taxable_income_recognised - (float) $this->accounting_revenue_recognised, 2);
    }
}
