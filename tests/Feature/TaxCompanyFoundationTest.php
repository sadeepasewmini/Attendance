<?php

namespace Tests\Feature;

use App\Models\Finance\Company;
use App\Models\Finance\OrganizationType;
use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxConfiguration;
use App\Models\Finance\TaxFixedAsset;
use App\Models\Finance\TaxRateRule;
use App\Models\Finance\TaxRevenueReview;
use App\Models\User;
use App\Services\Finance\AnnualTaxService;
use App\Services\Finance\CompanyContext;
use App\Services\Finance\TaxApitWhtService;
use App\Services\Finance\TaxComplianceService;
use App\Services\Finance\TaxExcelExportService;
use App\Services\Finance\TaxReviewService;
use App\Services\Finance\TaxVatSsclService;
use Database\Seeders\TaxCompanyFoundationSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TaxCompanyFoundationTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        CompanyContext::clearOverride();
        parent::tearDown();
    }

    public function test_seeder_creates_only_inscript_company_and_default_organization_types(): void
    {
        $countBefore = Company::count();
        $this->seed(TaxCompanyFoundationSeeder::class);

        $this->assertSame(5, OrganizationType::where('is_system', true)->count());
        $this->assertDatabaseHas('organization_types', ['slug' => 'private_limited']);
        $this->assertDatabaseHas('organization_types', ['slug' => 'government_owned_company']);
        $this->assertDatabaseHas('organization_types', ['slug' => 'government_department_ministry']);
        $this->assertDatabaseHas('organization_types', ['slug' => 'statutory_corporation']);

        $this->assertSame($countBefore, Company::count());
        $this->assertSame(1, Company::where('is_default', true)->count());
        $inscript = Company::where('is_default', true)->firstOrFail();
        $this->assertSame('INSCRIPT (PVT) LTD', $inscript->legal_name);
        $this->assertSame('Sri Lanka', $inscript->country);
        $this->assertSame(4, $inscript->financial_year_start_month);
        $this->assertTrue($inscript->applies_local_income);
        $this->assertTrue($inscript->applies_foreign_income);
        $this->assertTrue($inscript->is_default);
    }

    public function test_company_b_data_never_appears_in_company_a_queries_services_or_exports(): void
    {
        $this->seed(TaxCompanyFoundationSeeder::class);
        $companyA = Company::where('is_default', true)->firstOrFail();
        $govType = OrganizationType::where('slug', 'government_owned_company')->firstOrFail();

        $companyB = Company::create([
            'legal_name' => 'Test State Entity Ltd',
            'organization_type_id' => $govType->id,
            'country' => 'Sri Lanka',
            'tax_jurisdiction' => 'Sri Lanka (IRD)',
            'financial_year_start_month' => 4,
            'applies_local_income' => true,
            'applies_foreign_income' => false,
            'applies_service_export' => false,
            'registration_status' => 'registered',
            'exemption_status' => 'none',
            'is_active' => true,
            'is_default' => false,
        ]);

        // Seed distinct data in Company B
        CompanyContext::runAsCompany($companyB, function (): void {
            TaxConfiguration::create([
                'tax_year' => '2025/26',
                'standard_rate_percent' => 18.00,
                'threshold_amount' => 0,
                'effective_from' => '2025-04-01',
                'is_active' => true,
            ]);

            TaxRateRule::create([
                'tax_year' => '2025/26',
                'organization_type' => 'government_owned_company',
                'income_category' => 'standard_business_income',
                'rate_percent' => 18.00,
                'is_exempt' => false,
                'status' => 'approved',
                'effective_from' => '2025-04-01',
            ]);

            TaxRevenueReview::create([
                'tax_year' => '2025/26',
                'customer_name' => 'Company B Secret Client',
                'project_name' => 'Company B Confidential Project',
                'category' => 'completed_unpaid',
                'contract_value' => 9999999.00,
                'invoiced_amount' => 9999999.00,
                'recognized_accounting_revenue' => 9999999.00,
                'taxable_revenue' => 9999999.00,
            ]);

            $assessmentB = TaxAssessment::create([
                'financial_year' => '2025/26',
                'assessment_scope' => 'annual',
                'organization_type' => 'government_owned_company',
                'accounting_profit_before_tax' => 5000000.00,
                'taxable_profit' => 5000000.00,
                'applicable_tax_rate' => 18.00,
                'gross_tax_liability' => 900000.00,
                'net_tax_payable' => 900000.00,
            ]);

            TaxFixedAsset::create([
                'assessment_id' => $assessmentB->id,
                'asset_category' => 'computers_servers',
                'asset_name' => 'Company B Mainframe',
                'purchase_date' => '2025-05-01',
                'cost' => 5000000.00,
                'useful_life_years' => 5,
                'capital_allowance_rate' => 20.00,
                'annual_capital_allowance' => 1000000.00,
                'tax_written_down_value' => 4000000.00,
            ]);
        });

        // Switch back to Company A and verify complete isolation across models, services & exports
        CompanyContext::setCompany($companyA);

        $this->assertFalse(
            TaxRevenueReview::where('project_name', 'Company B Confidential Project')->exists()
        );
        $this->assertFalse(
            TaxFixedAsset::where('asset_name', 'Company B Mainframe')->exists()
        );

        $annualService = app(AnnualTaxService::class);
        $rateA = $annualService->resolveAnnualTaxRate('2025/26', 'private_limited');
        $this->assertNotEquals(18.00, $rateA['rate_percent']);

        $reviewService = app(TaxReviewService::class);
        $assessmentA = $annualService->syncAnnualAssessment('2025/26', true);
        $workspaceA = $reviewService->buildReviewWorkspace('2025/26', $assessmentA);

        $projectNamesA = $workspaceA['revenue_reviews']->pluck('project_name')->all();
        $this->assertNotContains('Company B Confidential Project', $projectNamesA);

        $phase2SummaryA = app(TaxApitWhtService::class)->buildSummary('2025/26');
        $phase3SummaryA = app(TaxVatSsclService::class)->buildSummary('2025/26');
        $phase4CalendarA = app(TaxComplianceService::class)->buildCalendar('2025/26');

        $excelService = app(TaxExcelExportService::class);
        $xml = $excelService->buildWorkbookXml($workspaceA, $phase2SummaryA, $phase3SummaryA, $phase4CalendarA);
        $this->assertStringNotContainsString('Company B Secret Client', $xml);
        $this->assertStringNotContainsString('Company B Mainframe', $xml);
    }

    public function test_inscript_computation_produces_identical_figures_with_company_context(): void
    {
        $this->seed(TaxCompanyFoundationSeeder::class);
        $inscript = Company::where('is_default', true)->firstOrFail();

        $annualService = app(AnnualTaxService::class);

        CompanyContext::setCompany($inscript);
        $before = $annualService->syncAnnualAssessment('2025/26', true);
        $snapshotBefore = [
            'accounting_profit_before_tax' => (float) $before->accounting_profit_before_tax,
            'taxable_profit' => (float) $before->taxable_profit,
            'applicable_tax_rate' => (float) $before->applicable_tax_rate,
            'gross_tax_liability' => (float) $before->gross_tax_liability,
            'net_tax_payable' => (float) $before->net_tax_payable,
        ];

        // Add an unrelated second company with its own assessment
        $publicType = OrganizationType::where('slug', 'public_limited')->firstOrFail();
        $other = Company::create([
            'legal_name' => 'Other Entity PLC',
            'organization_type_id' => $publicType->id,
            'country' => 'Sri Lanka',
            'tax_jurisdiction' => 'Sri Lanka (IRD)',
            'financial_year_start_month' => 4,
            'is_active' => true,
            'is_default' => false,
        ]);

        CompanyContext::runAsCompany($other, function () use ($other): void {
            TaxAssessment::create([
                'company_id' => $other->id,
                'financial_year' => '2025/26',
                'assessment_scope' => 'annual',
                'organization_type' => 'public_limited',
                'accounting_profit_before_tax' => 12345678.00,
                'taxable_profit' => 12345678.00,
                'applicable_tax_rate' => 30.00,
                'gross_tax_liability' => 3703703.40,
                'net_tax_payable' => 3703703.40,
            ]);
        });

        CompanyContext::setCompany($inscript);
        $after = $annualService->syncAnnualAssessment('2025/26', true);
        $snapshotAfter = [
            'accounting_profit_before_tax' => (float) $after->accounting_profit_before_tax,
            'taxable_profit' => (float) $after->taxable_profit,
            'applicable_tax_rate' => (float) $after->applicable_tax_rate,
            'gross_tax_liability' => (float) $after->gross_tax_liability,
            'net_tax_payable' => (float) $after->net_tax_payable,
        ];

        $this->assertSame($snapshotBefore, $snapshotAfter);
    }

    public function test_unassigned_user_gets_403_when_attempting_to_access_or_switch_to_another_company(): void
    {
        $this->seed(TaxCompanyFoundationSeeder::class);
        $companyA = Company::where('is_default', true)->firstOrFail();
        $orgType = OrganizationType::where('slug', 'private_limited')->firstOrFail();

        $companyB = Company::create([
            'legal_name' => 'Restricted Subsidiary (Pvt) Ltd',
            'organization_type_id' => $orgType->id,
            'country' => 'Sri Lanka',
            'tax_jurisdiction' => 'Sri Lanka (IRD)',
            'financial_year_start_month' => 4,
            'is_active' => true,
            'is_default' => false,
        ]);

        $user = User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        // Assign user ONLY to Company A
        $companyA->users()->syncWithoutDetaching([$user->id => ['role' => 'admin']]);

        $this->assertTrue(CompanyContext::userCanAccess($user, $companyA));
        $this->assertFalse(CompanyContext::userCanAccess($user, $companyB));

        $response = $this->actingAs($user)
            ->post(route('admin.finance.tax.company.switch'), [
                'company_id' => $companyB->id,
            ]);

        $response->assertStatus(403);
    }

    public function test_backfill_dry_run_command_succeeds(): void
    {
        $this->artisan('tax:company-backfill', ['--dry-run' => true])
            ->assertExitCode(0);
    }
}
