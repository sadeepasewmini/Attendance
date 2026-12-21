<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tax_withholding_entries')) {
            Schema::create('tax_withholding_entries', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->foreignId('assessment_id')->nullable()->constrained('tax_assessments')->nullOnDelete();
                $table->string('direction', 30)->default('suffered_by_us')->index();
                $table->string('wht_category', 50)->default('ait_interest');
                $table->string('counterparty_name', 150);
                $table->string('counterparty_tin', 60)->nullable();
                $table->date('transaction_date');
                $table->date('due_date')->nullable();
                $table->decimal('gross_amount', 14, 2)->default(0.00);
                $table->decimal('rate_percent', 5, 2)->default(10.00);
                $table->decimal('tax_amount', 14, 2)->default(0.00);
                $table->string('certificate_number', 100)->nullable();
                $table->boolean('certificate_verified')->default(false);
                $table->boolean('matched_to_cit')->default(false);
                $table->foreignId('matched_tax_payment_id')->nullable()->constrained('tax_payments')->nullOnDelete();
                $table->string('status', 30)->default('pending');
                $table->date('remitted_date')->nullable();
                $table->string('ird_payment_reference', 100)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tax_apit_records')) {
            Schema::create('tax_apit_records', function (Blueprint $table) {
                $table->id();
                $table->string('tax_year', 20)->index();
                $table->foreignId('payroll_id')->nullable()->constrained('payrolls')->nullOnDelete();
                $table->foreignId('payroll_item_id')->nullable()->constrained('payroll_items')->nullOnDelete();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->string('employee_name', 150);
                $table->date('period_month')->index();
                $table->date('due_date');
                $table->string('employment_type', 20)->default('primary');
                $table->decimal('gross_remuneration', 14, 2)->default(0.00);
                $table->decimal('monthly_relief', 14, 2)->default(150000.00);
                $table->decimal('taxable_remuneration', 14, 2)->default(0.00);
                $table->decimal('apit_amount', 14, 2)->default(0.00);
                $table->string('status', 30)->default('calculated');
                $table->date('remitted_date')->nullable();
                $table->string('ird_payment_reference', 100)->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_apit_records');
        Schema::dropIfExists('tax_withholding_entries');
    }
};
