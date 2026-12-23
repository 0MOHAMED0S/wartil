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
            if (! Schema::hasColumn('settings', 'daily_free_minutes_enabled')) {
                $table->boolean('daily_free_minutes_enabled')->default(false)->after('free_minutes_validity_days');
            }
            if (! Schema::hasColumn('settings', 'daily_free_minutes_amount')) {
                $table->unsignedInteger('daily_free_minutes_amount')->default(10)->after('daily_free_minutes_enabled');
            }
            if (! Schema::hasColumn('settings', 'daily_free_minutes_target')) {
                $table->string('daily_free_minutes_target', 32)->default('all_students')->after('daily_free_minutes_amount');
            }
            if (! Schema::hasColumn('settings', 'daily_free_minutes_renewal_time')) {
                $table->string('daily_free_minutes_renewal_time', 5)->default('00:00')->after('daily_free_minutes_target');
            }
            if (! Schema::hasColumn('settings', 'daily_free_minutes_notify_enabled')) {
                $table->boolean('daily_free_minutes_notify_enabled')->default(true)->after('daily_free_minutes_renewal_time');
            }
            if (! Schema::hasColumn('settings', 'daily_free_minutes_last_renewed_for_date')) {
                $table->string('daily_free_minutes_last_renewed_for_date', 10)->nullable()->after('daily_free_minutes_notify_enabled');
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
                Schema::hasColumn('settings', 'daily_free_minutes_enabled') ? 'daily_free_minutes_enabled' : null,
                Schema::hasColumn('settings', 'daily_free_minutes_amount') ? 'daily_free_minutes_amount' : null,
                Schema::hasColumn('settings', 'daily_free_minutes_target') ? 'daily_free_minutes_target' : null,
                Schema::hasColumn('settings', 'daily_free_minutes_renewal_time') ? 'daily_free_minutes_renewal_time' : null,
                Schema::hasColumn('settings', 'daily_free_minutes_notify_enabled') ? 'daily_free_minutes_notify_enabled' : null,
                Schema::hasColumn('settings', 'daily_free_minutes_last_renewed_for_date') ? 'daily_free_minutes_last_renewed_for_date' : null,
            ]);

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};

