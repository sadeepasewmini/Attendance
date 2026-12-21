<?php

namespace Tests\Feature;

use App\Models\Finance\TaxFinancialYear;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdvancedTaxPhase2FoundationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected User $regularAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_adv_tax@attendance.com'],
            [
                'name' => 'Super Admin Adv Tax',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        $this->regularAdmin = User::firstOrCreate(
            ['email' => 'admin_adv_tax@attendance.com'],
            [
                'name' => 'Regular Admin Adv Tax',
                'password' => bcrypt('password'),
                'role' => 'admin',
                'is_super_admin' => false,
                'status' => 'active',
            ]
        );

        TaxFinancialYear::where('year_label', '2025/26')->delete();
    }

    public function test_advanced_tax_dashboard_and_16_section_navigation_render_for_super_admin_only(): void
    {
        $this->actingAs($this->regularAdmin)
            ->get(route('admin.finance.tax.index', ['tax_year' => '2025/26']))
            ->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.tax.index', ['tax_year' => '2025/26']))
            ->assertOk()
            ->assertSee('Tax Dashboard')
            ->assertSee('Financial Year Management')
            ->assertSee('Tax Configuration')
            ->assertSee('A. Income Breakdown')
            ->assertSee('B. Expense Breakdown')
            ->assertSee('C. Tax Position')
            ->assertSee('D. Annual Tax Trend')
            ->assertSee('Guided Annual Tax Preparation Wizard')
            ->assertSee('2026 Amendment Review Log')
            ->assertSee('Immutable Tax Audit Trail');
    }

    public function test_financial_year_creation_and_finalization_locking(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.financialYears.store'), [
                'year_label' => '2025/26',
                'opening_loss_balance' => 150000,
                'opening_credit_balance' => 25000,
                'rule_version' => 'v2025.2',
                'legislation_verified' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $fy = TaxFinancialYear::where('year_label', '2025/26')->first();
        $this->assertNotNull($fy);
        $this->assertSame('2025-04-01', $fy->start_date->toDateString());
        $this->assertSame('2026-03-31', $fy->end_date->toDateString());
        $this->assertTrue($fy->legislation_verified);

        // Finalize year
        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.financialYears.status', $fy), ['status' => 'finalized'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($fy->fresh()->isLocked());

        // Silent modification must be blocked once finalized
        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.financialYears.status', $fy), ['status' => 'open'])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('finalized', $fy->fresh()->status);
    }

    public function test_company_tax_profile_update_is_audited(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.profile.update'), [
                'tax_company_name' => 'INSCRIPT (PVT) LTD',
                'tax_tin_number' => '123456789',
                'tax_accounting_method' => 'Accrual Basis (Sec. 23 & SLFRS 15)',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.finance.tax.index', ['tax_year' => '2025/26']))
            ->assertOk()
            ->assertSee('123456789');
    }
}
