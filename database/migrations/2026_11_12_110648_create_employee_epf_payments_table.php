<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_epf_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_id')->nullable()->constrained('payrolls')->nullOnDelete();
            $table->date('period_month')->index();
            $table->decimal('total_employee_epf_amount', 12, 2)->default(0.00);
            $table->decimal('amount_paid', 12, 2)->default(0.00);
            $table->date('payment_date')->nullable();
            $table->string('payment_reference', 100)->nullable()->index();
            $table->string('submission_reference', 100)->nullable();
            $table->string('bank_name', 120)->nullable();
            $table->enum('status', ['pending', 'submitted', 'settled'])->default('pending')->index();
            $table->string('receipt_file_path')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_epf_payments');
    }
};
