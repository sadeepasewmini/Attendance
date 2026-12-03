<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_configurations', function (Blueprint $table) {
            $table->id();
            $table->string('tax_year', 20)->unique();
            $table->decimal('standard_rate_percent', 5, 2)->default(30.00);
            $table->decimal('threshold_amount', 14, 2)->default(0.00);
            $table->date('effective_from')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('tax_assessments', function (Blueprint $table) {
            $table->id();
            $table->string('financial_year', 20)->index();
            $table->date('period_month')->nullable()->index();
            $table->decimal('accounting_profit_before_tax', 14, 2)->default(0.00);
            $table->decimal('net_tax_adjustments', 14, 2)->default(0.00);
            $table->decimal('taxable_profit', 14, 2)->default(0.00);
            $table->decimal('applicable_tax_rate', 5, 2)->default(30.00);
            $table->decimal('estimated_tax_payable', 14, 2)->default(0.00);
            $table->decimal('tax_credits', 14, 2)->default(0.00);
            $table->decimal('tax_payments', 14, 2)->default(0.00);
            $table->decimal('outstanding_tax', 14, 2)->default(0.00);
            $table->enum('status', ['estimated', 'confirmed', 'paid'])->default('estimated')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('tax_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('tax_assessments')->cascadeOnDelete();
            $table->enum('type', ['addition', 'deduction']);
            $table->string('description', 200);
            $table->decimal('amount', 14, 2);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('tax_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('tax_assessments')->cascadeOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 14, 2);
            $table->string('payment_reference', 100);
            $table->string('payment_method', 50)->default('bank_transfer');
            $table->string('receipt_number', 100)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_payments');
        Schema::dropIfExists('tax_adjustments');
        Schema::dropIfExists('tax_assessments');
        Schema::dropIfExists('tax_configurations');
    }
};
