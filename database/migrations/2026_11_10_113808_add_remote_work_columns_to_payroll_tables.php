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
        Schema::table('payroll_records', function (Blueprint $table) {
            if (! Schema::hasColumn('payroll_records', 'remote_hours')) {
                $table->decimal('remote_hours', 6, 2)->default(0.00)->after('night_work_days');
            }
            if (! Schema::hasColumn('payroll_records', 'remote_payment_before_adjustment')) {
                $table->decimal('remote_payment_before_adjustment', 12, 2)->default(0.00)->after('night_payment_final');
            }
            if (! Schema::hasColumn('payroll_records', 'remote_adjustment_amount')) {
                $table->decimal('remote_adjustment_amount', 12, 2)->default(0.00)->after('remote_payment_before_adjustment');
            }
            if (! Schema::hasColumn('payroll_records', 'remote_payment_final')) {
                $table->decimal('remote_payment_final', 12, 2)->default(0.00)->after('remote_adjustment_amount');
            }
        });

        Schema::table('employee_salary_structures', function (Blueprint $table) {
            if (! Schema::hasColumn('employee_salary_structures', 'remote_hourly_rate')) {
                $table->decimal('remote_hourly_rate', 10, 2)->nullable()->after('night_daily_rate');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_records', function (Blueprint $table) {
            $table->dropColumn([
                'remote_hours',
                'remote_payment_before_adjustment',
                'remote_adjustment_amount',
                'remote_payment_final',
            ]);
        });

        Schema::table('employee_salary_structures', function (Blueprint $table) {
            $table->dropColumn(['remote_hourly_rate']);
        });
    }
};
