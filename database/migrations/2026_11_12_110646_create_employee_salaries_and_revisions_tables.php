<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->unique()->constrained('employees')->cascadeOnDelete();
            $table->decimal('basic_salary', 12, 2)->default(0.00);
            $table->decimal('ot_hourly_rate', 12, 2)->nullable();
            $table->decimal('weekend_daily_rate', 12, 2)->nullable();
            $table->decimal('wfh_daily_allowance', 12, 2)->nullable();
            $table->decimal('overnight_hourly_rate', 12, 2)->nullable();
            $table->string('bank_name', 120)->nullable();
            $table->string('account_number', 60)->nullable();
            $table->string('account_name', 150)->nullable();
            $table->string('branch_name', 120)->nullable();
            $table->string('payment_method', 40)->default('bank_transfer');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('salary_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->decimal('previous_basic_salary', 12, 2);
            $table->decimal('revised_basic_salary', 12, 2);
            $table->date('effective_date');
            $table->text('reason');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'effective_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_revisions');
        Schema::dropIfExists('employee_salaries');
    }
};
