<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'teacher', 'student', 'supervisor') NOT NULL DEFAULT 'student'");
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $hasSupervisors = DB::table('users')->where('role', 'supervisor')->exists();
            if (! $hasSupervisors) {
                DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student'");
            }
        }
    }
};

