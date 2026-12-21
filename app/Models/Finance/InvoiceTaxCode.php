<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class InvoiceTaxCode extends Model
{
    use BelongsToCompany;

    public const TAX_TYPES = [
        'vat' => 'VAT',
        'sscl' => 'SSCL',
        'zero_rated' => 'Zero-Rated Export (0%)',
        'exempt' => 'Exempt',
        'other' => 'Other Tax',
    ];

    public const VERIFICATION_STATUSES = [
        'verified' => 'Verified',
        'needs_verification' => 'Needs Verification',
    ];

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'tax_type',
        'rate_percent',
        'effective_from',
        'effective_to',
        'legal_reference',
        'verification_status',
        'is_active',
    ];

    protected $casts = [
        'rate_percent' => 'decimal:3',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function scopeEffectiveOn(Builder $query, CarbonInterface|string $date): Builder
    {
        $dateString = $date instanceof CarbonInterface ? $date->toDateString() : $date;

        return $query->where('is_active', true)
            ->whereDate('effective_from', '<=', $dateString)
            ->where(function (Builder $q) use ($dateString): void {
                $q->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $dateString);
            });
    }
}
