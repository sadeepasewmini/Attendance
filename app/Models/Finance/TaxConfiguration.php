<?php

namespace App\Models\Finance;

use App\Models\Finance\Concerns\BelongsToCompany;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class TaxConfiguration extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'tax_year',
        'standard_rate_percent',
        'threshold_amount',
        'effective_from',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'standard_rate_percent' => 'decimal:2',
        'threshold_amount' => 'decimal:2',
        'effective_from' => 'date',
        'is_active' => 'boolean',
    ];

    /**
     * Compute the Sri Lankan Tax Year of Assessment (YOA) for a given date.
     * The Year of Assessment runs from 1 April to 31 March of the following year
     * (e.g., 1 April 2025 to 31 March 2026 is Year of Assessment 2025/26).
     */
    public static function getAssessmentYear(CarbonInterface|string|null $date = null, bool $shortFormat = true): string
    {
        $carbon = $date ? Carbon::parse($date) : Carbon::now();
        $startYear = $carbon->month >= 4 ? $carbon->year : $carbon->year - 1;
        $endYear = $startYear + 1;

        if ($shortFormat) {
            return sprintf('%d/%02d', $startYear, $endYear % 100);
        }

        return sprintf('%d/%d', $startYear, $endYear);
    }

    /**
     * Get the full assessment year date range details for Sri Lanka (1 April to 31 March).
     *
     * @return array{start_date: Carbon, end_date: Carbon, label_short: string, label_full: string, description: string, start_year: int, end_year: int}
     */
    public static function getAssessmentYearRange(CarbonInterface|string|null $date = null): array
    {
        $carbon = $date ? Carbon::parse($date) : Carbon::now();
        $startYear = $carbon->month >= 4 ? $carbon->year : $carbon->year - 1;
        $endYear = $startYear + 1;

        $startDate = Carbon::createFromDate($startYear, 4, 1)->startOfDay();
        $endDate = Carbon::createFromDate($endYear, 3, 31)->endOfDay();
        $short = sprintf('%d/%02d', $startYear, $endYear % 100);
        $full = sprintf('%d/%d', $startYear, $endYear);

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'label_short' => $short,
            'label_full' => $full,
            'description' => sprintf('1 April %d to 31 March %d', $startYear, $endYear),
            'start_year' => $startYear,
            'end_year' => $endYear,
        ];
    }

    /**
     * Resolve the active TaxConfiguration model for a given date or assessment year.
     */
    public static function forDate(CarbonInterface|string|null $date = null): ?self
    {
        $range = self::getAssessmentYearRange($date);

        return self::where('tax_year', $range['label_short'])
            ->orWhere('tax_year', $range['label_full'])
            ->first() ?: self::latest()->first();
    }
}
