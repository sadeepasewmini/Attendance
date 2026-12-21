<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxRateRule extends Model
{
    use BelongsToCompany;

    public const ORGANIZATION_TYPES = [
        'private_limited' => 'Private Limited Company',
        'public_limited' => 'Public Limited Company',
        'government_owned_company' => 'Government-Owned Company',
        'government_department' => 'Government Department / Ministry',
        'statutory_corporation' => 'Statutory Corporation',
    ];

    protected $fillable = [
        'company_id',
        'tax_year',
        'organization_type',
        'business_sector',
        'income_category',
        'rate_percent',
        'is_exempt',
        'requires_export_verification',
        'export_conditions_verified',
        'statutory_conditions',
        'legal_reference',
        'supporting_document_path',
        'effective_from',
        'effective_to',
        'status',
        'approved_by',
        'approved_at',
        'created_by',
        'notes',
    ];

    protected $casts = [
        'rate_percent' => 'decimal:2',
        'is_exempt' => 'boolean',
        'requires_export_verification' => 'boolean',
        'export_conditions_verified' => 'boolean',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'approved_at' => 'datetime',
    ];

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
