<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxReviewChecklist extends Model
{
    use BelongsToCompany;

    public const STATUSES = [
        'pending' => 'Pending',
        'obtained' => 'Obtained',
        'verified' => 'Verified',
        'not_applicable' => 'Not Applicable',
    ];

    public const SECTION_8_ITEMS = [
        'project_register' => 'Project-by-project register: customer, contract value, invoice date, advance/final milestone, start date, status at 31 March 2026, completion evidence and amount outstanding.',
        'signed_agreements' => 'Copies of signed customer agreements, quotations, statements of work and milestone/payment terms.',
        'work_performed_evidence' => 'Evidence of work performed: timesheets, sprint/milestone records, deliverables, acceptance emails and project management exports.',
        'project_status_listing' => 'Separate listing of unstarted projects, ongoing projects, completed projects, hosting, subscriptions and maintenance.',
        'ar_ageing_confirmations' => 'Accounts receivable ageing and customer confirmations, with subsequent receipts after year-end.',
        'expense_supporting_docs' => 'Supplier invoices, payroll records, bank statements and expense-supporting documents.',
        'fixed_asset_register' => 'Fixed-asset register and prior-year capital allowance schedules.',
        'prior_year_tax_returns' => 'Prior-year tax returns, assessments and loss schedules.',
        'foreign_export_evidence' => 'Foreign customer contracts, proof of where services are utilised, foreign-currency receipt evidence and bank remittance advices.',
    ];

    protected $fillable = [
        'company_id',
        'tax_year',
        'item_key',
        'title',
        'section_ref',
        'status',
        'evidence_reference',
        'notes',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
