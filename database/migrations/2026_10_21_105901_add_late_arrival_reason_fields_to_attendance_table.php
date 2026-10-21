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
            if (! Schema::hasColumn('attendance', 'late_reason')) {
                $table->string('late_reason', 191)->nullable()->after('early_departure_minutes');
            }
            if (! Schema::hasColumn('attendance', 'late_reason_notes')) {
                $table->text('late_reason_notes')->nullable()->after('late_reason');
            }
            if (! Schema::hasColumn('attendance', 'late_reason_recorded_by')) {
                $table->foreignId('late_reason_recorded_by')->nullable()->after('late_reason_notes')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('attendance', 'late_reason_recorded_at')) {
                $table->dateTime('late_reason_recorded_at')->nullable()->after('late_reason_recorded_by');
            }
            if (! Schema::hasColumn('attendance', 'late_review_status')) {
                $table->enum('late_review_status', ['pending_review', 'reviewed', 'follow_up_required'])->nullable()->default(null)->after('late_reason_recorded_at');
            }
            if (! Schema::hasColumn('attendance', 'late_review_notes')) {
                $table->text('late_review_notes')->nullable()->after('late_review_status');
            }
            if (! Schema::hasColumn('attendance', 'late_reviewed_by')) {
                $table->foreignId('late_reviewed_by')->nullable()->after('late_review_notes')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('attendance', 'late_reviewed_at')) {
                $table->dateTime('late_reviewed_at')->nullable()->after('late_reviewed_by');
            }
        });

        if (! Schema::hasTable('late_arrival_histories')) {
            Schema::create('late_arrival_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('attendance_id')->constrained('attendance')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('action', 50)->default('recorded'); // recorded, updated, reviewed, arrival_corrected
                $table->string('late_reason', 191)->nullable();
                $table->text('late_reason_notes')->nullable();
                $table->unsignedInteger('late_minutes')->default(0);
                $table->string('review_status', 50)->nullable();
                $table->text('review_notes')->nullable();
                $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('created_at')->useCurrent();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('late_arrival_histories');

        Schema::table('attendance', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach ([
                'late_reviewed_by',
                'late_reason_recorded_by',
                'late_reason',
                'late_reason_notes',
                'late_reason_recorded_at',
                'late_review_status',
                'late_review_notes',
                'late_reviewed_at',
            ] as $col) {
                if (Schema::hasColumn('attendance', $col)) {
                    $columnsToDrop[] = $col;
                }
            }
            if (! empty($columnsToDrop)) {
                $table->dropForeign(['late_reason_recorded_by']);
                $table->dropForeign(['late_reviewed_by']);
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
