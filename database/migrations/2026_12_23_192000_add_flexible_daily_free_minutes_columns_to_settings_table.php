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
        Schema::table('settings', function (Blueprint $table) {
            if (! Schema::hasColumn('settings', 'daily_free_minutes_rollover_enabled')) {
                $table->boolean('daily_free_minutes_rollover_enabled')->default(false)->after('daily_free_minutes_last_renewed_for_date');
            }
            if (! Schema::hasColumn('settings', 'daily_free_minutes_max_cap')) {
                $table->unsignedInteger('daily_free_minutes_max_cap')->nullable()->after('daily_free_minutes_rollover_enabled');
            }
            if (! Schema::hasColumn('settings', 'daily_free_minutes_new_student_days')) {
                $table->unsignedInteger('daily_free_minutes_new_student_days')->default(7)->after('daily_free_minutes_max_cap');
            }
            if (! Schema::hasColumn('settings', 'daily_free_minutes_active_days')) {
                $table->json('daily_free_minutes_active_days')->nullable()->after('daily_free_minutes_new_student_days');
            }
            if (! Schema::hasColumn('settings', 'daily_free_minutes_notify_title')) {
                $table->string('daily_free_minutes_notify_title', 120)->nullable()->after('daily_free_minutes_active_days');
            }
            if (! Schema::hasColumn('settings', 'daily_free_minutes_notify_body')) {
                $table->string('daily_free_minutes_notify_body', 300)->nullable()->after('daily_free_minutes_notify_title');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('settings', 'daily_free_minutes_rollover_enabled') ? 'daily_free_minutes_rollover_enabled' : null,
                Schema::hasColumn('settings', 'daily_free_minutes_max_cap') ? 'daily_free_minutes_max_cap' : null,
                Schema::hasColumn('settings', 'daily_free_minutes_new_student_days') ? 'daily_free_minutes_new_student_days' : null,
                Schema::hasColumn('settings', 'daily_free_minutes_active_days') ? 'daily_free_minutes_active_days' : null,
                Schema::hasColumn('settings', 'daily_free_minutes_notify_title') ? 'daily_free_minutes_notify_title' : null,
                Schema::hasColumn('settings', 'daily_free_minutes_notify_body') ? 'daily_free_minutes_notify_body' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};

