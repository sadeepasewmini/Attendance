<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class TaxLossCarryforward extends Model
{
    use BelongsToCompany;

    public const RATE_CATEGORIES = [
        'standard_30' => 'Standard Rate (30%)',
        'reduced_15' => 'Reduced Rate (15% Service Export / Foreign)',
        'exempt' => 'Exempt Income',
    ];

    protected $fillable = [
        'company_id',
        'tax_year',
        'origin_tax_year',
        'rate_category',
        'origin_source',
        'original_loss_amount',
        'previously_utilised_amount',
        'claimed_this_year',
        'assessment_reference',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'original_loss_amount' => 'decimal:2',
        'previously_utilised_amount' => 'decimal:2',
        'claimed_this_year' => 'decimal:2',
    ];

    /**
     * Remaining unrelieved balance before current-year claim.
     */
    public function getRemainingBalanceAttribute(): float
    {
        return max(0.00, round((float) $this->original_loss_amount - (float) $this->previously_utilised_amount, 2));
    }

    /**
     * Check Section 19 six-year carry-forward limit:
     * A loss from origin Y/A (e.g. 2019/20) can be deducted in up to 6 subsequent Y/As (ending 2025/26).
     * Losses from 7+ years prior (e.g. 2018/19 when reviewing 2025/26) are expired.
     */
    public static function isWithinSixYearLimit(string $originTaxYear, string $targetTaxYear): bool
    {
        $originStart = self::extractStartYear($originTaxYear);
        $targetStart = self::extractStartYear($targetTaxYear);

        if ($originStart === null || $targetStart === null) {
            return false;
        }

        $age = $targetStart - $originStart;

        return $age >= 1 && $age <= 6;
    }

    /**
     * Check Section 19(3) reduced-rate ring-fencing:
     * - standard_30 losses can offset standard_30 or reduced_15 income.
     * - reduced_15 losses can ONLY offset reduced_15 (or lower/exempt) income, NEVER standard_30 income.
     * - exempt losses can ONLY offset exempt income.
     */
    public static function canOffsetIncomeCategory(string $lossRateCategory, string $targetIncomeCategory): bool
    {
        return match ($lossRateCategory) {
            'standard_30' => in_array($targetIncomeCategory, ['standard_30', 'reduced_15'], true),
            'reduced_15' => in_array($targetIncomeCategory, ['reduced_15', 'exempt'], true),
            'exempt' => $targetIncomeCategory === 'exempt',
            default => false,
        };
    }

    public static function extractStartYear(string $taxYear): ?int
    {
        if (preg_match('/^(\d{4})\s*\/\s*(\d{2,4})$/', trim($taxYear), $m)) {
            return (int) $m[1];
        }

        return null;
    }
}
