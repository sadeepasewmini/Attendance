<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxEvidenceDocument extends Model
{
    use BelongsToCompany;

    public const DOCUMENT_TYPES = [
        'contract' => 'Customer Contract / SOW / Quotation',
        'bank_remittance' => 'Foreign-Currency Bank Remittance Advice',
        'wht_ait_certificate' => 'WHT / AIT Certificate',
        'asset_invoice' => 'Fixed Asset Invoice / Disposal Record',
        'ird_receipt' => 'IRD Payment Receipt / Return Acknowledgement',
        'loss_assessment' => 'Prior-Year Tax Return / Loss Assessment',
        'other' => 'Other Supporting Evidence',
    ];

    protected $fillable = [
        'company_id',
        'tax_year',
        'assessment_id',
        'document_type',
        'title',
        'file_path',
        'original_filename',
        'mime_type',
        'file_size',
        'notes',
        'uploaded_by',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(TaxAssessment::class, 'assessment_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
