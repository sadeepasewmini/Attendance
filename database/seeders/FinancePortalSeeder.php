<?php

namespace Database\Seeders;

use App\Models\ChartOfAccount;
use App\Models\Employee;
use App\Models\EmployeeSalaryStructure;
use App\Models\FinanceTransaction;
use App\Models\PayrollPeriod;
use App\Models\ProfitLossStatement;
use App\Models\TaxRule;
use App\Models\User;
use App\Services\PayrollCalculationService;
use App\Services\TaxCalculationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class FinancePortalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::first();
        $adminId = $admin ? $admin->id : 1;

        // 1. Seed Chart of Accounts
        $accounts = [
            // Assets (1000s)
            ['code' => '1010', 'name' => 'Commercial Bank Operating Account', 'type' => 'asset', 'description' => 'Primary operational bank account'],
            ['code' => '1020', 'name' => 'Petty Cash Float', 'type' => 'asset', 'description' => 'Office cash on hand'],
            ['code' => '1100', 'name' => 'Accounts Receivable', 'type' => 'asset', 'description' => 'Trade receivables from clients'],
            ['code' => '1500', 'name' => 'Computer & Office Equipment', 'type' => 'asset', 'description' => 'Laptops, workstations and monitors'],

            // Liabilities (2000s)
            ['code' => '2010', 'name' => 'Accounts Payable', 'type' => 'liability', 'description' => 'Vendor bills and supplier dues'],
            ['code' => '2100', 'name' => 'Accrued Payroll & Salaries', 'type' => 'liability', 'description' => 'Monthly salaries payable to employees'],
            ['code' => '2200', 'name' => 'Inland Revenue APIT Payable', 'type' => 'liability', 'description' => 'Employee income tax deducted at source'],
            ['code' => '2210', 'name' => 'VAT Payable to IRD', 'type' => 'liability', 'description' => 'Value Added Tax collected from sales'],
            ['code' => '2220', 'name' => 'Company Income Tax Payable', 'type' => 'liability', 'description' => 'Corporate income tax liability'],

            // Equity (3000s)
            ['code' => '3010', 'name' => 'Stated Share Capital', 'type' => 'equity', 'description' => 'Issued and paid-up capital'],
            ['code' => '3020', 'name' => 'Retained Earnings', 'type' => 'equity', 'description' => 'Accumulated business profits'],

            // Revenue (4000s)
            ['code' => '4010', 'name' => 'Software & Web Development Services', 'type' => 'revenue', 'description' => 'Custom software engineering and application contracts'],
            ['code' => '4020', 'name' => 'Client Project Retainers', 'type' => 'revenue', 'description' => 'Monthly dedicated team retainers'],
            ['code' => '4030', 'name' => 'Cloud & Infrastructure Services', 'type' => 'revenue', 'description' => 'DevOps, cloud hosting and platform management'],
            ['code' => '4090', 'name' => 'Other Operating Income', 'type' => 'revenue', 'description' => 'Incidental technical advisory fees'],

            // Cost of Sales (5000s)
            ['code' => '5010', 'name' => 'Direct Developer Project Subcontracting', 'type' => 'cost_of_sales', 'description' => 'Specialized third-party developer costs'],
            ['code' => '5020', 'name' => 'Direct Cloud Hosting & API Usage', 'type' => 'cost_of_sales', 'description' => 'AWS, GCP and AI API costs tied to deliverable projects'],

            // Operating Expenses (6000s)
            ['code' => '6010', 'name' => 'Employee Salaries & Wages', 'type' => 'expense', 'description' => 'Regular employee monthly salaries'],
            ['code' => '6020', 'name' => 'Overtime & Night Work Payments', 'type' => 'expense', 'description' => 'Attendance-based overtime and night payments'],
            ['code' => '6030', 'name' => 'Office Rent & Workspace Lease', 'type' => 'expense', 'description' => 'Kandy headquarters office lease'],
            ['code' => '6040', 'name' => 'Electricity, Water & Utilities', 'type' => 'expense', 'description' => 'Power and building services'],
            ['code' => '6050', 'name' => 'Internet & Dedicated Fiber Connectivity', 'type' => 'expense', 'description' => 'Commercial high-speed broadband'],
            ['code' => '6060', 'name' => 'Software Licenses & SaaS Subscriptions', 'type' => 'expense', 'description' => 'Slack, GitHub, JetBrains, Figma, Google Workspace'],
            ['code' => '6070', 'name' => 'Transport & Traveling Allowances', 'type' => 'expense', 'description' => 'Work-related transit and employee travel'],
            ['code' => '6080', 'name' => 'Legal, Audit & Professional Services', 'type' => 'expense', 'description' => 'Company secretarial and accounting fees'],
            ['code' => '6090', 'name' => 'Staff Welfare, Tea & Refreshments', 'type' => 'expense', 'description' => 'Office cafeteria and team refreshments'],

            // Finance Expenses (7000s)
            ['code' => '7010', 'name' => 'Bank Charges & Commission', 'type' => 'expense', 'description' => 'Bank maintenance, telegraphic transfers and card fees'],
        ];

        foreach ($accounts as $acc) {
            ChartOfAccount::firstOrCreate(['code' => $acc['code']], $acc);
        }

        // 2. Seed Sri Lankan IRD Tax Rules
        TaxRule::firstOrCreate(
            ['tax_type' => 'employee_apit', 'tax_year' => '2026/2027'],
            [
                'title' => 'Sri Lanka Inland Revenue APIT (Advance Personal Income Tax)',
                'effective_from' => '2026-04-01',
                'standard_rate_percent' => 0.00,
                'rules_data' => [
                    'monthly_threshold' => 100000.00,
                    'slabs' => TaxCalculationService::DEFAULT_APIT_SLABS,
                ],
                'description' => 'Official progressive personal income tax brackets for Sri Lankan employees (Tax-free up to LKR 100,000, 6% to 36% progressive slabs).',
                'is_active' => true,
                'created_by' => $adminId,
            ]
        );

        TaxRule::firstOrCreate(
            ['tax_type' => 'company_income_tax', 'tax_year' => '2026/2027'],
            [
                'title' => 'Sri Lanka Corporate Income Tax (Standard Rate)',
                'effective_from' => '2026-04-01',
                'standard_rate_percent' => 30.00,
                'rules_data' => [
                    'standard_rate' => 30.00,
                ],
                'description' => 'Standard corporate income tax rate under Sri Lanka Inland Revenue Act.',
                'is_active' => true,
                'created_by' => $adminId,
            ]
        );

        TaxRule::firstOrCreate(
            ['tax_type' => 'vat', 'tax_year' => '2026/2027'],
            [
                'title' => 'Value Added Tax (VAT 18%)',
                'effective_from' => '2024-01-01',
                'standard_rate_percent' => 18.00,
                'rules_data' => [
                    'standard_rate' => 18.00,
                ],
                'description' => 'National Value Added Tax standard rate applicable on taxable supply of services.',
                'is_active' => true,
                'created_by' => $adminId,
            ]
        );

        // 3. Seed Realistic Employee Salary Structures
        $employees = Employee::where('status', 'active')->get();
        $salaryLevels = [
            'Fullstack Dev' => ['basic' => 185000.00, 'transport' => 15000.00, 'meal' => 10000.00],
            'Web Dev' => ['basic' => 135000.00, 'transport' => 12000.00, 'meal' => 8000.00],
            'Software Engineer' => ['basic' => 165000.00, 'transport' => 15000.00, 'meal' => 10000.00],
            'Operations Officer' => ['basic' => 125000.00, 'transport' => 10000.00, 'meal' => 8000.00],
            'Developer' => ['basic' => 140000.00, 'transport' => 12000.00, 'meal' => 8000.00],
            'default' => ['basic' => 120000.00, 'transport' => 10000.00, 'meal' => 8000.00],
        ];

        foreach ($employees as $emp) {
            $matchedLevel = $salaryLevels[$emp->job_position] ?? $salaryLevels['default'];

            EmployeeSalaryStructure::firstOrCreate(
                ['employee_id' => $emp->id],
                [
                    'currency' => 'LKR',
                    'basic_salary' => $matchedLevel['basic'],
                    'fixed_allowances' => 0.00,
                    'transport_allowance' => $matchedLevel['transport'],
                    'meal_allowance' => $matchedLevel['meal'],
                    'accommodation_allowance' => 0.00,
                    'hourly_rate' => round($matchedLevel['basic'] / 200, 2),
                    'ot_rate_multiplier' => 1.50,
                    'night_daily_rate' => 1500.00,
                    'payment_method' => 'bank_transfer',
                    'bank_name' => 'Commercial Bank of Ceylon',
                    'bank_account_number' => '800'.rand(1000000, 9999999),
                    'bank_branch' => 'Kandy City Branch',
                    'effective_date' => Carbon::now()->startOfYear()->toDateString(),
                    'status' => 'active',
                    'created_by' => $adminId,
                ]
            );
        }

        // 4. Seed Current and Previous Month Payroll Periods
        $currentMonth = Carbon::now()->format('Y-m');
        $previousMonth = Carbon::now()->subMonth()->format('Y-m');

        $periodCurrent = PayrollPeriod::firstOrCreate(
            ['year_month' => $currentMonth],
            [
                'name' => Carbon::now()->format('F Y').' Payroll',
                'start_date' => Carbon::now()->startOfMonth()->toDateString(),
                'end_date' => Carbon::now()->endOfMonth()->toDateString(),
                'status' => 'draft',
                'calculated_by' => $adminId,
            ]
        );

        $periodPrev = PayrollPeriod::firstOrCreate(
            ['year_month' => $previousMonth],
            [
                'name' => Carbon::now()->subMonth()->format('F Y').' Payroll',
                'start_date' => Carbon::now()->subMonth()->startOfMonth()->toDateString(),
                'end_date' => Carbon::now()->subMonth()->endOfMonth()->toDateString(),
                'status' => 'approved',
                'calculated_at' => Carbon::now()->subMonth()->endOfMonth(),
                'calculated_by' => $adminId,
                'submitted_at' => Carbon::now()->subMonth()->endOfMonth(),
                'submitted_by' => $adminId,
                'approved_at' => Carbon::now()->subMonth()->endOfMonth()->addDay(),
                'approved_by' => $adminId,
            ]
        );

        // Process payroll calculations
        PayrollCalculationService::processPeriodPayroll($periodPrev, $adminId);
        PayrollCalculationService::processPeriodPayroll($periodCurrent, $adminId);

        // 5. Seed Real Profit & Loss Statement for Previous & Current Month
        $pnl = ProfitLossStatement::firstOrCreate(
            ['reporting_month' => $previousMonth],
            [
                'statement_title' => 'Statement of Profit or Loss and Comprehensive Income',
                'company_name' => 'INSCRIPT (PRIVATE) LIMITED',
                'financial_year' => '2026/2027',
                'period_start' => Carbon::now()->subMonth()->startOfMonth()->toDateString(),
                'period_end' => Carbon::now()->subMonth()->endOfMonth()->toDateString(),
                'statement_date' => Carbon::now()->subMonth()->endOfMonth()->toDateString(),
                'status' => 'approved',
                'prepared_by' => $adminId,
                'approved_by' => $adminId,
                'approved_at' => Carbon::now()->subMonth()->endOfMonth(),
                'income_tax_expense' => 450000.00,
            ]
        );

        // Items for P&L
        if ($pnl->items()->count() === 0) {
            $pnlItems = [
                // Revenue
                ['section' => 'revenue', 'category' => 'Web Development Services', 'description' => 'Enterprise Custom Web Applications & API Retainers', 'amount' => 4850000.00, 'sort_order' => 1],
                ['section' => 'revenue', 'category' => 'Software Support', 'description' => 'Annual SLA & Cloud Maintenance Contracts', 'amount' => 1250000.00, 'sort_order' => 2],
                ['section' => 'revenue', 'category' => 'Consulting', 'description' => 'Technical Architecture Consulting', 'amount' => 650000.00, 'sort_order' => 3],

                // Cost of Sales
                ['section' => 'cost_of_sales', 'category' => 'Direct Cloud Hosting', 'description' => 'Dedicated AWS & High-Memory Cloud Infrastructure', 'amount' => 420000.00, 'sort_order' => 4],
                ['section' => 'cost_of_sales', 'category' => 'Direct Subcontracting', 'description' => 'Third-Party Security Audits & Code Reviews', 'amount' => 280000.00, 'sort_order' => 5],

                // Operating Expenses
                ['section' => 'operating_expense', 'category' => 'Employee Salaries', 'description' => 'Engineering & Operations Workforce Salaries', 'amount' => 2450000.00, 'sort_order' => 6],
                ['section' => 'operating_expense', 'category' => 'Office Rent', 'description' => 'Kandy Headquarters Office Facility Lease', 'amount' => 350000.00, 'sort_order' => 7],
                ['section' => 'operating_expense', 'category' => 'Utilities & Power', 'description' => 'Electricity & Water Services', 'amount' => 110000.00, 'sort_order' => 8],
                ['section' => 'operating_expense', 'category' => 'Internet Connectivity', 'description' => 'Dual Redundant Commercial Optical Fiber', 'amount' => 85000.00, 'sort_order' => 9],
                ['section' => 'operating_expense', 'category' => 'Software Subscriptions', 'description' => 'GitHub Enterprise, Google Workspace, Slack, Jira', 'amount' => 140000.00, 'sort_order' => 10],
                ['section' => 'operating_expense', 'category' => 'Administration & Welfare', 'description' => 'Office Consumables, Refreshments and Team Welfare', 'amount' => 95000.00, 'sort_order' => 11],

                // Finance Expenses
                ['section' => 'finance_expense', 'category' => 'Bank Charges', 'description' => 'Commercial Bank Commission & Transfer Charges', 'amount' => 28000.00, 'sort_order' => 12],
            ];

            foreach ($pnlItems as $item) {
                $pnl->items()->create($item);
            }

            $pnl->recalculateTotals();
        }

        // 6. Seed Finance Transactions (Income & Expenses)
        $txDate = Carbon::now()->subDays(10)->toDateString();
        FinanceTransaction::firstOrCreate(
            ['transaction_number' => 'TXN-2026-0001'],
            [
                'type' => 'income',
                'category' => 'Web Development Services',
                'amount' => 1850000.00,
                'transaction_date' => $txDate,
                'payment_method' => 'bank_transfer',
                'reference_number' => 'REF-CB-883920',
                'payee_payer' => 'Apex Global Logistics Ltd',
                'description' => 'Phase 2 Milestone Payment for Logistics Management System',
                'created_by' => $adminId,
            ]
        );

        FinanceTransaction::firstOrCreate(
            ['transaction_number' => 'TXN-2026-0002'],
            [
                'type' => 'expense',
                'category' => 'Cloud Hosting & Infrastructure',
                'amount' => 145000.00,
                'transaction_date' => $txDate,
                'payment_method' => 'bank_transfer',
                'reference_number' => 'INV-AWS-99201',
                'payee_payer' => 'Amazon Web Services',
                'description' => 'Monthly Production Database and EC2 Compute Cluster',
                'created_by' => $adminId,
            ]
        );
    }
}
