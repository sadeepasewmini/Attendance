<?php

namespace Tests\Feature;

use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\TaxIndirectTaxEntry;
use App\Models\Finance\TaxIndirectTaxReturn;
use App\Models\User;
use App\Services\Finance\TaxVatSsclService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TaxPhase3VatSsclTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_phase3@attendance.com'],
            [
                'name' => 'Super Admin Phase 3',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        MonthlyPlStatement::where('year', 2025)->whereBetween('month', [4, 12])->delete();
        MonthlyPlStatement::where('year', 2026)->whereBetween('month', [1, 12])->delete();
        TaxIndirectTaxEntry::whereIn('tax_year', ['2025/26', '2026/27'])->delete();
        TaxIndirectTaxReturn::whereIn('tax_year', ['2025/26', '2026/27'])->delete();
    }

    public function test_vat_and_sscl_thresholds_reflect_2025_26_and_act_10_of_2026(): void
    {
        FinanceSetting::set('tax_vat_registered', '0', 'tax');
        FinanceSetting::set('tax_sscl_registered', '0', 'tax');

        // FY 2025/26 baseline: LKR 5,274,703.48 -> Below both VAT (60M) and SSCL (60M)
        MonthlyPlStatement::create([
            'year' => 2025,
            'month' => 4,
            'currency_code' => 'LKR',
            'total_income' => 5274703.48,
            'total_expenses' => 3599066.92,
            'net_profit' => 1675636.56,
            'tax_rate_percent' => 30,
            'tax_expense' => 0,
            'net_earnings' => 1675636.56,
            'status' => 'draft',
        ]);

        $svc = app(TaxVatSsclService::class);
        $thr25 = $svc->evaluateRegistrationThresholds('2025/26');
        $this->assertFalse($thr25['vat']['threshold_exceeded']);
        $this->assertFalse($thr25['sscl']['threshold_exceeded']);
        $this->assertSame('Below Threshold', $thr25['sscl']['status_label']);

        // FY 2026/27: Rs. 10,000,000 in Q2 (Jul-Sep 2026) -> exceeds SSCL Act 10 of 2026 quarterly threshold (Rs. 9M)
        // while staying below VAT quarterly threshold (Rs. 15M)
        MonthlyPlStatement::create([
            'year' => 2026,
            'month' => 8,
            'currency_code' => 'LKR',
            'total_income' => 10000000.00,
            'total_expenses' => 4000000.00,
            'net_profit' => 6000000.00,
            'tax_rate_percent' => 30,
            'tax_expense' => 0,
            'net_earnings' => 6000000.00,
            'status' => 'draft',
        ]);

        $thr26 = $svc->evaluateRegistrationThresholds('2026/27');
        $this->assertEquals(9000000.00, $thr26['sscl']['quarter_threshold']);
        $this->assertTrue($thr26['sscl']['threshold_exceeded']);
        $this->assertSame('Registration Required', $thr26['sscl']['status_label']);
        $this->assertFalse($thr26['vat']['threshold_exceeded']);
    }

    public function test_vat_and_sscl_invoices_and_return_schedule_calculation(): void
    {
        // Output VAT 18% on 1,000,000 = 180,000
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.indirect.entries.store'), [
            'tax_year' => '2025/26',
            'tax_type' => 'vat',
            'entry_direction' => 'output_sale',
            'supply_classification' => 'standard_18',
            'invoice_date' => '2025-10-15',
            'invoice_number' => 'VAT-OUT-01',
            'counterparty_name' => 'Local Corp',
            'net_amount' => 1000000,
            'tax_rate' => 18,
        ])->assertRedirect();

        // Input VAT 18% on 200,000 = 36,000
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.indirect.entries.store'), [
            'tax_year' => '2025/26',
            'tax_type' => 'vat',
            'entry_direction' => 'input_purchase',
            'supply_classification' => 'standard_18',
            'invoice_date' => '2025-10-20',
            'invoice_number' => 'VAT-IN-01',
            'counterparty_name' => 'Cloud Vendor',
            'net_amount' => 200000,
            'tax_rate' => 18,
        ])->assertRedirect();

        // Generate Q3 VAT Return (Oct-Dec 2025, due 2026-01-20) => Net Payable = 180,000 - 36,000 = 144,000
        $this->actingAs($this->superAdmin)->post(route('admin.finance.tax.indirect.returns.generate'), [
            'tax_year' => '2025/26',
            'tax_type' => 'vat',
            'period_label' => '2025-Q3',
            'period_start' => '2025-10-01',
            'period_end' => '2025-12-31',
        ])->assertRedirect()->assertSessionHas('success');

        $ret = TaxIndirectTaxReturn::where('period_label', '2025-Q3')->where('tax_type', 'vat')->first();
        $this->assertNotNull($ret);
        $this->assertEquals(180000.00, (float) $ret->output_tax);
        $this->assertEquals(36000.00, (float) $ret->input_tax);
        $this->assertEquals(144000.00, (float) $ret->net_tax_payable);
        $this->assertSame('2026-01-20', $ret->due_date->toDateString());
    }
}
