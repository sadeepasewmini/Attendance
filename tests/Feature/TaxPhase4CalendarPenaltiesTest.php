<?php

namespace Tests\Feature;

use App\Models\Finance\TaxAssessment;
use App\Models\Finance\TaxInstalment;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Finance\TaxComplianceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class TaxPhase4CalendarPenaltiesTest extends TestCase
{
    use DatabaseTransactions;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::firstOrCreate(
            ['email' => 'superadmin_phase4@attendance.com'],
            [
                'name' => 'Super Admin Phase 4',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        TaxAssessment::where('assessment_scope', 'annual')
            ->where('financial_year', '2025/26')
            ->delete();
        TaxInstalment::where('tax_year', '2025/26')->delete();
    }

    public function test_calendar_calculates_overdue_interest_and_penalty_correctly(): void
    {
        TaxAssessment::create([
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

        TaxInstalment::create([
            'tax_year' => '2025/26',
            'instalment_number' => 1,
            'due_date' => '2025-08-15',
            'calculation_basis' => 'manual',
            'calculated_amount' => 100000,
            'actual_paid_amount' => 0,
            'wht_ait_credit' => 0,
            'outstanding_balance' => 100000,
            'status' => 'overdue',
        ]);

        // As of 2025-10-20 (2 months and 5 days after 2025-08-15 -> 3 started months)
        // Interest: 100,000 * 1.5% * 3 = 4,500.00; Penalty: 100,000 * 20% = 20,000.00
        $svc = app(TaxComplianceService::class);
        $cal = $svc->buildCalendar('2025/26', Carbon::parse('2025-10-20'));

        $q1 = collect($cal['items'])->firstWhere('title', 'Q1 Quarterly Instalment');
        $this->assertNotNull($q1);
        $this->assertSame('overdue', $q1['status']);
        $this->assertSame(3, $q1['months_started']);
        $this->assertEquals(4500.00, $q1['estimated_interest']);
        $this->assertEquals(20000.00, $q1['estimated_penalty']);

        // Final payment (2026-09-30) is still upcoming on 2025-10-20
        $finalPay = collect($cal['items'])->firstWhere('title', 'Final Income Tax Balance Payment');
        $this->assertSame('upcoming', $finalPay['status']);
        $this->assertEquals(0.00, $finalPay['estimated_interest']);
    }

    public function test_super_admin_can_dispatch_tax_reminders(): void
    {
        TaxInstalment::create([
            'tax_year' => '2025/26',
            'instalment_number' => 1,
            'due_date' => '2025-08-15',
            'calculation_basis' => 'manual',
            'calculated_amount' => 50000,
            'actual_paid_amount' => 0,
            'wht_ait_credit' => 0,
            'outstanding_balance' => 50000,
            'status' => 'overdue',
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.finance.tax.reminders.send'), ['tax_year' => '2025/26'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertGreaterThan(
            0,
            SystemNotification::where('user_id', $this->superAdmin->id)
                ->where('type', 'tax_compliance_reminder')
                ->count()
        );
    }
}
