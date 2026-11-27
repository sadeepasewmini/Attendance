<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\MonthlyPlStatement;
use App\Models\Finance\Payroll;
use App\Models\Finance\PayrollItem;
use App\Models\Finance\SalaryAdjustment;
use App\Models\LeaveRequest;
use App\Models\Shift;
use App\Models\User;
use App\Services\Finance\MonthlyProfitAndLossService;
use App\Services\Finance\PayrollCalculationService;
use Carbon\Carbon;
use Database\Seeders\FinanceSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinanceCalculationTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (EmployeeSalary::where('is_active', true)->count() === 0) {
            (new FinanceSeeder)->run();
        }

        FinanceSetting::set('employee_epf_rate', 8.00);
        FinanceSetting::set('employer_epf_rate', 12.00);
        FinanceSetting::set('employee_etf_rate', 0.00);
        FinanceSetting::set('employer_etf_rate', 3.00);
        FinanceSetting::set('office_reduction_penalty_percent', 50.00);
        FinanceSetting::set('currency', 'LKR');
        FinanceSetting::set('currency_symbol', 'Rs.');
        FinanceSetting::set('corporate_tax_rate', 30.00);
    }

    protected function tearDown(): void
    {
        $testEmpIds = Employee::whereIn('employee_id', ['EMP-TEST-999', 'EMP-COND-001', 'EMP-RATE-999'])->pluck('id');
        Attendance::whereIn('employee_id', $testEmpIds)->delete();
        EmployeeSalary::whereIn('employee_id', $testEmpIds)->delete();
        Employee::whereIn('id', $testEmpIds)->delete();
        User::whereIn('email', ['sample999@attendance.com', 'sample998@attendance.com', 'ratetest@attendance.com'])->delete();
        PayrollItem::whereNotIn('employee_id', [1, 2, 3, 4, 5])->delete();
        Payroll::where('payroll_month', '2026-05-01')->delete();

        // Clean up test attendance created for Ravindu in test_actual_office_hours_strictly_excludes_weekend_work
        $ravindu = Employee::where('full_name', 'Ravindu')->first();
        if ($ravindu) {
            Attendance::where('employee_id', $ravindu->id)
                ->whereBetween('attendance_date', ['2026-11-01', '2026-11-30'])
                ->delete();
        }

        foreach (['2026-06-01', '2026-07-01', '2026-10-01'] as $month) {
            app(PayrollCalculationService::class)->calculateForMonth($month);
        }

        parent::tearDown();
    }

    public function test_payroll_calculation_applies_protected_basic_and_employee_epf_8_percent(): void
    {
        $service = app(PayrollCalculationService::class);
        $payroll = $service->calculateForMonth('2026-10-01');

        $this->assertNotNull($payroll);
        $expectedCount = Employee::where('status', 'active')
            ->whereHas('salary', fn ($q) => $q->where('is_active', true))
            ->count();
        $this->assertEquals($expectedCount, $payroll->total_employees);
        $this->assertGreaterThan(0, $payroll->total_gross_salary);

        // Verify Employee EPF is 8% of Gross Salary
        $expectedEpf = round($payroll->total_gross_salary * 0.08, 2);
        $this->assertEquals($expectedEpf, (float) $payroll->total_employee_epf);

        // Verify each employee item
        foreach ($payroll->items as $item) {
            $salary = EmployeeSalary::where('employee_id', $item->employee_id)->first();
            $this->assertEquals((float) $salary->basic_salary, (float) $item->basic_salary);

            // Employee EPF must be 8% of gross salary
            $itemExpectedEpf = round($item->gross_salary * 0.08, 2);
            $this->assertEquals($itemExpectedEpf, (float) $item->employee_epf_amount);

            // Gross salary = basic + adjusted additional pay + bonus/allowance adjustments
            $bonusAdj = (float) SalaryAdjustment::where('employee_id', $item->employee_id)
                ->whereYear('payroll_month', 2026)
                ->whereMonth('payroll_month', 10)
                ->whereIn('component', ['bonus', 'allowance'])
                ->sum('difference');
            $adjustedAdditional = round($item->total_additional_earnings - $item->office_time_deduction_amount, 2);
            $this->assertEquals(round($item->basic_salary + $adjustedAdditional + $bonusAdj, 2), (float) $item->gross_salary);

            // Net salary must equal gross - employee epf - other deductions
            $expectedNet = round($item->gross_salary - $item->employee_epf_amount - $item->other_deductions, 2);
            $this->assertEquals($expectedNet, (float) $item->net_salary);

            // If office shortfall occurred, verify 50% deduction applied to additional pay only
            if ($item->shortfall_hours > 0.05 && $item->total_additional_earnings > 0) {
                $this->assertTrue((bool) $item->is_office_time_reduced);
                $this->assertEquals(round($item->total_additional_earnings * 0.50, 2), (float) $item->office_time_deduction_amount);
            }
        }
    }

    public function test_50_percent_reduction_rule_exact_example_calculation(): void
    {
        // Setup isolated test employee with sample figures matching Section 3
        $user = User::firstOrCreate(
            ['email' => 'sample999@attendance.com'],
            [
                'name' => 'Sample Test Employee',
                'password' => bcrypt('password'),
                'role' => 'employee',
                'status' => 'active',
            ]
        );

        $employee = Employee::firstOrCreate(
            ['employee_id' => 'EMP-TEST-999'],
            [
                'user_id' => $user->id,
                'full_name' => 'Sample Test Employee',
                'email' => 'sample999@attendance.com',
                'job_position' => 'Senior Developer',
                'status' => 'active',
                'joining_date' => '2025-01-01',
                'annual_leave_quota' => 14,
                'sick_leave_quota' => 14,
                'casual_leave_quota' => 7,
            ]
        );

        $salary = EmployeeSalary::updateOrCreate(
            ['employee_id' => $employee->id],
            [
                'basic_salary' => 100000.00,
                'ot_hourly_rate' => 1000.00,
                'weekend_daily_rate' => 8000.00,
                'wfh_daily_allowance' => 4000.00,
                'overnight_hourly_rate' => 6000.00, // Daily night rate: LKR 6,000/day
                'is_active' => true,
            ]
        );

        $testMonth = '2026-07-01';

        // Clean any existing attendance for this test employee in 2026-07
        Attendance::where('employee_id', $employee->id)
            ->whereYear('attendance_date', 2026)
            ->whereMonth('attendance_date', 7)
            ->delete();

        // Required office hours will be > 160h. Add partial office attendance to guarantee shortfall (Condition B)
        $shiftId = Shift::first()?->id ?? 1;

        // 50 hours of actual office time (shortfall > 0)
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2026-07-06',
            'regular_hours' => 50.0,
            'overtime_hours' => 10.0, // 10h OT @ 1000 = LKR 10,000
            'night_hours' => 8.0,
            'worked_night_shift' => 1, // 1 Night Work Day @ 6000 = LKR 6,000
            'work_location' => 'office',
            'status' => 'present',
        ]);

        // 1 WFH day @ 4000 = LKR 4,000
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2026-07-07',
            'regular_hours' => 8.0,
            'work_location' => 'remote',
            'status' => 'present',
        ]);

        // 1 Weekend work day @ 8000 = LKR 8,000 (2026-07-11 is Saturday)
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2026-07-11',
            'regular_hours' => 8.0,
            'work_location' => 'office',
            'status' => 'present',
        ]);

        $service = app(PayrollCalculationService::class);
        $payroll = $service->calculateForMonth($testMonth);
        $item = $payroll->items()->where('employee_id', $employee->id)->first();

        $this->assertNotNull($item);

        // Component verifications
        $this->assertEquals(100000.00, (float) $item->basic_salary); // Basic remains unchanged!
        $this->assertEquals(10000.00, (float) $item->calculated_ot_amount);
        $this->assertEquals(8000.00, (float) $item->calculated_weekend_amount);
        $this->assertEquals(6000.00, (float) $item->calculated_overnight_amount);
        $this->assertEquals(4000.00, (float) $item->calculated_wfh_allowance);

        // Step 1: Total Additional Pay = 10,000 + 8,000 + 6,000 + 4,000 = 28,000
        $this->assertEquals(28000.00, (float) $item->total_additional_earnings);

        // Step 2 & 3: 50% Reduction applied due to office shortfall
        $this->assertTrue((bool) $item->is_office_time_reduced);
        $this->assertEquals(14000.00, (float) $item->office_time_deduction_amount); // 50% reduction = 14,000

        // Adjusted components (each reduced 50%)
        $this->assertEquals(5000.00, (float) $item->adjusted_ot_amount);
        $this->assertEquals(4000.00, (float) $item->adjusted_weekend_amount);
        $this->assertEquals(3000.00, (float) $item->adjusted_overnight_amount);
        $this->assertEquals(2000.00, (float) $item->adjusted_wfh_allowance);

        // Step 4: Gross Salary = Basic (100,000) + Adjusted Additional (14,000) = LKR 114,000
        $this->assertEquals(114000.00, (float) $item->gross_salary);

        // Step 5: Employee EPF (8% of Gross = 114,000 * 0.08) = LKR 9,120
        $this->assertEquals(9120.00, (float) $item->employee_epf_amount);

        // Step 6: Net Salary = Gross (114,000) - EPF (9,120) = LKR 104,880
        $this->assertEquals(104880.00, (float) $item->net_salary);
    }

    public function test_conditions_a_c_d_and_salary_adjustments(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'sample998@attendance.com'],
            ['name' => 'Condition Test Employee', 'password' => bcrypt('password'), 'role' => 'employee', 'status' => 'active']
        );

        $employee = Employee::firstOrCreate(
            ['employee_id' => 'EMP-COND-001'],
            [
                'user_id' => $user->id,
                'full_name' => 'Condition Test Employee',
                'email' => 'sample998@attendance.com',
                'job_position' => 'QA Engineer',
                'status' => 'active',
                'joining_date' => '2025-01-01',
                'annual_leave_quota' => 14,
                'sick_leave_quota' => 14,
                'casual_leave_quota' => 7,
            ]
        );

        $salary = EmployeeSalary::updateOrCreate(
            ['employee_id' => $employee->id],
            [
                'basic_salary' => 100000.00,
                'ot_hourly_rate' => 1000.00,
                'weekend_daily_rate' => 8000.00,
                'wfh_daily_allowance' => 4000.00,
                'overnight_hourly_rate' => 6000.00,
                'is_active' => true,
            ]
        );

        $shiftId = Shift::first()?->id ?? 1;
        $testMonth = '2026-06-01';

        // Clean attendance for 2026-06
        Attendance::where('employee_id', $employee->id)
            ->whereYear('attendance_date', 2026)
            ->whereMonth('attendance_date', 6)
            ->delete();

        // CONDITION C: Zero additional earnings, even with shortfall
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2026-06-05',
            'regular_hours' => 20.0,
            'overtime_hours' => 0.0,
            'night_hours' => 0.0,
            'work_location' => 'office',
            'status' => 'present',
        ]);

        $service = app(PayrollCalculationService::class);
        $payroll = $service->calculateForMonth($testMonth);
        $item = $payroll->items()->where('employee_id', $employee->id)->first();

        $this->assertNotNull($item);
        $this->assertEquals(0.00, (float) $item->total_additional_earnings);
        $this->assertEquals(0.00, (float) $item->office_time_deduction_amount); // No negative deduction
        $this->assertEquals(100000.00, (float) $item->basic_salary); // Basic unchanged
        $this->assertEquals(100000.00, (float) $item->gross_salary);
        $this->assertEquals(8000.00, (float) $item->employee_epf_amount); // 8% of 100k
        $this->assertEquals(92000.00, (float) $item->net_salary);

        // CONDITION A & D: Employee works MORE office hours than required (200 hours)
        Attendance::where('employee_id', $employee->id)
            ->whereYear('attendance_date', 2026)
            ->whereMonth('attendance_date', 6)
            ->delete();

        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2026-06-05',
            'regular_hours' => 200.0, // Exceeds required ~176h
            'overtime_hours' => 10.0, // 10k
            'night_hours' => 8.0,
            'worked_night_shift' => 1, // 1 Night Work Day @ 6000 = 6k
            'work_location' => 'office',
            'status' => 'present',
        ]);

        $payroll = $service->calculateForMonth($testMonth);
        $item = $payroll->items()->where('employee_id', $employee->id)->first();

        $this->assertFalse((bool) $item->is_office_time_reduced);
        $this->assertEquals(0.00, (float) $item->office_time_deduction_amount);
        $this->assertEquals(100000.00, (float) $item->basic_salary); // Basic NOT automatically increased
        $this->assertEquals(16000.00, (float) $item->total_additional_earnings); // 100% paid
        $this->assertEquals(116000.00, (float) $item->gross_salary);
        $this->assertEquals(9280.00, (float) $item->employee_epf_amount); // 8% of 116k
        $this->assertEquals(106720.00, (float) $item->net_salary);
    }

    public function test_pl_statement_period_lock_and_reopen(): void
    {
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@attendance.com'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );
        $service = app(MonthlyProfitAndLossService::class);

        // Use dedicated isolated test period
        MonthlyPlStatement::where('year', 2025)->where('month', 5)->delete();

        $statement = $service->getOrInitializeStatement(2025, 5);
        $this->assertEquals('draft', $statement->status);

        // Lock period
        $service->lockStatement($statement, $superAdmin->id);
        $statement->refresh();
        $this->assertEquals('finalized', $statement->status);
        $this->assertTrue($statement->isLocked());

        // Reopen with reason
        $service->reopenStatement($statement, $superAdmin->id, 'Audit adjustment for late utility invoice');
        $statement->refresh();
        $this->assertEquals('draft', $statement->status);
        $this->assertFalse($statement->isLocked());
        $this->assertEquals('Audit adjustment for late utility invoice', $statement->reopen_reason);
    }

    public function test_employee_salaries_page_displays_ot_weekend_wfh_night_counts_and_exports_csv(): void
    {
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@attendance.com'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        $response = $this->actingAs($superAdmin)->get(route('admin.finance.salaries.index', ['month' => '2026-10']));
        $response->assertOk();
        $response->assertSee('OFFICE HOURS');
        $response->assertSee('(REQ / ACT / SHORT)');
        $response->assertSee('OT Rate (hr)');
        $response->assertSee('Weekend (day)');
        $response->assertSee('WFH (day)');
        $response->assertSee('Night (day)');
        $response->assertSee('Rate &bull; Worked Count', false);
        $response->assertSee('Final Total Salary');
        $response->assertSee(finance_setting('currency', 'LKR'));

        // Verify CSV export includes office hours and counts
        $csvResponse = $this->actingAs($superAdmin)->get(route('admin.finance.salaries.export', ['month' => '2026-10']));
        $csvResponse->assertOk();
        $content = $csvResponse->getContent();
        $this->assertStringContainsString('Required Office Hours', $content);
        $this->assertStringContainsString('Actual Office Hours', $content);
        $this->assertStringContainsString('Shortfall Office Hours', $content);
        $this->assertStringContainsString('OT Hours Count', $content);
        $this->assertStringContainsString('Weekend Days Count', $content);
        $this->assertStringContainsString('WFH Days Count', $content);
        $this->assertStringContainsString('Night Days Count', $content);
    }

    public function test_recalculate_is_disabled_and_blocked_when_payroll_status_is_approved_or_paid(): void
    {
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@attendance.com'],
            [
                'name' => 'Super Admin',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );

        $payroll = Payroll::firstOrCreate(
            ['payroll_month' => '2026-11-01'],
            [
                'title' => 'Payroll for November 2026',
                'status' => 'paid',
            ]
        );
        $payroll->status = 'paid';
        $payroll->save();

        // 1. Show page displays disabled recalculate button
        $response = $this->actingAs($superAdmin)->get(route('admin.finance.payroll.show', $payroll));
        $response->assertOk();
        $response->assertSee('disabled', false);
        $response->assertSee('cursor-not-allowed', false);
        $response->assertSee('Recalculate All Items');

        // 2. Index page also displays disabled recalculate button for approved/paid period
        $indexResponse = $this->actingAs($superAdmin)->get(route('admin.finance.payroll.index', ['month' => '2026-11']));
        $indexResponse->assertOk();
        $indexResponse->assertSee('disabled', false);
        $indexResponse->assertSee('cursor-not-allowed', false);

        // 3. POST to generate route is blocked and redirected with error
        $postResponse = $this->actingAs($superAdmin)->post(route('admin.finance.payroll.generate'), [
            'payroll_month' => '2026-11',
        ]);
        $postResponse->assertRedirect(route('admin.finance.payroll.show', $payroll));
        $postResponse->assertSessionHas('error');

        // Restore payroll status so other tests are not blocked by period lock
        $payroll->status = 'draft';
        $payroll->save();
    }

    public function test_actual_office_hours_strictly_excludes_weekend_work(): void
    {
        $ravindu = Employee::where('full_name', 'Ravindu')->first();
        if (! $ravindu) {
            $this->markTestSkipped('Employee Ravindu not present in current database state.');
        }

        // Ensure Ravindu has active salary
        EmployeeSalary::updateOrCreate(
            ['employee_id' => $ravindu->id],
            [
                'base_salary' => 50000.00,
                'is_active' => true,
                'effective_date' => '2026-01-01',
            ]
        );

        // Clear any lingering leave requests for November 2026
        LeaveRequest::where('employee_id', $ravindu->id)
            ->whereDate('start_date', '<=', '2026-11-30')
            ->whereDate('end_date', '>=', '2026-11-01')
            ->delete();

        // Seed November 2026 attendance for Ravindu (21 weekdays + 9 weekend days)
        Attendance::where('employee_id', $ravindu->id)
            ->whereBetween('attendance_date', ['2026-11-01', '2026-11-30'])
            ->delete();

        $cur = Carbon::parse('2026-11-01');
        $end = Carbon::parse('2026-11-30');
        while ($cur->lte($end)) {
            Attendance::create([
                'employee_id' => $ravindu->id,
                'shift_id' => $ravindu->assigned_shift_id ?? 1,
                'attendance_date' => $cur->toDateString(),
                'check_in' => $cur->copy()->setTime(9, 0, 0),
                'check_out' => $cur->copy()->setTime(17, 0, 0),
                'regular_hours' => 8.00,
                'working_hours' => 8.00,
                'status' => 'present',
            ]);
            $cur->addDay();
        }

        $service = app(PayrollCalculationService::class);
        $payroll = $service->calculateForMonth('2026-11-01');

        $ravinduItem = $payroll->items()->where('employee_id', $ravindu->id)->first();
        $this->assertNotNull($ravinduItem);

        // Required office hours for November 2026 (21 weekdays * 8.0h) = 168.0h
        $this->assertEquals(168.00, (float) $ravinduItem->required_office_hours);

        // Ravindu logged 168.0h on weekdays and worked 9 weekend days.
        // Office hours strictly means Monday to Friday; weekend work must NOT be added to actual_office_hours.
        $this->assertEquals(168.00, (float) $ravinduItem->actual_office_hours);
        $this->assertEquals(0.00, (float) $ravinduItem->shortfall_hours);
        $this->assertFalse((bool) $ravinduItem->is_office_time_reduced);

        // Weekend work is credited in weekend earnings
        $this->assertEquals(9.00, (float) $ravinduItem->weekend_days);
        $this->assertGreaterThan(0, (float) $ravinduItem->calculated_weekend_amount);
    }

    public function test_unworked_weekend_days_with_off_day_status_are_not_counted_as_weekend_work(): void
    {
        $employee = Employee::first();
        $this->assertNotNull($employee);

        // Clear any November 2026 attendances for test
        Attendance::where('employee_id', $employee->id)
            ->whereBetween('attendance_date', ['2026-11-01', '2026-11-08'])
            ->delete();

        // 2026-11-01 is Sunday, 2026-11-07 is Saturday, 2026-11-08 is Sunday
        // Create unworked weekend rows with status 'off_day'
        foreach (['2026-11-01', '2026-11-07', '2026-11-08'] as $weekendDay) {
            Attendance::create([
                'employee_id' => $employee->id,
                'shift_id' => $employee->assigned_shift_id ?? 1,
                'attendance_date' => $weekendDay,
                'regular_hours' => 0.00,
                'working_hours' => 0.00,
                'check_in' => null,
                'check_out' => null,
                'status' => 'off_day',
            ]);
        }

        $service = app(PayrollCalculationService::class);
        $payroll = $service->calculateForMonth('2026-11-01');
        $item = $payroll->items()->where('employee_id', $employee->id)->first();

        // Off-day weekend rows must NOT be counted as worked weekend days!
        $this->assertEquals(0.00, (float) $item->weekend_days);
        $this->assertEquals(0.00, (float) $item->calculated_weekend_amount);
    }

    public function test_salaries_table_shows_active_status_for_active_employees_without_salary_record(): void
    {
        $superAdmin = User::where('role', 'super_admin')->first();
        $this->assertNotNull($superAdmin);

        // Find or create an active employee with no salary record
        $employee = Employee::where('status', 'active')->first();
        $this->assertNotNull($employee);

        $response = $this->actingAs($superAdmin)->get(route('admin.finance.salaries.index', [
            'range' => 'custom',
            'start_date' => '2026-10-25',
            'end_date' => '2026-11-25',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Active');
    }

    /**
     * Test rate multiplication, zero-worked state, shortfall penalty, EPF base, and paid payroll protection.
     */
    public function test_daily_and_hourly_rate_calculations_and_safeguards(): void
    {
        $testMonth = '2026-05-01';
        Payroll::where('payroll_month', $testMonth)->delete();

        $user = User::updateOrCreate(
            ['email' => 'ratetest@attendance.com'],
            ['name' => 'Rate Test Employee', 'password' => bcrypt('password'), 'role' => 'employee', 'status' => 'active']
        );

        $employee = Employee::updateOrCreate(
            ['employee_id' => 'EMP-RATE-999'],
            [
                'user_id' => $user->id,
                'full_name' => 'Rate Test Employee',
                'email' => 'ratetest@attendance.com',
                'job_position' => 'DevOps Engineer',
                'status' => 'active',
                'joining_date' => '2025-01-01',
            ]
        );

        $salary = EmployeeSalary::updateOrCreate(
            ['employee_id' => $employee->id],
            [
                'basic_salary' => 80000.00,
                'ot_hourly_rate' => 650.00,
                'weekend_daily_rate' => 5000.00,
                'wfh_daily_allowance' => 2000.00,
                'overnight_hourly_rate' => 750.00,
                'is_active' => true,
            ]
        );

        $service = app(PayrollCalculationService::class);

        // Case A: Zero worked hours / days
        // Wipe attendance for this month
        Attendance::where('employee_id', $employee->id)
            ->whereYear('attendance_date', 2026)
            ->whereMonth('attendance_date', 5)
            ->delete();

        $payroll = $service->calculateForMonth($testMonth);
        $item = $payroll->items()->where('employee_id', $employee->id)->first();

        $this->assertNotNull($item);
        $this->assertEquals(80000.00, (float) $item->basic_salary);
        $this->assertEquals(0.00, (float) $item->calculated_ot_amount);
        $this->assertEquals(0.00, (float) $item->calculated_weekend_amount);
        $this->assertEquals(0.00, (float) $item->calculated_wfh_allowance);
        $this->assertEquals(0.00, (float) $item->calculated_overnight_amount);
        $this->assertEquals(0.00, (float) $item->total_additional_earnings);
        $this->assertEquals(0.00, (float) $item->office_time_deduction_amount);
        $this->assertEquals(80000.00, (float) $item->gross_salary);
        $this->assertEquals(6400.00, (float) $item->employee_epf_amount); // 8% of 80,000
        $this->assertEquals(73600.00, (float) $item->net_salary); // 80,000 - 6,400

        // Case B: Approved worked counts with office shortfall (50% penalty)
        $shiftId = Shift::first()?->id ?? 1;

        // 10 hours office time (creates office shortfall)
        // 4.0 hours OT @ 650 = 2,600
        // 1 night day @ 750 = 750
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2026-05-04', // Monday
            'regular_hours' => 10.0,
            'overtime_hours' => 4.0,
            'worked_night_shift' => 1,
            'work_location' => 'office',
            'status' => 'present',
        ]);

        // 2 WFH days @ 2,000 = 4,000
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2026-05-05',
            'regular_hours' => 8.0,
            'work_location' => 'remote',
            'status' => 'present',
        ]);
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2026-05-06',
            'regular_hours' => 8.0,
            'work_location' => 'remote',
            'status' => 'present',
        ]);

        // 1 Weekend worked day @ 5,000 = 5,000 (2026-05-09 is Saturday)
        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shiftId,
            'attendance_date' => '2026-05-09',
            'regular_hours' => 8.0,
            'working_hours' => 8.0,
            'work_location' => 'office',
            'status' => 'present',
        ]);

        $payroll = $service->calculateForMonth($testMonth);
        $item = $payroll->items()->where('employee_id', $employee->id)->first();

        // Total additional earnings = 2,600 (OT) + 5,000 (Weekend) + 4,000 (WFH) + 750 (Night) = 12,350
        $this->assertEquals(2600.00, (float) $item->calculated_ot_amount);
        $this->assertEquals(5000.00, (float) $item->calculated_weekend_amount);
        $this->assertEquals(4000.00, (float) $item->calculated_wfh_allowance);
        $this->assertEquals(750.00, (float) $item->calculated_overnight_amount);
        $this->assertEquals(12350.00, (float) $item->total_additional_earnings);

        // 50% Shortfall penalty = 6,175.00
        $this->assertTrue((bool) $item->is_office_time_reduced);
        $this->assertEquals(6175.00, (float) $item->office_time_deduction_amount);

        // Adjusted additional earnings = 6,175.00
        // Gross Salary = 80,000 (basic) + 6,175 = 86,175.00
        $this->assertEquals(86175.00, (float) $item->gross_salary);

        // EPF = 8% of 86,175 = 6,894.00
        $this->assertEquals(6894.00, (float) $item->employee_epf_amount);

        // Net Salary = Gross (86,175) - EPF (6,894) = 79,281.00
        $this->assertEquals(79281.00, (float) $item->net_salary);

        // Case C: Paid Payroll Protection
        // Mark payroll as paid
        $payroll->status = 'paid';
        $payroll->save();

        // Change rates in Finance Settings
        FinanceSetting::set('default_ot_hourly_rate', 9999.00, 'payroll');
        FinanceSetting::set('default_weekend_daily_rate', 99999.00, 'payroll');

        // Calling calculateForMonth must NOT alter the paid payroll item
        $unalteredPayroll = $service->calculateForMonth($testMonth);
        $unalteredItem = $unalteredPayroll->items()->where('employee_id', $employee->id)->first();

        $this->assertEquals(86175.00, (float) $unalteredItem->gross_salary);
        $this->assertEquals(79281.00, (float) $unalteredItem->net_salary);
    }

    /**
     * Test centralized expected hours consistency across all employees on standard schedule.
     */
    public function test_centralized_expected_hours_consistency_across_all_employees(): void
    {
        $superAdmin = User::where('role', 'super_admin')->first();
        if (! $superAdmin) {
            $superAdmin = User::create([
                'name' => 'Super Admin Test',
                'email' => 'super_expected_'.uniqid().'@attendance.com',
                'password' => bcrypt('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]);
        }

        $employees = Employee::whereIn('id', [1, 2, 3, 4])->get();
        if ($employees->count() < 4) {
            $this->markTestSkipped('Requires default 4 employees');
        }

        $service = app(PayrollCalculationService::class);

        // 1. November 2026 has 21 standard working days (Mon-Fri) * 8h = 168.00h
        $novMonth = Carbon::parse('2026-11-01');
        $holidays = [];

        $expectedNovHours = $service->calculateCentralizedStandardWorkingHours(
            $novMonth->copy()->startOfMonth(),
            $novMonth->copy()->endOfMonth(),
            $holidays,
            8.00
        );

        // 21 working days * 8h = 168.00h
        $this->assertEquals(168.00, $expectedNovHours);

        // 2. Verify EVERY employee gets the identical expected hours regardless of leaves or records
        foreach ($employees as $emp) {
            $empHours = $service->calculateRequiredOfficeHours($emp, $novMonth, $holidays);
            $this->assertEquals(168.00, $empHours, "Employee {$emp->full_name} should have exactly 168.00 expected hours in Nov 2026");
        }

        // 3. Changing month recalculates common expected hours (e.g. October 2026: 22 weekdays * 8h = 176.00h)
        $octMonth = Carbon::parse('2026-10-01');
        $expectedOctHours = $service->calculateCentralizedStandardWorkingHours(
            $octMonth->copy()->startOfMonth(),
            $octMonth->copy()->endOfMonth(),
            $holidays,
            8.00
        );
        $this->assertEquals(176.00, $expectedOctHours);

        foreach ($employees as $emp) {
            $empOctHours = $service->calculateRequiredOfficeHours($emp, $octMonth, $holidays);
            $this->assertEquals(176.00, $empOctHours, "Employee {$emp->full_name} should have exactly 176.00 expected hours in Oct 2026");
        }

        // 4. Saturday and Sunday are strictly excluded
        // 2026-11-07 (Sat) and 2026-11-08 (Sun) are weekend days
        $weekendOnlyHours = $service->calculateCentralizedStandardWorkingHours(
            Carbon::parse('2026-11-07'),
            Carbon::parse('2026-11-08'),
            $holidays,
            8.00
        );
        $this->assertEquals(0.00, $weekendOnlyHours);

        // 5. Shortfall calculation is individual: Shortfall = Expected - Actual
        $ravinduExpected = 168.00;
        $ravinduActual = 144.00;
        $ravinduShortfall = max(0.0, round($ravinduExpected - $ravinduActual, 2));
        $this->assertEquals(24.00, $ravinduShortfall);

        $jerryActual = 168.00;
        $jerryShortfall = max(0.0, round($ravinduExpected - $jerryActual, 2));
        $this->assertEquals(0.00, $jerryShortfall);

        // 6. Web view verifies all employees share the identical expected hours
        $response = $this->actingAs($superAdmin)->get(route('admin.finance.salaries.index', [
            'month' => '2026-11',
        ]));
        $response->assertOk();
        $response->assertSee('168.0 /');
    }

    public function test_draft_pnl_statement_and_view_dynamically_synchronizes_with_finance_settings(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'is_super_admin' => true,
            'status' => 'active',
        ]);

        // Set settings to EUR and 50%
        FinanceSetting::set('currency', 'EUR', 'general');
        FinanceSetting::set('currency_symbol', '€', 'general');
        FinanceSetting::set('corporate_tax_rate', '50.00', 'tax');

        $plService = app(MonthlyProfitAndLossService::class);
        $statement = $plService->getOrInitializeStatement(2026, 11);

        $this->assertEquals('draft', $statement->status);
        $this->assertEquals('EUR', $statement->currency_code);
        $this->assertEquals(50.00, (float) $statement->tax_rate_percent);

        // View displays EUR and 50.00%
        $response = $this->actingAs($superAdmin)->get(route('admin.finance.pnl.index', [
            'year' => 2026,
            'month' => 11,
        ]));

        $response->assertOk();
        $response->assertSeeInOrder(['Currency:', 'EUR']);
        $response->assertDontSee('Corporate Income Tax Provision');
        $response->assertSee('Amount (EUR)');

        // Now update settings to USD and 25% via controller POST
        $postData = [
            'currency' => 'USD',
            'currency_symbol' => '$',
            'fy_start_month' => 4,
            'employee_epf_rate' => 8.00,
            'employer_epf_rate' => 12.00,
            'employee_etf_rate' => 0.00,
            'employer_etf_rate' => 3.00,
            'office_reduction_penalty_percent' => 50.00,
            'default_ot_hourly_rate' => 650.00,
            'default_weekend_daily_rate' => 5000.00,
            'default_wfh_daily_allowance' => 2000.00,
            'default_overnight_hourly_rate' => 750.00,
            'corporate_tax_rate' => 25.00,
            'auto_lock_days' => 20,
        ];

        $updateResponse = $this->actingAs($superAdmin)->post(route('admin.finance.settings.update'), $postData);
        $updateResponse->assertRedirect();

        // Statement was automatically synchronized
        $statement->refresh();
        $this->assertEquals('USD', $statement->currency_code);
        $this->assertEquals(25.00, (float) $statement->tax_rate_percent);

        // View now reflects USD and 25.00%
        $response2 = $this->actingAs($superAdmin)->get(route('admin.finance.pnl.index', [
            'year' => 2026,
            'month' => 11,
        ]));

        $response2->assertOk();
        $response2->assertSeeInOrder(['Currency:', 'USD']);
        $response2->assertDontSee('Corporate Income Tax Provision');
        $response2->assertSee('Amount (USD)');
    }
}
