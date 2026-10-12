<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('attendance', function (Blueprint $table) {
            if (! Schema::hasColumn('attendance', 'work_location')) {
                $table->string('work_location', 20)->default('office')->after('shift_id');
            }
            if (! Schema::hasColumn('attendance', 'regular_hours')) {
                $table->decimal('regular_hours', 5, 2)->default(0.00)->after('check_out');
            }
            if (! Schema::hasColumn('attendance', 'night_hours')) {
                $table->decimal('night_hours', 5, 2)->default(0.00)->after('overtime_hours');
            }
        });

        Schema::table('extra_works', function (Blueprint $table) {
            if (! Schema::hasColumn('extra_works', 'work_location')) {
                $table->string('work_location', 20)->default('office')->after('work_date');
            }
        });

        // Expand work_type enum on extra_works if MySQL
        try {
            DB::statement("ALTER TABLE extra_works MODIFY COLUMN work_type ENUM('remote_work', 'overtime', 'night_work') NOT NULL DEFAULT 'overtime'");
        } catch (Throwable $e) {
            // Fallback for sqlite or environments where alter enum isn't required
        }

        Schema::table('overtime', function (Blueprint $table) {
            if (! Schema::hasColumn('overtime', 'work_location')) {
                $table->string('work_location', 20)->default('office')->after('shift_id');
            }
            if (! Schema::hasColumn('overtime', 'night_hours')) {
                $table->decimal('night_hours', 5, 2)->default(0.00)->after('overtime_hours');
            }
        });

        // Backfill existing records with correct classifications
        $attendances = DB::table('attendance')->whereNotNull('check_in')->whereNotNull('check_out')->get();
        foreach ($attendances as $att) {
            $date = Carbon::parse($att->attendance_date);
            $checkIn = Carbon::parse($att->check_in);
            $checkOut = Carbon::parse($att->check_out);

            if ($checkOut->lessThan($checkIn)) {
                $checkOut = $checkIn->copy()->addMinutes(1);
            }

            $wStart = $date->copy()->setTime(9, 0, 0);
            $wRegEnd = $date->copy()->setTime(17, 0, 0);
            $wOtEnd = $date->copy()->setTime(19, 0, 0);

            // Regular Office Hours (strictly 9:00 AM - 5:00 PM)
            $regStart = $checkIn->greaterThan($wStart) ? $checkIn : $wStart;
            $regEnd = $checkOut->lessThan($wRegEnd) ? $checkOut : $wRegEnd;
            $regMins = $regEnd->greaterThan($regStart) ? $regStart->diffInMinutes($regEnd) : 0;
            $regularHours = round($regMins / 60, 2);

            // Overtime (strictly 5:00 PM - 7:00 PM at Office)
            $otStart = $checkIn->greaterThan($wRegEnd) ? $checkIn : $wRegEnd;
            $otEnd = $checkOut->lessThan($wOtEnd) ? $checkOut : $wOtEnd;
            $otMins = ($checkOut->greaterThan($wRegEnd) && $otEnd->greaterThan($otStart))
                ? $otStart->diffInMinutes($otEnd)
                : 0;
            $overtimeHours = round($otMins / 60, 2);

            // Night Work (strictly 7:00 PM onwards at Office)
            $nightStart = $checkIn->greaterThan($wOtEnd) ? $checkIn : $wOtEnd;
            $nightMins = ($checkOut->greaterThan($wOtEnd) && $checkOut->greaterThan($nightStart))
                ? $nightStart->diffInMinutes($checkOut)
                : 0;
            $nightHours = round($nightMins / 60, 2);

            DB::table('attendance')->where('id', $att->id)->update([
                'regular_hours' => $regularHours,
                'overtime_hours' => $overtimeHours,
                'night_hours' => $nightHours,
                'work_location' => 'office',
            ]);
        }

        // Backfill extra_works location based on work_type
        DB::table('extra_works')->where('work_type', 'remote_work')->update(['work_location' => 'remote']);
        DB::table('extra_works')->where('work_type', 'overtime')->update(['work_location' => 'office']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('attendance', function (Blueprint $table) {
            $table->dropColumn(['work_location', 'regular_hours', 'night_hours']);
        });

        Schema::table('extra_works', function (Blueprint $table) {
            $table->dropColumn(['work_location']);
        });

        Schema::table('overtime', function (Blueprint $table) {
            $table->dropColumn(['work_location', 'night_hours']);
        });
    }
};
