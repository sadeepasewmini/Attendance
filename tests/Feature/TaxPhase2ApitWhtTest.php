<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\Payroll;
use App\Models\Finance\PayrollItem;
use App\Models\Finance\TaxApitRecord;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxWithholdingEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TaxPhase2ApitWhtTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_phase2@attendance.com'],
            [
                'name' => 'Super Admin Phase 2',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        FinanceSetting::set('corporate_tax_rate', '30.00', 'tax');
        TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', '2025/26')
            ->delete();
        TaxWithholdingEntry::where('tax_year', '2025/26')->delete();
        TaxApitRecord::where('tax_year', '2025/26')->delete();
        Payroll::where('payroll_month', '2025-11-01')->delete();
    }

    public function test_monthly_apit_calculation_and_payroll_sync_do_not_mutate_payroll(): void
    {
        // Below 150,000 -> 0 APIT
        $low = TaxApitRecord::computeMonthlyApit(150000.00, 'primary', 150000.00);
        $this->assertEquals(0.00, $low['apit_amount']);

        // 250,000 gross -> 100,000 taxable:
        // First 83,333.3333 @ 6% = 5,000.00; remaining 16,666.6667 @ 18% = 3,000.00 -> Total 8,000.00
        $mid = TaxApitRecord::computeMonthlyApit(250000.00, 'primary', 150000.00);
        $this->assertEquals(100000.00, $mid['taxable_remuneration']);
        $this->assertEquals(8000.00, $mid['apit_amount']);

        $emp = Employee::first() ?? Employee::create([
            'user_id' => $this->superAdmin->id,
            'employee_id' => 'EMP-APIT-01',
            'full_name' => 'APIT Test Engineer',
            'email' => 'apit_emp@attendance.com',
            'job_position' => 'Senior Engineer',
            'joining_date' => '2024-01-01',
            'status' => 'active',
        ]);

        $payroll = Payroll::create([
            'payroll_month' => '2025-11-01',
            'title' => 'November 2025 Payroll',
            'status' => 'approved',
            'total_employees' => 1,
            'total_gross_salary' => 250000.00,
            'total_net_salary' => 230000.00,
        ]);

        $item = PayrollItem::create([
            'payroll_id' => $payroll->id,
            'employee_id' => $emp->id,
            'payslip_number' => 'PS-202511-APIT',
            'basic_salary' => 250000.00,
            'gross_salary' => 250000.00,
            'net_salary' => 230000.00,
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.apit.sync'), [
                'tax_year' => '2025/26',
                'payroll_id' => $payroll->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $record = TaxApitRecord::where('payroll_item_id', $item->id)->first();
        $this->assertNotNull($record);
        $this->assertEquals(8000.00, (float) $record->apit_amount);
        $this->assertSame('2025-12-15', $record->due_date->toDateString());
        // PayrollItem net_salary must remain untouched
        $this->assertEquals(230000.00, (float) $item->fresh()->net_salary);
    }

    public function test_wht_ait_certificate_matching_reduces_cit_and_prevents_double_matching(): void
    {
        $assessment = TaxAssessment::create([
            'financial_year' => '2025/26',
            'period_month' => '2026-03-31',
            'assessment_scope' => 'annual',
            'accounting_profit_before_tax' => 1000000,
            'taxable_profit' => 1000000,
            'applicable_tax_rate' => 30,
            'estimated_tax_payable' => 300000,
            'outstanding_tax' => 300000,
            'status' => 'estimated',
        ]);

        // Record AIT suffered on bank interest: 100,000 gross @ 10% = 10,000
        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.wht.store'), [
                'tax_year' => '2025/26',
                'direction' => 'suffered_by_us',
                'wht_category' => 'ait_interest',
                'counterparty_name' => 'Bank of Ceylon',
                'transaction_date' => '2025-12-10',
                'gross_amount' => 100000,
                'rate_percent' => 10,
                'certificate_number' => 'AIT-BOC-2025-88',
                'certificate_verified' => 1,
            ])
            ->assertRedirect();

        $entry = TaxWithholdingEntry::where('certificate_number', 'AIT-BOC-2025-88')->first();
        $this->assertNotNull($entry);
        $this->assertEquals(10000.00, (float) $entry->tax_amount);
        $this->assertSame('2026-01-15', $entry->due_date->toDateString());

        // Match to CIT
        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.wht.matchCit', $entry))
            ->assertRedirect()
            ->assertSessionHas('success');

        $entry->refresh();
        $this->assertTrue($entry->matched_to_cit);
        $this->assertEquals(10000.00, $assessment->fresh()->effective_tax_credits);

        // Second match attempt must be blocked
        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.wht.matchCit', $entry))
            ->assertRedirect()
            ->assertSessionHas('error');
    }
}
