<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\Finance\EmployeeSalary;
use App\Models\Finance\FinanceCategory;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\Payroll;
use App\Models\Finance\PayrollItem;
use App\Models\Finance\SalaryAdjustment;
use App\Models\Finance\TaxConfiguration;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure Super Admin exists
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@attendance.com'],
            [
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'is_super_admin' => true,
                'status' => 'active',
            ]
        );
        $superAdmin->is_super_admin = true;
        $superAdmin->role = 'super_admin';
        $superAdmin->save();

        // 2. Default Finance Settings (EMPLOYEE EPF ONLY 8%, NO EMPLOYER EPF, NO ETF)
        $defaultSettings = [
            ['key' => 'currency', 'value' => 'LKR', 'group' => 'general', 'description' => 'Operating currency code'],
            ['key' => 'currency_symbol', 'value' => 'Rs.', 'group' => 'general', 'description' => 'Currency display symbol'],
            ['key' => 'fy_start_month', 'value' => '4', 'group' => 'general', 'description' => 'Sri Lankan FY starts in April (Month 4)'],
            ['key' => 'employee_epf_rate', 'value' => '8.00', 'group' => 'payroll', 'description' => 'Employee EPF deduction rate (8%)'],
            ['key' => 'employer_epf_rate', 'value' => '12.00', 'group' => 'payroll', 'description' => 'Employer EPF contribution rate (12%)'],
            ['key' => 'employee_etf_rate', 'value' => '0.00', 'group' => 'payroll', 'description' => 'Employee ETF deduction rate (None / 0%)'],
            ['key' => 'employer_etf_rate', 'value' => '3.00', 'group' => 'payroll', 'description' => 'Employer ETF contribution rate (3%)'],
            ['key' => 'office_reduction_penalty_percent', 'value' => '50.00', 'group' => 'payroll', 'description' => 'Office-time shortfall deduction penalty % on additional earnings'],
            ['key' => 'default_ot_hourly_rate', 'value' => '650.00', 'group' => 'payroll', 'description' => 'Default Overtime hourly rate in LKR'],
            ['key' => 'default_weekend_daily_rate', 'value' => '5000.00', 'group' => 'payroll', 'description' => 'Default Weekend daily rate in LKR'],
            ['key' => 'default_wfh_daily_allowance', 'value' => '2000.00', 'group' => 'payroll', 'description' => 'Default Work-from-Home daily allowance in LKR'],
            ['key' => 'default_overnight_hourly_rate', 'value' => '750.00', 'group' => 'payroll', 'description' => 'Default Overnight hourly rate in LKR'],
            ['key' => 'corporate_tax_rate', 'value' => '30.00', 'group' => 'tax', 'description' => 'Standard corporate income tax rate (%)'],
            ['key' => 'auto_lock_days', 'value' => '10', 'group' => 'general', 'description' => 'Days after month-end before period is eligible for auto-lock'],
        ];

        foreach ($defaultSettings as $setting) {
            FinanceSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }

        // 3. Standard Categories
        $incomeCategories = [
            ['name' => 'Web Service Income', 'code' => 'INC-WEB', 'description' => 'Core Web Development & Design Client Billings'],
            ['name' => 'Interest Received', 'code' => 'INC-INT', 'description' => 'Bank interest & investments'],
            ['name' => 'Other Income', 'code' => 'INC-OTH', 'description' => 'Miscellaneous receipts and non-operating income'],
        ];

        foreach ($incomeCategories as $cat) {
            FinanceCategory::updateOrCreate(
                ['code' => $cat['code']],
                [
                    'name' => $cat['name'],
                    'type' => 'income',
                    'is_system' => true,
                    'description' => $cat['description'],
                ]
            );
        }

        $expenseCategories = [
            ['name' => 'Salary', 'code' => 'EXP-SAL', 'description' => 'Monthly staff salaries and payroll cost'],
            ['name' => 'Rent', 'code' => 'EXP-RENT', 'description' => 'Office premises lease / rent'],
            ['name' => 'Electricity', 'code' => 'EXP-ELEC', 'description' => 'Office power & utility charges'],
            ['name' => 'Water', 'code' => 'EXP-WATER', 'description' => 'Office water supply utility'],
            ['name' => 'WIFI', 'code' => 'EXP-WIFI', 'description' => 'High-speed fiber & mobile internet services'],
            ['name' => 'Subscription', 'code' => 'EXP-SUBS', 'description' => 'Software SaaS, hosting, cloud subscriptions'],
            ['name' => 'Welfare', 'code' => 'EXP-WELF', 'description' => 'Staff tea, snacks, meals, and medical welfare'],
            ['name' => 'Marketing', 'code' => 'EXP-MKTG', 'description' => 'Digital advertising, SEO, client outreach'],
            ['name' => 'Computer equipment', 'code' => 'EXP-EQUP', 'description' => 'Monitors, workstations, peripherals'],
            ['name' => 'Depreciation', 'code' => 'EXP-DEPR', 'description' => 'Fixed assets depreciation write-off'],
            ['name' => 'Gateway Charges', 'code' => 'EXP-GATE', 'description' => 'Payment gateway fees (Stripe, PayHere, etc.)'],
            ['name' => 'Commission', 'code' => 'EXP-COMM', 'description' => 'Sales and affiliate partner commissions'],
            ['name' => 'Finance Cost', 'code' => 'EXP-FINC', 'description' => 'Loan interests and overdraft financing'],
            ['name' => 'Bank Charges', 'code' => 'EXP-BNKC', 'description' => 'Account maintenance, TT & transaction fees'],
            ['name' => 'Donation', 'code' => 'EXP-DONA', 'description' => 'CSR and community charitable contributions'],
            ['name' => 'Other', 'code' => 'EXP-OTHR', 'description' => 'Sundry operational expenses'],
        ];

        foreach ($expenseCategories as $cat) {
            FinanceCategory::updateOrCreate(
                ['code' => $cat['code']],
                [
                    'name' => $cat['name'],
                    'type' => 'expense',
                    'is_system' => true,
                    'description' => $cat['description'],
                ]
            );
        }

        // 4. Default Tax Configuration (Sri Lankan Tax Assessment Years: 1 April - 31 March)
        TaxConfiguration::updateOrCreate(
            ['tax_year' => '2025/26'],
            [
                'standard_rate_percent' => 30.00,
                'threshold_amount' => 1200000.00,
                'effective_from' => '2025-04-01',
                'is_active' => false,
                'notes' => 'Corporate income tax for Year of Assessment 2025/26 (1 April 2025 to 31 March 2026)',
            ]
        );

        TaxConfiguration::updateOrCreate(
            ['tax_year' => '2026/27'],
            [
                'standard_rate_percent' => 30.00,
                'threshold_amount' => 1200000.00,
                'effective_from' => '2026-04-01',
                'is_active' => true,
                'notes' => 'Corporate income tax for Year of Assessment 2026/27 (1 April 2026 to 31 March 2027)',
            ]
        );

        // 5. Seed Employee Salaries for existing employees
        $salaries = [
            'EMP-001' => ['basic' => 100000.00, 'ot' => 800.00, 'weekend' => 6000.00, 'wfh' => 2500.00, 'night' => 900.00, 'bank' => 'Commercial Bank', 'acc' => '8012345678', 'name' => 'R. Ravindu'],
            'EMP-002' => ['basic' => 115000.00, 'ot' => 650.00, 'weekend' => 5000.00, 'wfh' => 2000.00, 'night' => 750.00, 'bank' => 'Sampath Bank', 'acc' => '1023456789', 'name' => 'T. Tharun'],
            'EMP-003' => ['basic' => 135000.00, 'ot' => 750.00, 'weekend' => 5500.00, 'wfh' => 2200.00, 'night' => 850.00, 'bank' => 'Hatton National Bank', 'acc' => '0456789123', 'name' => 'J. Jerry'],
            'EMP-004' => ['basic' => 130000.00, 'ot' => 750.00, 'weekend' => 5500.00, 'wfh' => 2200.00, 'night' => 850.00, 'bank' => 'Commercial Bank', 'acc' => '8098765432', 'name' => 'S. Saduka'],
            'EMP-005' => ['basic' => 110000.00, 'ot' => 650.00, 'weekend' => 5000.00, 'wfh' => 2000.00, 'night' => 750.00, 'bank' => 'Nations Trust Bank', 'acc' => '0129876543', 'name' => 'S. Sadeepa'],
        ];

        foreach ($salaries as $code => $data) {
            $employee = Employee::where('employee_id', $code)->first();
            if ($employee) {
                EmployeeSalary::updateOrCreate(
                    ['employee_id' => $employee->id],
                    [
                        'basic_salary' => $data['basic'],
                        'ot_hourly_rate' => $data['ot'],
                        'weekend_daily_rate' => $data['weekend'],
                        'wfh_daily_allowance' => $data['wfh'],
                        'overnight_hourly_rate' => $data['night'],
                        'bank_name' => $data['bank'],
                        'account_number' => $data['acc'],
                        'account_name' => $data['name'],
                        'branch_name' => 'Kandy Branch',
                        'payment_method' => 'bank_transfer',
                        'is_active' => true,
                    ]
                );
            }
        }

        // 6. Seed Sample Salary Adjustments
        $sampleAdjustments = [
            // November 2026
            [
                'employee_code' => 'EMP-001',
                'month' => '2026-11-01',
                'component' => 'bonus',
                'original' => 0.00,
                'adjusted' => 25000.00,
                'difference' => 25000.00,
                'reason' => 'Quarterly High-Performer Milestone Award – Cloud Attendance Module Delivery',
            ],
            [
                'employee_code' => 'EMP-002',
                'month' => '2026-11-01',
                'component' => 'allowance',
                'original' => 0.00,
                'adjusted' => 10000.00,
                'difference' => 10000.00,
                'reason' => 'Client On-site Deployment & Travel Expense Reimbursement',
            ],
            [
                'employee_code' => 'EMP-003',
                'month' => '2026-11-01',
                'component' => 'ot',
                'original' => 0.00,
                'adjusted' => 7500.00,
                'difference' => 7500.00,
                'reason' => 'Emergency Production Server Migration (Overnight 10h Support Adjustment)',
            ],
            [
                'employee_code' => 'EMP-004',
                'month' => '2026-11-01',
                'component' => 'bonus',
                'original' => 0.00,
                'adjusted' => 15000.00,
                'difference' => 15000.00,
                'reason' => 'Sprint Completion & Zero-Defect QA Delivery Spot Reward',
            ],
            [
                'employee_code' => 'EMP-005',
                'month' => '2026-11-01',
                'component' => 'deduction',
                'original' => 0.00,
                'adjusted' => -5000.00,
                'difference' => -5000.00,
                'reason' => 'Approved Salary Advance Repayment – Installment 1 of 2',
            ],
            // October 2026
            [
                'employee_code' => 'EMP-001',
                'month' => '2026-10-01',
                'component' => 'bonus',
                'original' => 0.00,
                'adjusted' => 20000.00,
                'difference' => 20000.00,
                'reason' => 'Q3 Excellence Recognition & Key Architecture Contributor',
            ],
            [
                'employee_code' => 'EMP-002',
                'month' => '2026-10-01',
                'component' => 'allowance',
                'original' => 0.00,
                'adjusted' => 8000.00,
                'difference' => 8000.00,
                'reason' => 'Home Office Fiber Connectivity & Telecommunication Subsidy',
            ],
            [
                'employee_code' => 'EMP-003',
                'month' => '2026-10-01',
                'component' => 'bonus',
                'original' => 0.00,
                'adjusted' => 12500.00,
                'difference' => 12500.00,
                'reason' => 'Database Performance Tuning & Indexing Optimization Award',
            ],
        ];

        foreach ($sampleAdjustments as $adj) {
            $employee = Employee::where('employee_id', $adj['employee_code'])->first();
            if (! $employee) {
                continue;
            }

            $payroll = Payroll::firstOrCreate(
                ['payroll_month' => $adj['month']],
                [
                    'title' => 'Payroll for '.Carbon::parse($adj['month'])->format('F Y'),
                    'status' => 'draft',
                ]
            );

            $item = PayrollItem::firstOrCreate(
                ['payroll_id' => $payroll->id, 'employee_id' => $employee->id],
                ['payslip_number' => 'PAY-'.Carbon::parse($adj['month'])->format('Ym').'-EMP'.$employee->id]
            );

            SalaryAdjustment::updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'payroll_month' => $adj['month'],
                    'component' => $adj['component'],
                    'reason' => $adj['reason'],
                ],
                [
                    'payroll_item_id' => $item->id,
                    'original_amount' => $adj['original'],
                    'adjusted_amount' => $adj['adjusted'],
                    'difference' => $adj['difference'],
                    'adjusted_by' => $superAdmin->id,
                ]
            );
        }
    }
}
