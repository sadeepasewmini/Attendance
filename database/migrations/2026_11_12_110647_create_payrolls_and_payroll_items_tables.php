<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->date('payroll_month')->unique();
            $table->string('title', 150);
            $table->enum('status', ['draft', 'under_review', 'approved', 'paid'])->default('draft')->index();
            $table->unsignedInteger('total_employees')->default(0);
            $table->decimal('total_basic_salary', 14, 2)->default(0.00);
            $table->decimal('total_additional_earnings', 14, 2)->default(0.00);
            $table->decimal('total_office_time_deductions', 14, 2)->default(0.00);
            $table->decimal('total_gross_salary', 14, 2)->default(0.00);
            $table->decimal('total_employee_epf', 14, 2)->default(0.00);
            $table->decimal('total_other_deductions', 14, 2)->default(0.00);
            $table->decimal('total_net_salary', 14, 2)->default(0.00);
            $table->decimal('total_company_cost', 14, 2)->default(0.00);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('paid_at')->nullable();
            $table->string('payment_reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->constrained('payrolls')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('payslip_number', 60)->nullable()->index();

            // Basic Salary (Protected)
            $table->decimal('basic_salary', 12, 2)->default(0.00);

            // Office Hours Performance
            $table->decimal('required_office_hours', 8, 2)->default(0.00);
            $table->decimal('actual_office_hours', 8, 2)->default(0.00);
            $table->decimal('shortfall_hours', 8, 2)->default(0.00);
            $table->boolean('is_office_time_reduced')->default(false);

            // Additional Components
            $table->decimal('ot_hours', 8, 2)->default(0.00);
            $table->decimal('calculated_ot_amount', 12, 2)->default(0.00);
            $table->decimal('adjusted_ot_amount', 12, 2)->default(0.00);

            $table->decimal('weekend_days', 8, 2)->default(0.00);
            $table->decimal('calculated_weekend_amount', 12, 2)->default(0.00);
            $table->decimal('adjusted_weekend_amount', 12, 2)->default(0.00);

            $table->decimal('wfh_days', 8, 2)->default(0.00);
            $table->decimal('calculated_wfh_allowance', 12, 2)->default(0.00);
            $table->decimal('adjusted_wfh_allowance', 12, 2)->default(0.00);

            $table->decimal('overnight_hours', 8, 2)->default(0.00);
            $table->decimal('calculated_overnight_amount', 12, 2)->default(0.00);
            $table->decimal('adjusted_overnight_amount', 12, 2)->default(0.00);

            $table->decimal('total_additional_earnings', 12, 2)->default(0.00);
            $table->decimal('office_time_deduction_amount', 12, 2)->default(0.00);
            $table->decimal('gross_salary', 12, 2)->default(0.00);

            // Employee EPF Only (8%)
            $table->decimal('epf_calculation_base', 12, 2)->default(0.00);
            $table->decimal('employee_epf_rate', 5, 2)->default(8.00);
            $table->decimal('employee_epf_amount', 12, 2)->default(0.00);

            // Deductions & Net Salary
            $table->decimal('other_deductions', 12, 2)->default(0.00);
            $table->string('other_deductions_notes')->nullable();
            $table->decimal('net_salary', 12, 2)->default(0.00);

            // Total Company Cost for this item (gross salary minus deduction, no employer EPF or ETF)
            $table->decimal('total_company_cost', 12, 2)->default(0.00);

            // Adjustments & Status
            $table->enum('payment_status', ['pending', 'paid'])->default('pending')->index();
            $table->text('adjustment_reason')->nullable();
            $table->foreignId('adjusted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['payroll_id', 'employee_id']);
        });

        Schema::create('salary_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_item_id')->constrained('payroll_items')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('payroll_month');
            $table->string('component', 50); // ot, weekend, wfh, overnight
            $table->decimal('original_amount', 12, 2);
            $table->decimal('adjusted_amount', 12, 2);
            $table->decimal('difference', 12, 2);
            $table->text('reason');
            $table->foreignId('adjusted_by')->constrained('users');
            $table->timestamps();

            $table->index(['employee_id', 'payroll_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_adjustments');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payrolls');
    }
};
