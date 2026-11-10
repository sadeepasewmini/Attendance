<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add finance_role to users table if not exists
        if (! Schema::hasColumn('users', 'finance_role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('finance_role', ['accountant', 'finance_manager'])->nullable()->after('role')->index();
            });
        }

        // 2. Employee Salary Structures
        Schema::create('employee_salary_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('currency', 10)->default('LKR');
            $table->decimal('basic_salary', 12, 2)->default(0.00);
            $table->decimal('fixed_allowances', 12, 2)->default(0.00);
            $table->decimal('transport_allowance', 12, 2)->default(0.00);
            $table->decimal('meal_allowance', 12, 2)->default(0.00);
            $table->decimal('accommodation_allowance', 12, 2)->default(0.00);
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->decimal('ot_rate_multiplier', 4, 2)->default(1.50);
            $table->decimal('night_daily_rate', 10, 2)->default(1500.00);
            $table->enum('payment_method', ['bank_transfer', 'cash', 'cheque'])->default('bank_transfer');
            $table->string('bank_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_branch')->nullable();
            $table->date('effective_date');
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('employee_id');
        });

        // 3. Salary Revisions (Basic Salary Protection & History)
        Schema::create('salary_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->decimal('old_basic_salary', 12, 2);
            $table->decimal('new_basic_salary', 12, 2);
            $table->decimal('old_fixed_allowances', 12, 2)->default(0.00);
            $table->decimal('new_fixed_allowances', 12, 2)->default(0.00);
            $table->date('effective_date');
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending')->index();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        // 4. Payroll Periods
        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('year_month', 7)->unique(); // e.g. '2026-11'
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['draft', 'calculated', 'under_review', 'approved', 'paid', 'cancelled'])->default('draft')->index();
            $table->timestamp('calculated_at')->nullable();
            $table->foreignId('calculated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 5. Salary Adjustments (Monthly Allowances & Deductions)
        Schema::create('salary_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('payroll_period_id')->nullable()->constrained('payroll_periods')->nullOnDelete();
            $table->string('year_month', 7)->index(); // '2026-11'
            $table->enum('type', ['earning', 'deduction'])->index();
            $table->string('category', 60);
            $table->string('title');
            $table->decimal('amount', 12, 2);
            $table->text('description')->nullable();
            $table->enum('status', ['draft', 'approved', 'rejected'])->default('approved')->index();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        // 6. Payroll Records (Attendance & Monthly Salary Calculation)
        Schema::create('payroll_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_period_id')->constrained('payroll_periods')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();

            // Attendance Metrics
            $table->integer('scheduled_working_days')->default(0);
            $table->integer('present_days')->default(0);
            $table->integer('absent_days')->default(0);
            $table->decimal('approved_leave_days', 4, 1)->default(0.0);
            $table->integer('late_days')->default(0);
            $table->integer('off_days')->default(0);
            $table->integer('off_days_worked')->default(0);
            $table->decimal('required_office_hours', 6, 2)->default(0.00);
            $table->decimal('actual_office_hours', 6, 2)->default(0.00);
            $table->decimal('ot_hours', 6, 2)->default(0.00);
            $table->integer('night_work_days')->default(0);
            $table->decimal('shortage_hours', 6, 2)->default(0.00);
            $table->boolean('hours_threshold_met')->default(true);
            $table->boolean('ot_night_reduction_applied')->default(false);

            // Earnings
            $table->decimal('basic_salary', 12, 2); // Protected
            $table->decimal('allowances_total', 12, 2)->default(0.00);
            $table->decimal('ot_payment_before_adjustment', 12, 2)->default(0.00);
            $table->decimal('ot_adjustment_amount', 12, 2)->default(0.00);
            $table->decimal('ot_payment_final', 12, 2)->default(0.00);
            $table->decimal('night_payment_before_adjustment', 12, 2)->default(0.00);
            $table->decimal('night_adjustment_amount', 12, 2)->default(0.00);
            $table->decimal('night_payment_final', 12, 2)->default(0.00);
            $table->decimal('other_earnings', 12, 2)->default(0.00);
            $table->decimal('gross_salary', 12, 2);

            // Deductions
            $table->decimal('attendance_adjustments_total', 12, 2)->default(0.00);
            $table->decimal('authorized_deductions_total', 12, 2)->default(0.00);
            $table->decimal('employee_tax', 12, 2)->default(0.00);
            $table->decimal('total_deductions', 12, 2)->default(0.00);

            // Final Net
            $table->decimal('net_salary', 12, 2);
            $table->enum('payment_status', ['pending', 'processing', 'paid', 'on_hold'])->default('pending')->index();
            $table->string('payment_method', 50)->default('bank_transfer');
            $table->string('payment_reference')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['payroll_period_id', 'employee_id']);
        });

        // 7. Payroll Components (Itemized breakdown per record)
        Schema::create('payroll_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_record_id')->constrained('payroll_records')->cascadeOnDelete();
            $table->enum('type', ['earning', 'deduction']);
            $table->string('category', 60);
            $table->string('name');
            $table->decimal('amount', 12, 2);
            $table->boolean('is_taxable')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 8. Payslips
        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_record_id')->constrained('payroll_records')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('payslip_number', 50)->unique();
            $table->string('year_month', 7)->index();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('viewed_at')->nullable();
            $table->timestamps();
        });

        // 9. Chart of Accounts
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->enum('type', ['asset', 'liability', 'equity', 'revenue', 'cost_of_sales', 'expense'])->index();
            $table->foreignId('parent_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 10. Journal Entries & Lines
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->string('entry_number', 50)->unique();
            $table->date('entry_date');
            $table->string('reference')->nullable();
            $table->text('description');
            $table->enum('status', ['draft', 'posted', 'void'])->default('draft')->index();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('posted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('journal_entry_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_id')->constrained('journal_entries')->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('chart_of_accounts')->cascadeOnDelete();
            $table->enum('type', ['debit', 'credit']);
            $table->decimal('amount', 12, 2);
            $table->string('description')->nullable();
            $table->timestamps();
        });

        // 11. Finance Transactions (Income & Expenses)
        Schema::create('finance_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number', 50)->unique();
            $table->enum('type', ['income', 'expense', 'transfer'])->index();
            $table->string('category', 80)->index();
            $table->foreignId('account_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('transaction_date')->index();
            $table->string('payment_method', 50)->default('bank_transfer');
            $table->string('reference_number')->nullable();
            $table->string('payee_payer')->nullable();
            $table->text('description')->nullable();
            $table->string('receipt_attachment')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // 12. Profit & Loss Statements (Manual Entry with Auto-Totals)
        Schema::create('profit_loss_statements', function (Blueprint $table) {
            $table->id();
            $table->string('statement_title');
            $table->string('company_name')->default('INSCRIPT (PRIVATE) LIMITED');
            $table->string('financial_year', 20);
            $table->string('reporting_month', 7)->index(); // '2026-11'
            $table->date('period_start');
            $table->date('period_end');
            $table->date('statement_date');

            // Calculated Totals
            $table->decimal('total_revenue', 14, 2)->default(0.00);
            $table->decimal('total_cost_of_sales', 14, 2)->default(0.00);
            $table->decimal('gross_profit', 14, 2)->default(0.00);
            $table->decimal('total_operating_expenses', 14, 2)->default(0.00);
            $table->decimal('operating_profit', 14, 2)->default(0.00);
            $table->decimal('total_finance_costs', 14, 2)->default(0.00);
            $table->decimal('profit_before_tax', 14, 2)->default(0.00);
            $table->decimal('income_tax_expense', 14, 2)->default(0.00);
            $table->decimal('net_profit_after_tax', 14, 2)->default(0.00);

            $table->enum('status', ['draft', 'submitted', 'approved', 'rejected'])->default('draft')->index();
            $table->foreignId('prepared_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('profit_loss_statement_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profit_loss_statement_id')->constrained('profit_loss_statements')->cascadeOnDelete();
            $table->enum('section', ['revenue', 'cost_of_sales', 'operating_expense', 'finance_expense'])->index();
            $table->string('category', 100);
            $table->string('description');
            $table->decimal('amount', 12, 2)->default(0.00);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        // 13. Tax Rules (Configurable, with Sri Lanka APIT Progressive Brackets & Corporate Tax)
        Schema::create('tax_rules', function (Blueprint $table) {
            $table->id();
            $table->enum('tax_type', ['employee_apit', 'company_income_tax', 'vat', 'other'])->index();
            $table->string('title');
            $table->string('tax_year', 20);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->decimal('standard_rate_percent', 5, 2)->nullable();
            $table->json('rules_data')->nullable(); // Tax brackets, thresholds, allowances
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // 14. Tax Calculations
        Schema::create('tax_calculations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_rule_id')->constrained('tax_rules')->cascadeOnDelete();
            $table->enum('tax_type', ['employee_apit', 'company_income_tax', 'vat', 'other'])->index();
            $table->string('period', 7)->index(); // '2026-11'
            $table->decimal('taxable_amount', 14, 2)->default(0.00);
            $table->decimal('applicable_rate', 5, 2)->nullable();
            $table->decimal('calculated_tax', 14, 2)->default(0.00);
            $table->decimal('adjustments', 14, 2)->default(0.00);
            $table->decimal('final_tax_payable', 14, 2)->default(0.00);
            $table->enum('status', ['draft', 'reviewed', 'finalized', 'paid'])->default('draft')->index();
            $table->json('calculation_basis')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
        });

        // 15. Tax Payments
        Schema::create('tax_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tax_calculation_id')->constrained('tax_calculations')->cascadeOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 14, 2);
            $table->string('payment_reference')->nullable();
            $table->string('receipt_number')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('paid_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // 16. Finance Approvals
        Schema::create('finance_approvals', function (Blueprint $table) {
            $table->id();
            $table->morphs('approvable');
            $table->enum('action', ['submit', 'approve', 'reject', 'cancel'])->index();
            $table->string('status', 50);
            $table->text('comments')->nullable();
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        // 17. Finance Audit Logs
        Schema::create('finance_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('action', 50)->index();
            $table->string('entity_name')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('finance_audit_logs');
        Schema::dropIfExists('finance_approvals');
        Schema::dropIfExists('tax_payments');
        Schema::dropIfExists('tax_calculations');
        Schema::dropIfExists('tax_rules');
        Schema::dropIfExists('profit_loss_statement_items');
        Schema::dropIfExists('profit_loss_statements');
        Schema::dropIfExists('finance_transactions');
        Schema::dropIfExists('journal_entry_lines');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('chart_of_accounts');
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('payroll_components');
        Schema::dropIfExists('payroll_records');
        Schema::dropIfExists('salary_adjustments');
        Schema::dropIfExists('payroll_periods');
        Schema::dropIfExists('salary_revisions');
        Schema::dropIfExists('employee_salary_structures');

        if (Schema::hasColumn('users', 'finance_role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('finance_role');
            });
        }
    }
};
