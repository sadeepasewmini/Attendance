<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'name',
        'email',
        'cc_emails',
        'address',
        'tax_vat_no',
        'country',
        'default_currency',
        'payment_terms_days',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'cc_emails' => 'array',
        'payment_terms_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class, 'customer_id');
    }
}
