<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class InvoiceSetting extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'default_payment_terms_days',
        'bank_details',
        'legal_footer_text',
        'legal_wording_verified',
        'email_subject_template',
        'email_body_template',
        'reminder_before_days',
        'reminder_overdue_days',
    ];

    protected $casts = [
        'default_payment_terms_days' => 'integer',
        'legal_wording_verified' => 'boolean',
        'reminder_before_days' => 'integer',
        'reminder_overdue_days' => 'integer',
    ];
}
