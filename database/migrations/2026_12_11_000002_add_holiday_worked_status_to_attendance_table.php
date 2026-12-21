<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE attendance MODIFY COLUMN status ENUM('present', 'late', 'absent', 'half_day', 'leave', 'holiday', 'off_day', 'wfh', 'holiday_worked') NOT NULL DEFAULT 'present'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('attendance')->where('status', 'holiday_worked')->update(['status' => 'holiday']);
            DB::statement("ALTER TABLE attendance MODIFY COLUMN status ENUM('present', 'late', 'absent', 'half_day', 'leave', 'holiday', 'off_day', 'wfh') NOT NULL DEFAULT 'present'");
        }
    }
};
