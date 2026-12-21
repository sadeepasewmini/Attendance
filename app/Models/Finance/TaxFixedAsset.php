<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxFixedAsset extends Model
{
    use BelongsToCompany;

    public const ASSET_CATEGORIES = [
        'computers_servers' => 'Computers, Laptops & Servers (20% / 5 yrs)',
        'software' => 'Software & Intangibles (20% / 5 yrs)',
        'office_equipment' => 'Office & Electrical Equipment (20% / 5 yrs)',
        'furniture_fittings' => 'Furniture & Fittings (20% / 5 yrs)',
        'motor_vehicles' => 'Motor Vehicles (20% / 5 yrs)',
        'other' => 'Other Depreciable Assets',
    ];

    protected $fillable = [
        'company_id',
        'assessment_id',
        'asset_category',
        'asset_name',
        'purchase_date',
        'cost',
        'business_use_percent',
        'prior_tax_allowances',
        'accounting_depreciation',
        'tax_allowance_rate',
        'current_year_allowance',
        'disposal_date',
        'disposal_proceeds',
        'supporting_document_path',
        'review_status',
        'notes',
    ];

    protected $casts = [
        'purchase_date' => 'date',
        'disposal_date' => 'date',
        'disposal_proceeds' => 'decimal:2',
        'cost' => 'decimal:2',
        'business_use_percent' => 'decimal:2',
        'accounting_depreciation' => 'decimal:2',
        'prior_tax_allowances' => 'decimal:2',
        'tax_allowance_rate' => 'decimal:2',
        'current_year_allowance' => 'decimal:2',
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(TaxAssessment::class, 'assessment_id');
    }

    /**
     * Compute maximum statutory capital allowance for the year under Section 16 / Fourth Schedule,
     * capped at remaining tax written-down value (cost * business_use% - prior_tax_allowances).
     */
    public static function computeMaxAllowance(
        float $cost,
        float $businessUsePercent,
        float $priorTaxAllowances,
        float $ratePercent,
        bool $isDisposedInYear = false
    ): float {
        if ($isDisposedInYear || $cost <= 0 || $businessUsePercent <= 0 || $ratePercent <= 0) {
            return 0.00;
        }

        $eligibleCost = round($cost * (min(100.0, max(0.0, $businessUsePercent)) / 100.0), 2);
        $remainingWdv = max(0.00, round($eligibleCost - max(0.00, $priorTaxAllowances), 2));
        $annualAllowance = round($eligibleCost * ($ratePercent / 100.0), 2);

        return min($remainingWdv, $annualAllowance);
    }

    /**
     * Compute disposal balancing charge or balancing allowance when an asset is disposed
     * during the Year of Assessment under Section 16 / Fourth Schedule.
     *
     * @return array{is_disposed_in_year: bool, tax_wdv: float, balancing_charge: float, balancing_allowance: float, excess_over_cost: float}
     */
    public function computeDisposalBalancing(Carbon $yearStart, Carbon $yearEnd): array
    {
        if (! $this->disposal_date || ! $this->disposal_date->between($yearStart, $yearEnd)) {
            return [
                'is_disposed_in_year' => false,
                'tax_wdv' => 0.00,
                'balancing_charge' => 0.00,
                'balancing_allowance' => 0.00,
                'excess_over_cost' => 0.00,
            ];
        }

        $eligibleCost = round((float) $this->cost * (min(100.0, max(0.0, (float) $this->business_use_percent)) / 100.0), 2);
        $priorAllowances = max(0.00, (float) $this->prior_tax_allowances);
        $taxWdv = max(0.00, round($eligibleCost - $priorAllowances, 2));
        $proceeds = max(0.00, (float) $this->disposal_proceeds);

        $diff = round($proceeds - $taxWdv, 2);
        $balancingCharge = $diff > 0 ? min($diff, $priorAllowances) : 0.00;
        $balancingAllowance = $diff < 0 ? abs($diff) : 0.00;
        $excessOverCost = $proceeds > $eligibleCost ? round($proceeds - $eligibleCost, 2) : 0.00;

        return [
            'is_disposed_in_year' => true,
            'tax_wdv' => $taxWdv,
            'balancing_charge' => round($balancingCharge, 2),
            'balancing_allowance' => round($balancingAllowance, 2),
            'excess_over_cost' => $excessOverCost,
        ];
    }
}
