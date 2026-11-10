<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\ExtraWork;
use App\Models\PayrollPeriod;
use App\Models\PayrollRecord;
use App\Models\Payslip;
use App\Models\ProfitLossStatement;
use App\Models\SalaryRevision;
use App\Models\Shift;
use App\Models\User;
use App\Services\PayrollCalculationService;
use App\Services\TaxCalculationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FinancePortalTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;

    protected User $accountant;

    protected User $financeManager;

    protected User $regularStaff;

    protected User $employeeUser;

    protected Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Super Admin
        $this->admin = User::firstOrCreate(
            ['email' => 'finance_admin_test@inscript.test'],
            [
                'name' => 'Finance Admin Tester',
                'role' => 'super_admin',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );
        $this->admin->update(['role' => 'super_admin']);

        // Standard Admin (non-super)
        $this->standardAdmin = User::firstOrCreate(
            ['email' => 'standard_admin_test@inscript.test'],
            [
                'name' => 'Standard Admin Tester',
                'role' => 'admin',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );
        $this->standardAdmin->update(['role' => 'admin']);

        // 2. Accountant
        $this->accountant = User::firstOrCreate(
            ['email' => 'accountant_test@inscript.test'],
            [
                'name' => 'Accountant Tester',
                'role' => 'staff',
                'finance_role' => 'accountant',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );

        // 3. Finance Manager
        $this->financeManager = User::firstOrCreate(
            ['email' => 'finance_mgr_test@inscript.test'],
            [
                'name' => 'Finance Manager Tester',
                'role' => 'staff',
                'finance_role' => 'finance_manager',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );

        // 4. Regular Staff (No Finance Access)
        $this->regularStaff = User::firstOrCreate(
            ['email' => 'regular_staff_test@inscript.test'],
            [
                'name' => 'Regular Staff Tester',
                'role' => 'staff',
                'finance_role' => null,
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );

        // 5. Employee
        $shift = Shift::first() ?? Shift::create([
            'name' => 'Default Day Shift',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'type' => 'day',
            'status' => 'active',
        ]);

        $this->employeeUser = User::firstOrCreate(
            ['email' => 'emp_finance_test@inscript.test'],
            [
                'name' => 'Employee Finance Tester',
                'role' => 'employee',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );

        $this->employee = Employee::firstOrCreate(
            ['employee_id' => 'EMP-FIN-999'],
            [
                'user_id' => $this->employeeUser->id,
                'assigned_shift_id' => $shift->id,
                'full_name' => 'Employee Finance Tester',
                'email' => $this->employeeUser->email,
                'job_position' => 'Senior Software Engineer',
                'status' => 'active',
                'joining_date' => '2023-01-01',
            ]
        );

        // Create or update salary structure
        EmployeeSalaryStructure::updateOrCreate(
            ['employee_id' => $this->employee->id],
            [
                'basic_salary' => 180000.00,
                'fixed_allowances' => 20000.00,
                'effective_date' => '2026-01-01',
                'payment_method' => 'bank_transfer',
                'is_active' => true,
            ]
        );

        SalaryRevision::where('employee_id', $this->employee->id)->delete();
    }

    /**
     * Test Role-Based Access Control on Finance Portal: Restricted exclusively to Super Admin.
     */
    public function test_finance_role_based_access_control(): void
    {
        // Super Admin has full access
        $this->actingAs($this->admin)
            ->get(route('finance.dashboard'))
            ->assertOk()
            ->assertViewIs('finance.dashboard');

        // Standard Admin is blocked: restricted exclusively to Super Admin
        $this->actingAs($this->standardAdmin)
            ->get(route('finance.dashboard'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        // Accountant (staff) is blocked: restricted exclusively to Super Admin
        $this->actingAs($this->accountant)
            ->get(route('finance.dashboard'))
            ->assertRedirect(route('staff.dashboard'))
            ->assertSessionHas('error');

        // Finance Manager (staff) is blocked: restricted exclusively to Super Admin
        $this->actingAs($this->financeManager)
            ->get(route('finance.dashboard'))
            ->assertRedirect(route('staff.dashboard'))
            ->assertSessionHas('error');

        // Regular staff with no finance role gets redirected with error message
        $this->actingAs($this->regularStaff)
            ->get(route('finance.dashboard'))
            ->assertRedirect(route('staff.dashboard'))
            ->assertSessionHas('error');

        // Regular employee gets redirected with error message
        $this->actingAs($this->employeeUser)
            ->get(route('finance.dashboard'))
            ->assertRedirect(route('employee.dashboard'))
            ->assertSessionHas('error');
    }

    /**
     * Test Basic Salary Protection: Basic salary is never reduced and cannot be adjusted through monthly adjustments.
     */
    public function test_basic_salary_protection_policy(): void
    {
        // 1. Attempting to pass category 'basic_salary' to monthly adjustments must be rejected
        $response = $this->actingAs($this->admin)->post(route('finance.adjustments.store'), [
            'employee_id' => $this->employee->id,
            'year_month' => '2026-11',
            'type' => 'deduction',
            'category' => 'basic_salary',
            'title' => 'Malicious Base Salary Cut',
            'amount' => 50000.00,
        ]);

        $response->assertSessionHas('error');
        $this->assertDatabaseMissing('salary_adjustments', [
            'employee_id' => $this->employee->id,
            'category' => 'basic_salary',
        ]);

        // 2. Verify basic salary remains protected
        $this->employee->refresh();
        $this->assertEquals(180000.00, (float) $this->employee->salaryStructure->basic_salary);
    }

    /**
     * Test Attendance 50% Reduction Rule:
     * If the time spent at the office is reduced (actual office hours < required office hours),
     * 50% is deducted from Overtime (OT), Work-From-Home (WFH), and Overnight pay.
     * The Basic Salary remains strictly unchanged.
     */
    public function test_attendance_50_percent_ot_and_night_reduction_rule(): void
    {
        $month = '2026-10';

        // Clean any old attendance/extra work for this test employee in 2026-10
        Attendance::where('employee_id', $this->employee->id)->where('attendance_date', 'like', '2026-10%')->delete();
        ExtraWork::where('employee_id', $this->employee->id)->where('work_date', 'like', '2026-10%')->delete();

        $shift = Shift::first();

        // SCENARIO 1: Time spent at office is reduced (e.g. only 8 hours at office vs 176 hours required)
        // Employee has 10 hrs OT, 1 overnight day, and 20 hrs Work-from-Home
        Attendance::create([
            'employee_id' => $this->employee->id,
            'attendance_date' => '2026-10-05',
            'check_in' => '2026-10-05 09:00:00',
            'check_out' => '2026-10-05 21:00:00',
            'shift_id' => $shift?->id,
            'regular_hours' => 8.0,
            'overtime_hours' => 2.0,
            'night_hours' => 2.0,
            'night_days' => 1,
            'status' => 'present',
            'work_location' => 'office',
        ]);

        // Additional approved OT at office
        ExtraWork::create([
            'employee_id' => $this->employee->id,
            'work_date' => '2026-10-06',
            'work_type' => 'overtime',
            'work_location' => 'office',
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'duration_hours' => 4.0,
            'reason' => 'Critical production release support',
            'status' => 'approved',
            'actioned_by' => $this->admin->id,
            'actioned_at' => now(),
        ]);

        // Approved Work-from-Home (WFH)
        ExtraWork::create([
            'employee_id' => $this->employee->id,
            'work_date' => '2026-10-07',
            'work_type' => 'remote_work',
            'work_location' => 'remote',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'duration_hours' => 8.0,
            'reason' => 'Sprint feature development from home',
            'status' => 'approved',
            'actioned_by' => $this->admin->id,
            'actioned_at' => now(),
        ]);

        // Run calculation service
        $calc = PayrollCalculationService::calculateEmployeePayroll($this->employee, $month);

        // 1. Basic salary MUST remain strictly unchanged regardless of reduced office hours
        $this->assertEquals(180000.00, $calc['basic_salary']);

        // 2. Validate reduction applied because actual office hours (8.0) < required (176.0)
        $this->assertTrue($calc['actual_office_hours'] < $calc['required_office_hours']);
        $this->assertTrue($calc['is_office_reduced']);
        $this->assertTrue($calc['ot_night_reduction_applied']);
        $this->assertEquals(50, $calc['reduction_percent']);

        // 3. 50% deducted from Overtime
        $this->assertGreaterThan(0, $calc['ot_payment_before_adjustment']);
        $this->assertEquals(round($calc['ot_payment_before_adjustment'] * 0.5, 2), $calc['ot_adjustment_amount']);
        $this->assertEquals(round($calc['ot_payment_before_adjustment'] * 0.5, 2), $calc['ot_payment_final']);

        // 4. 50% deducted from Overnight / Night pay
        $this->assertGreaterThan(0, $calc['night_payment_before_adjustment']);
        $this->assertEquals(round($calc['night_payment_before_adjustment'] * 0.5, 2), $calc['night_adjustment_amount']);
        $this->assertEquals(round($calc['night_payment_before_adjustment'] * 0.5, 2), $calc['night_payment_final']);

        // 5. 50% deducted from Work-From-Home (WFH)
        $this->assertGreaterThan(0, $calc['remote_payment_before_adjustment']);
        $this->assertEquals(round($calc['remote_payment_before_adjustment'] * 0.5, 2), $calc['remote_adjustment_amount']);
        $this->assertEquals(round($calc['remote_payment_before_adjustment'] * 0.5, 2), $calc['remote_payment_final']);

        // 6. Basic Salary remains completely protected in Gross Salary
        $this->assertEquals(
            round($calc['basic_salary'] + $calc['allowances_total'] + $calc['ot_payment_final'] + $calc['night_payment_final'] + $calc['remote_payment_final'], 2),
            $calc['gross_salary']
        );

        // SCENARIO 2: Regular office hours threshold is MET (e.g. required is 176h, employee works 176h at office)
        // Clean and create 22 days of 8-hour office attendance
        Attendance::where('employee_id', $this->employee->id)->where('attendance_date', 'like', '2026-10%')->delete();
        for ($day = 1; $day <= 22; $day++) {
            $dateStr = sprintf('2026-10-%02d', $day);
            Attendance::create([
                'employee_id' => $this->employee->id,
                'attendance_date' => $dateStr,
                'check_in' => "{$dateStr} 09:00:00",
                'check_out' => "{$dateStr} 17:00:00",
                'shift_id' => $shift?->id,
                'regular_hours' => 8.0,
                'overtime_hours' => 0.0,
                'night_hours' => 0.0,
                'status' => 'present',
                'work_location' => 'office',
            ]);
        }

        $calcFull = PayrollCalculationService::calculateEmployeePayroll($this->employee, $month);

        $this->assertEquals(180000.00, $calcFull['basic_salary']);
        $this->assertTrue($calcFull['actual_office_hours'] >= $calcFull['required_office_hours']);
        $this->assertFalse($calcFull['is_office_reduced']);
        $this->assertFalse($calcFull['ot_night_reduction_applied']);
        $this->assertEquals(0, $calcFull['reduction_percent']);
        $this->assertEquals(0.00, $calcFull['ot_adjustment_amount']);
        $this->assertEquals(0.00, $calcFull['night_adjustment_amount']);
        $this->assertEquals(0.00, $calcFull['remote_adjustment_amount']);
        $this->assertEquals($calcFull['ot_payment_before_adjustment'], $calcFull['ot_payment_final']);
        $this->assertEquals($calcFull['night_payment_before_adjustment'], $calcFull['night_payment_final']);
        $this->assertEquals($calcFull['remote_payment_before_adjustment'], $calcFull['remote_payment_final']);
    }

    /**
     * Test Authorized Basic Salary Revision Workflow.
     */
    public function test_basic_salary_revision_workflow(): void
    {
        // 1. Pending salary revision record
        $revision = SalaryRevision::create([
            'employee_id' => $this->employee->id,
            'old_basic_salary' => 180000.00,
            'new_basic_salary' => 220000.00,
            'old_fixed_allowances' => 20000.00,
            'new_fixed_allowances' => 25000.00,
            'effective_date' => '2026-12-01',
            'reason' => 'Annual Performance Promotion to Lead Architect',
            'requested_by' => $this->admin->id,
            'status' => 'pending',
        ]);

        $this->assertEquals('pending', $revision->status);
        $this->assertEquals(180000.00, (float) $revision->old_basic_salary);

        // 2. Non-admin (Accountant) cannot approve revision (blocked by Super Admin finance middleware)
        $this->actingAs($this->accountant)
            ->post(route('finance.revisions.approve', $revision->id))
            ->assertRedirect(route('staff.dashboard'))
            ->assertSessionHas('error');

        $revision->refresh();
        $this->assertEquals('pending', $revision->status);

        // 3. Super Administrator approves revision
        $this->actingAs($this->admin)
            ->post(route('finance.revisions.approve', $revision->id))
            ->assertSessionHas('success');

        $revision->refresh();
        $this->assertEquals('approved', $revision->status);
        $this->assertEquals($this->admin->id, $revision->approved_by);

        // Structure must now be updated with new basic salary
        $structure = $this->employee->salaryStructure()->first();
        $this->assertEquals(220000.00, (float) $structure->basic_salary);
        $this->assertEquals(25000.00, (float) $structure->fixed_allowances);
    }

    /**
     * Test Profit & Loss Statement manual entry and financial formulas:
     * Gross Profit = Revenue - Cost of Sales
     * Operating Profit = Gross Profit - Operating Expenses
     * Profit Before Tax = Operating Profit - Finance Costs
     * Net Profit After Tax = PBT - Tax Expense
     */
    public function test_profit_and_loss_statement_formulas(): void
    {
        $payload = [
            'statement_title' => 'Test Unit P&L Statement',
            'company_name' => 'INSCRIPT (PVT) LTD',
            'financial_year' => '2026/2027',
            'reporting_month' => '2026-09',
            'period_start' => '2026-09-01',
            'period_end' => '2026-09-30',
            'statement_date' => '2026-10-05',
            'income_tax_expense' => 300000.00,
            'notes' => 'Formula test',
            'action' => 'draft',
            'items' => [
                // Revenue: 5,000,000
                [
                    'section' => 'revenue',
                    'category' => 'Client Project Billing',
                    'description' => 'Enterprise System Development',
                    'amount' => 5000000.00,
                ],
                // Cost of Sales: 2,000,000
                [
                    'section' => 'cost_of_sales',
                    'category' => 'Direct Engineering Payroll',
                    'description' => 'Delivery Team Salaries',
                    'amount' => 2000000.00,
                ],
                // Operating Expenses: 1,000,000
                [
                    'section' => 'operating_expense',
                    'category' => 'Office Lease',
                    'description' => 'Colombo HQ Rent',
                    'amount' => 1000000.00,
                ],
                // Finance Costs: 50,000
                [
                    'section' => 'finance_expense',
                    'category' => 'Bank Charges',
                    'description' => 'SWIFT and transfer fees',
                    'amount' => 50000.00,
                ],
            ],
        ];

        $response = $this->actingAs($this->admin)->post(route('finance.profit-loss.store'), $payload);
        $response->assertSessionHas('success');

        $statement = ProfitLossStatement::where('reporting_month', '2026-09')->first();
        $this->assertNotNull($statement);

        // Verify formulas
        $this->assertEquals(5000000.00, (float) $statement->total_revenue);
        $this->assertEquals(2000000.00, (float) $statement->total_cost_of_sales);
        $this->assertEquals(3000000.00, (float) $statement->gross_profit); // 5M - 2M
        $this->assertEquals(1000000.00, (float) $statement->total_operating_expenses);
        $this->assertEquals(2000000.00, (float) $statement->operating_profit); // 3M - 1M
        $this->assertEquals(50000.00, (float) $statement->total_finance_costs);
        $this->assertEquals(1950000.00, (float) $statement->profit_before_tax); // 2M - 50K
        $this->assertEquals(1650000.00, (float) $statement->net_profit_after_tax); // 1.95M - 300K
    }

    /**
     * Test Super Admin can edit Profit & Loss for past months, including approved statements.
     */
    public function test_super_admin_can_edit_profit_loss_for_past_months(): void
    {
        // 1. Create a statement for a past month (e.g. 2025-06) that is already approved
        ProfitLossStatement::where('reporting_month', '2025-06')->delete();
        $statement = ProfitLossStatement::create([
            'statement_title' => 'Income Statement - June 2025',
            'company_name' => 'INSCRIPT (PVT) LTD',
            'financial_year' => '2025/2026',
            'reporting_month' => '2025-06',
            'period_start' => '2025-06-01',
            'period_end' => '2025-06-30',
            'statement_date' => '2025-07-05',
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $this->admin->id,
            'prepared_by' => $this->admin->id,
            'income_tax_expense' => 50000.00,
            'total_revenue' => 1000000.00,
            'total_cost_of_sales' => 400000.00,
            'gross_profit' => 600000.00,
            'total_operating_expenses' => 200000.00,
            'operating_profit' => 400000.00,
            'net_profit_after_tax' => 350000.00,
        ]);

        $statement->items()->create([
            'section' => 'revenue',
            'category' => 'Software Consulting',
            'description' => 'June Legacy Billing',
            'amount' => 1000000.00,
            'sort_order' => 1,
        ]);

        // 2. Super Admin can view edit page for the past approved statement
        $this->actingAs($this->admin)
            ->get(route('finance.profit-loss.edit', $statement->id))
            ->assertOk()
            ->assertViewIs('finance.profit_loss.edit')
            ->assertSee('2025-06');

        // 3. Super Admin updates past month P&L figures and adds an additional expense
        $updatePayload = [
            'statement_title' => 'Amended Income Statement - June 2025',
            'company_name' => 'INSCRIPT (PVT) LTD',
            'financial_year' => '2025/2026',
            'reporting_month' => '2025-06',
            'period_start' => '2025-06-01',
            'period_end' => '2025-06-30',
            'statement_date' => '2025-07-05',
            'income_tax_expense' => 60000.00,
            'notes' => 'Audited past month correction by Super Admin',
            'items' => [
                [
                    'section' => 'revenue',
                    'category' => 'Software Consulting',
                    'description' => 'Amended June Revenue',
                    'amount' => 1200000.00,
                ],
                [
                    'section' => 'operating_expense',
                    'category' => 'Cloud Hosting',
                    'description' => 'AWS Infrastructure June',
                    'amount' => 300000.00,
                ],
            ],
        ];

        $updateResponse = $this->actingAs($this->admin)->put(route('finance.profit-loss.update', $statement->id), $updatePayload);
        $updateResponse->assertSessionHas('success');

        // 4. Verify updated values and recalculation
        $statement->refresh();
        $this->assertEquals('Amended Income Statement - June 2025', $statement->statement_title);
        $this->assertEquals('2025-06', $statement->reporting_month);
        $this->assertEquals(1200000.00, (float) $statement->total_revenue);
        $this->assertEquals(300000.00, (float) $statement->total_operating_expenses);
        $this->assertEquals(900000.00, (float) $statement->operating_profit); // 1.2M - 300K
        $this->assertEquals(840000.00, (float) $statement->net_profit_after_tax); // 900K - 60K tax

        // 5. Calling create for existing past month redirects to edit directly
        $this->actingAs($this->admin)
            ->get(route('finance.profit-loss.create', ['month' => '2025-06']))
            ->assertRedirect(route('finance.profit-loss.edit', $statement->id));

        // 6. System Admin (standard admin) is strictly blocked from editing or viewing P&L
        $this->actingAs($this->standardAdmin)
            ->get(route('finance.profit-loss.edit', $statement->id))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($this->standardAdmin)
            ->get(route('finance.profit-loss.index'))
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');
    }

    /**
     * Test Sri Lankan IRD APIT Progressive Tax Calculation.
     */
    public function test_sri_lankan_apit_progressive_tax_brackets(): void
    {
        // Up to 100K is 0% tax-free
        $under100K = TaxCalculationService::calculateEmployeeApit(90000.00);
        $this->assertEquals(0.00, $under100K['tax_amount']);

        // Exactly 100K is 0%
        $exact100K = TaxCalculationService::calculateEmployeeApit(100000.00);
        $this->assertEquals(0.00, $exact100K['tax_amount']);

        // Salary of 140,000 (40,000 into 6% bracket = 2,400)
        $tax140K = TaxCalculationService::calculateEmployeeApit(140000.00);
        $this->assertEquals(2400.00, $tax140K['tax_amount']);
    }

    /**
     * Test Employee Payslip Self-Service & Privacy Isolation:
     * Employees can only view their own published payslips.
     */
    public function test_employee_payslip_isolation(): void
    {
        // 1. Create a period & published payslip for $this->employee
        $period = PayrollPeriod::firstOrCreate(
            ['year_month' => '2026-08'],
            [
                'name' => 'August 2026 Payroll',
                'start_date' => '2026-08-01',
                'end_date' => '2026-08-31',
                'scheduled_working_days' => 22,
                'status' => 'approved',
                'total_employees' => 1,
                'total_basic' => 180000.00,
                'total_gross' => 180000.00,
                'total_net' => 180000.00,
            ]
        );

        $record = PayrollRecord::firstOrCreate(
            ['payroll_period_id' => $period->id, 'employee_id' => $this->employee->id],
            [
                'basic_salary' => 180000.00,
                'gross_salary' => 180000.00,
                'net_salary' => 180000.00,
                'payment_status' => 'paid',
            ]
        );

        $ownPayslip = Payslip::updateOrCreate(
            ['payroll_record_id' => $record->id],
            [
                'employee_id' => $this->employee->id,
                'payslip_number' => 'SLIP-202608-TEST',
                'year_month' => '2026-08',
                'is_published' => true,
                'published_at' => now(),
            ]
        );

        // Employee viewing their own payslip
        $this->actingAs($this->employeeUser)
            ->get(route('employee.payslips.show', $ownPayslip->id))
            ->assertOk()
            ->assertViewIs('employee.payslips.show');

        // 2. Create another employee and their payslip
        $otherUser = User::firstOrCreate(
            ['email' => 'other_emp_test@inscript.test'],
            [
                'name' => 'Other Employee',
                'role' => 'employee',
                'password' => bcrypt('password'),
                'status' => 'active',
            ]
        );

        $otherEmp = Employee::firstOrCreate(
            ['employee_id' => 'EMP-OTHER-001'],
            [
                'user_id' => $otherUser->id,
                'assigned_shift_id' => $this->employee->assigned_shift_id,
                'full_name' => 'Other Employee',
                'email' => $otherUser->email,
                'job_position' => 'DevOps Engineer',
                'status' => 'active',
                'joining_date' => '2023-01-01',
            ]
        );

        $otherRecord = PayrollRecord::updateOrCreate(
            ['payroll_period_id' => $period->id, 'employee_id' => $otherEmp->id],
            [
                'basic_salary' => 250000.00,
                'gross_salary' => 250000.00,
                'net_salary' => 250000.00,
                'payment_status' => 'paid',
            ]
        );

        $otherPayslip = Payslip::updateOrCreate(
            ['payroll_record_id' => $otherRecord->id],
            [
                'employee_id' => $otherEmp->id,
                'payslip_number' => 'SLIP-202608-OTHER',
                'year_month' => '2026-08',
                'is_published' => true,
                'published_at' => now(),
            ]
        );

        // $this->employeeUser accessing $otherPayslip MUST BE REJECTED (403 Forbidden)
        $this->actingAs($this->employeeUser)
            ->get(route('employee.payslips.show', $otherPayslip->id))
            ->assertForbidden();

        // But Finance Admin CAN view it
        $this->actingAs($this->admin)
            ->get(route('employee.payslips.show', $otherPayslip->id))
            ->assertOk();
    }

    /**
     * Test newly fixed views: salary breakdown view, tax index view, and attendance-cost report view.
     */
    public function test_finance_reporting_and_views_render_without_errors(): void
    {
        // 1. Employee Salary show view
        $this->actingAs($this->admin)
            ->get(route('finance.salaries.show', ['id' => $this->employee->id, 'month' => '2026-11']))
            ->assertOk()
            ->assertViewIs('finance.salaries.show');

        // 2. Tax Management index view
        $this->actingAs($this->admin)
            ->get(route('finance.tax.index'))
            ->assertOk()
            ->assertViewIs('finance.tax.index');

        // 3. Attendance Cost report view
        $this->actingAs($this->admin)
            ->get(route('finance.reports.attendance-cost'))
            ->assertOk()
            ->assertViewIs('finance.reports.attendance-cost');

        // 4. Cash Flow report view
        $this->actingAs($this->admin)
            ->get(route('finance.reports.cashflow'))
            ->assertOk()
            ->assertViewIs('finance.reports.cashflow');
    }
}
