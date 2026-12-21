<?php

namespace Database\Seeders;

use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxInstalment;
use App\Models\Finance\TaxPayment;
use App\Models\User;
use App\Services\Finance\AnnualTaxService;
use Illuminate\Database\Seeder;

class TaxInstalmentSampleSeeder extends Seeder
{
    /**
     * Seed sample quarterly tax instalment figures and payments for Y/A 2026/27.
     */
    public function run(): void
    {
        $taxYear = '2026/27';
        $taxService = app(AnnualTaxService::class);
        $assessment = TaxAssessment::where('financial_year', $taxYear)->first();
        $taxService->ensureQuarterlyInstalments($taxYear, (float) ($assessment?->estimated_tax_payable ?? 0.0));

        $recorderId = User::where('role', 'super_admin')->value('id')
            ?? User::where('role', 'admin')->value('id')
            ?? User::value('id');

        $samples = [
            1 => [
                'calculated_amount' => 250000.00,
                'amount' => 225000.00,
                'wht_ait_credit' => 25000.00,
                'payment_date' => '2026-08-14',
                'payment_reference' => 'IRD-Q1-2026-001',
                'receipt_number' => 'RCPT-Q1-001',
                'notes' => 'Q1 self-assessment instalment settled with WHT credit',
            ],
            2 => [
                'calculated_amount' => 250000.00,
                'amount' => 150000.00,
                'wht_ait_credit' => 15000.00,
                'payment_date' => '2026-11-14',
                'payment_reference' => 'IRD-Q2-2026-002',
                'receipt_number' => 'RCPT-Q2-002',
                'notes' => 'Q2 partial instalment remittance with WHT credit',
            ],
            3 => [
                'calculated_amount' => 250000.00,
                'amount' => 0.00,
                'wht_ait_credit' => 0.00,
                'payment_date' => null,
                'payment_reference' => null,
                'receipt_number' => null,
                'notes' => null,
            ],
            4 => [
                'calculated_amount' => 250000.00,
                'amount' => 0.00,
                'wht_ait_credit' => 0.00,
                'payment_date' => null,
                'payment_reference' => null,
                'receipt_number' => null,
                'notes' => null,
            ],
        ];

        foreach ($samples as $quarter => $data) {
            $instalment = TaxInstalment::where('tax_year', $taxYear)
                ->where('instalment_number', $quarter)
                ->first();

            if (! $instalment) {
                continue;
            }

            $instalment->update([
                'calculated_amount' => $data['calculated_amount'],
                'recorded_by' => $recorderId,
            ]);

            if ($data['amount'] > 0 || $data['wht_ait_credit'] > 0) {
                TaxPayment::updateOrCreate(
                    [
                        'instalment_id' => $instalment->id,
                        'payment_reference' => $data['payment_reference'],
                    ],
                    [
                        'assessment_id' => $assessment?->id,
                        'payment_date' => $data['payment_date'],
                        'amount' => $data['amount'],
                        'wht_ait_credit' => $data['wht_ait_credit'],
                        'payment_method' => 'bank_transfer',
                        'receipt_number' => $data['receipt_number'],
                        'notes' => $data['notes'],
                    ]
                );
            }

            $taxService->refreshInstalmentStatus($instalment);
        }

        if ($assessment) {
            $taxService->syncAnnualAssessment($taxYear, false);
        }
    }
}
