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
            DB::statement("ALTER TABLE attendance MODIFY COLUMN status ENUM('present', 'late', 'absent', 'half_day', 'leave', 'holiday', 'off_day', 'wfh', 'holiday_worked', 'hybrid') NOT NULL DEFAULT 'present'");
            DB::statement("ALTER TABLE extra_works MODIFY COLUMN work_type ENUM('remote_work', 'overtime', 'night_work', 'hybrid', 'after_hours_remote', 'after_hours_office', 'weekend_remote', 'weekend_office') NOT NULL DEFAULT 'overtime'");
            DB::statement("ALTER TABLE extra_works MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::table('attendance')->where('status', 'hybrid')->update(['status' => 'wfh']);
            DB::statement("ALTER TABLE attendance MODIFY COLUMN status ENUM('present', 'late', 'absent', 'half_day', 'leave', 'holiday', 'off_day', 'wfh', 'holiday_worked') NOT NULL DEFAULT 'present'");

            DB::table('extra_works')->where('work_type', 'hybrid')->update(['work_type' => 'remote_work']);
            DB::table('extra_works')->where('work_type', 'after_hours_remote')->update(['work_type' => 'remote_work']);
            DB::table('extra_works')->whereIn('work_type', ['after_hours_office', 'weekend_remote', 'weekend_office'])->update(['work_type' => 'overtime']);
            DB::statement("ALTER TABLE extra_works MODIFY COLUMN work_type ENUM('remote_work', 'overtime', 'night_work') NOT NULL DEFAULT 'overtime'");

            DB::table('extra_works')->where('status', 'cancelled')->update(['status' => 'rejected']);
            DB::statement("ALTER TABLE extra_works MODIFY COLUMN status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending'");
        }
    }
};
