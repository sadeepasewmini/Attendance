<?php

namespace App\Models\Finance;

use App\Models\Employee;
use App\Models\Finance\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxApitRecord extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'tax_year',
        'payroll_id',
        'payroll_item_id',
        'employee_id',
        'employee_name',
        'period_month',
        'due_date',
        'employment_type',
        'gross_remuneration',
        'monthly_relief',
        'taxable_remuneration',
        'apit_amount',
        'status',
        'remitted_date',
        'ird_payment_reference',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'period_month' => 'date',
        'due_date' => 'date',
        'remitted_date' => 'date',
        'gross_remuneration' => 'decimal:2',
        'monthly_relief' => 'decimal:2',
        'taxable_remuneration' => 'decimal:2',
        'apit_amount' => 'decimal:2',
    ];

    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /**
     * Compute monthly APIT under IRD Table 01 (Y/A 2025/26+, Act No. 02 of 2025):
     * - Primary employment monthly personal relief: Rs. 150,000 (Rs. 1,800,000 / 12)
     * - Progressive monthly slabs on balance:
     *   First 83,333.33 @ 6%, Next 41,666.67 @ 18%, Next 41,666.67 @ 24%, Next 41,666.67 @ 30%, Balance @ 36%.
     *
     * @return array{monthly_relief: float, taxable_remuneration: float, apit_amount: float}
     */
    public static function computeMonthlyApit(
        float $grossMonthly,
        string $employmentType = 'primary',
        float $primaryMonthlyRelief = 150000.00
    ): array {
        $relief = $employmentType === 'primary' ? max(0.00, $primaryMonthlyRelief) : 0.00;
        $taxable = max(0.00, round($grossMonthly - $relief, 2));

        if ($taxable <= 0) {
            return [
                'monthly_relief' => round($relief, 2),
                'taxable_remuneration' => 0.00,
                'apit_amount' => 0.00,
            ];
        }

        $slabs = [
            ['limit' => 1000000.00 / 12.0, 'rate' => 0.06],
            ['limit' => 500000.00 / 12.0, 'rate' => 0.18],
            ['limit' => 500000.00 / 12.0, 'rate' => 0.24],
            ['limit' => 500000.00 / 12.0, 'rate' => 0.30],
        ];

        $remaining = $taxable;
        $tax = 0.00;

        foreach ($slabs as $slab) {
            if ($remaining <= 0) {
                break;
            }
            $chunk = min($remaining, $slab['limit']);
            $tax += $chunk * $slab['rate'];
            $remaining -= $chunk;
        }

        if ($remaining > 0) {
            $tax += $remaining * 0.36;
        }

        return [
            'monthly_relief' => round($relief, 2),
            'taxable_remuneration' => $taxable,
            'apit_amount' => round($tax, 2),
        ];
    }
}
