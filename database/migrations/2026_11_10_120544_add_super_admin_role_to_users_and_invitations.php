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
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('super_admin', 'admin', 'staff', 'employee') NOT NULL DEFAULT 'employee'");
            DB::statement("ALTER TABLE user_invitations MODIFY COLUMN role ENUM('super_admin', 'admin', 'staff', 'employee') NOT NULL DEFAULT 'employee'");
        }

        // Promote primary system admin account to super_admin
        DB::table('users')
            ->where('email', 'admin@attendance.com')
            ->orWhere('id', 23)
            ->update(['role' => 'super_admin']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            DB::table('users')->where('role', 'super_admin')->update(['role' => 'admin']);
            DB::table('user_invitations')->where('role', 'super_admin')->update(['role' => 'admin']);

            DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'staff', 'employee') NOT NULL DEFAULT 'employee'");
            DB::statement("ALTER TABLE user_invitations MODIFY COLUMN role ENUM('admin', 'staff', 'employee') NOT NULL DEFAULT 'employee'");
        }
    }
};
