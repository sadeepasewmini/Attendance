<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Alter users table role column to include 'super_admin'
        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('super_admin', 'admin', 'staff', 'employee') NOT NULL DEFAULT 'employee'");

        // 2. Alter user_invitations table role column to include 'super_admin'
        DB::statement("ALTER TABLE `user_invitations` MODIFY COLUMN `role` ENUM('super_admin', 'admin', 'staff', 'employee') NOT NULL DEFAULT 'employee'");

        // 3. Sync existing users who have is_super_admin = 1 to role = 'super_admin'
        DB::statement("UPDATE `users` SET `role` = 'super_admin' WHERE `is_super_admin` = 1");
    }

    public function down(): void
    {
        DB::statement("UPDATE `users` SET `role` = 'admin' WHERE `role` = 'super_admin'");
        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'staff', 'employee') NOT NULL DEFAULT 'employee'");

        DB::statement("UPDATE `user_invitations` SET `role` = 'admin' WHERE `role` = 'super_admin'");
        DB::statement("ALTER TABLE `user_invitations` MODIFY COLUMN `role` ENUM('admin', 'staff', 'employee') NOT NULL DEFAULT 'employee'");
    }
};
