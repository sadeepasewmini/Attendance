<?php

namespace Tests\Unit;

use App\Models\Finance\TaxConfiguration;
use App\Services\Finance\MonthlyProfitAndLossService;
use Tests\TestCase;

class SriLankaFinancialYearTest extends TestCase
{
    public function test_assessment_year_calculation_for_2025_26(): void
    {
        // 1 April 2025 is start of 2025/26
        $this->assertEquals('2025/26', TaxConfiguration::getAssessmentYear('2025-04-01'));
        $this->assertEquals('2025/2026', TaxConfiguration::getAssessmentYear('2025-04-01', shortFormat: false));

        // November 2025 falls inside 2025/26
        $this->assertEquals('2025/26', TaxConfiguration::getAssessmentYear('2025-11-15'));

        // 31 March 2026 is last day of 2025/26
        $this->assertEquals('2025/26', TaxConfiguration::getAssessmentYear('2026-03-31'));
        $this->assertEquals('2025/2026', TaxConfiguration::getAssessmentYear('2026-03-31', shortFormat: false));

        $range = TaxConfiguration::getAssessmentYearRange('2025-08-10');
        $this->assertEquals('2025-04-01', $range['start_date']->toDateString());
        $this->assertEquals('2026-03-31', $range['end_date']->toDateString());
        $this->assertEquals('1 April 2025 to 31 March 2026', $range['description']);
    }

    public function test_assessment_year_calculation_for_2026_27(): void
    {
        // 1 April 2026 begins 2026/27
        $this->assertEquals('2026/27', TaxConfiguration::getAssessmentYear('2026-04-01'));
        $this->assertEquals('2026/2027', TaxConfiguration::getAssessmentYear('2026-04-01', shortFormat: false));

        // November 2026 falls inside 2026/27
        $this->assertEquals('2026/27', TaxConfiguration::getAssessmentYear('2026-11-13'));

        // 15 January 2027 is still inside 2026/27 (before 31 March 2027)
        $this->assertEquals('2026/27', TaxConfiguration::getAssessmentYear('2027-01-15'));

        // 31 March 2027 is last day of 2026/27
        $this->assertEquals('2026/27', TaxConfiguration::getAssessmentYear('2027-03-31'));

        $range = TaxConfiguration::getAssessmentYearRange('2026-11-01');
        $this->assertEquals('2026-04-01', $range['start_date']->toDateString());
        $this->assertEquals('2027-03-31', $range['end_date']->toDateString());
        $this->assertEquals('1 April 2026 to 31 March 2027', $range['description']);
    }

    public function test_pnl_ytd_summary_uses_sri_lanka_financial_year(): void
    {
        $service = app(MonthlyProfitAndLossService::class);

        // November 2026 (Month 11): FY started 1 April 2026
        $novYtd = $service->getYtdSummary(2026, 11);
        $this->assertEquals('2026/27', $novYtd['assessment_year']);
        $this->assertEquals('2026/2027', $novYtd['assessment_year_full']);
        $this->assertEquals('1 April 2026 to 31 March 2027', $novYtd['period_description']);
        $this->assertEquals(8, $novYtd['months_count']); // Apr, May, Jun, Jul, Aug, Sep, Oct, Nov

        // February 2026 (Month 2): FY started 1 April 2025
        $febYtd = $service->getYtdSummary(2026, 2);
        $this->assertEquals('2025/26', $febYtd['assessment_year']);
        $this->assertEquals('2025/2026', $febYtd['assessment_year_full']);
        $this->assertEquals('1 April 2025 to 31 March 2026', $febYtd['period_description']);
        $this->assertEquals(11, $febYtd['months_count']); // Apr 2025 to Feb 2026 = 11 months
    }
}
