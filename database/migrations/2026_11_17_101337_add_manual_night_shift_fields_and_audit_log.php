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
        Schema::table('attendance', function (Blueprint $table) {
            if (! Schema::hasColumn('attendance', 'is_night_shift')) {
                $table->boolean('is_night_shift')->default(false)->after('worked_night_shift')->index();
            }
            if (! Schema::hasColumn('attendance', 'night_shift_marked_by')) {
                $table->foreignId('night_shift_marked_by')->nullable()->after('is_night_shift')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('attendance', 'night_shift_marked_at')) {
                $table->timestamp('night_shift_marked_at')->nullable()->after('night_shift_marked_by');
            }
        });

        if (! Schema::hasTable('night_shift_audit_logs')) {
            Schema::create('night_shift_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('attendance_id')->constrained('attendance')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->date('attendance_date')->index();
                $table->boolean('previous_status')->default(false);
                $table->boolean('new_status')->default(false);
                $table->string('action', 30); // 'activated', 'deactivated'
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('action_date_time');
                $table->string('ip_address', 45)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('night_shift_audit_logs');

        Schema::table('attendance', function (Blueprint $table) {
            if (Schema::hasColumn('attendance', 'night_shift_marked_by')) {
                $table->dropForeign(['night_shift_marked_by']);
                $table->dropColumn('night_shift_marked_by');
            }
            if (Schema::hasColumn('attendance', 'night_shift_marked_at')) {
                $table->dropColumn('night_shift_marked_at');
            }
            if (Schema::hasColumn('attendance', 'is_night_shift')) {
                $table->dropColumn('is_night_shift');
            }
        });
    }
};
