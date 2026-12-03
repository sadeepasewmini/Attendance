<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monthly_pl_statements', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year')->index();
            $table->unsignedTinyInteger('month')->index();
            $table->string('currency_code', 10)->default('LKR');
            $table->enum('status', ['draft', 'finalized'])->default('draft')->index();
            $table->decimal('total_income', 14, 2)->default(0.00);
            $table->decimal('total_expenses', 14, 2)->default(0.00);
            $table->decimal('net_profit', 14, 2)->default(0.00);
            $table->decimal('tax_rate_percent', 5, 2)->default(30.00);
            $table->decimal('tax_expense', 14, 2)->default(0.00);
            $table->decimal('net_earnings', 14, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('finalized_at')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reopened_at')->nullable();
            $table->text('reopen_reason')->nullable();
            $table->timestamps();

            $table->unique(['year', 'month']);
        });

        Schema::create('monthly_pl_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('statement_id')->constrained('monthly_pl_statements')->cascadeOnDelete();
            $table->enum('section', ['income', 'expense'])->index();
            $table->string('label', 150);
            $table->boolean('is_standard')->default(false);
            $table->boolean('is_linked')->default(false);
            $table->string('link_source', 60)->nullable();
            $table->text('override_reason')->nullable();
            $table->decimal('service_revenue', 14, 2)->nullable();
            $table->decimal('service_expense', 14, 2)->nullable();
            $table->decimal('amount', 14, 2)->default(0.00);
            $table->text('note')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['statement_id', 'section']);
        });

        Schema::create('pl_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('line_id')->constrained('monthly_pl_lines')->cascadeOnDelete();
            $table->string('file_name', 255);
            $table->string('file_path', 255);
            $table->unsignedInteger('file_size')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('pl_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('statement_id')->constrained('monthly_pl_statements')->cascadeOnDelete();
            $table->string('action', 50)->index();
            $table->string('line_key', 150)->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->text('reason')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pl_audit_logs');
        Schema::dropIfExists('pl_attachments');
        Schema::dropIfExists('monthly_pl_lines');
        Schema::dropIfExists('monthly_pl_statements');
    }
};
