<?php

namespace App\Models\Finance;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Company extends Model
{
    protected $fillable = [
        'legal_name',
        'registration_no',
        'organization_type_id',
        'country',
        'tax_jurisdiction',
        'tin',
        'main_business_activity',
        'financial_year_start_month',
        'applies_local_income',
        'applies_foreign_income',
        'applies_service_export',
        'registration_status',
        'exemption_status',
        'exemption_legal_reference',
        'is_active',
        'is_default',
    ];

    protected $casts = [
        'financial_year_start_month' => 'integer',
        'applies_local_income' => 'boolean',
        'applies_foreign_income' => 'boolean',
        'applies_service_export' => 'boolean',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function organizationType(): BelongsTo
    {
        return $this->belongsTo(OrganizationType::class, 'organization_type_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user')
            ->withPivot('role')
            ->withTimestamps();
    }
}
