<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('period_recalculation_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('settings_audit_id')->nullable()->index();
            $table->string('period_key', 20)->index();
            $table->string('module', 40)->index(); // 'payroll', 'pnl', 'tax'
            $table->json('old_totals')->nullable();
            $table->json('new_totals')->nullable();
            $table->string('status', 20)->default('completed')->index(); // 'completed', 'failed'
            $table->text('error_message')->nullable();
            $table->timestamp('recalculated_at')->useCurrent();
            $table->timestamps();

            $table->index(['module', 'period_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('period_recalculation_histories');
    }
};
