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
        Schema::table('user_packages', function (Blueprint $table) {
            if (! Schema::hasColumn('user_packages', 'is_daily_gift')) {
                $table->boolean('is_daily_gift')->default(false)->after('is_gift');
                $table->index(['user_id', 'is_daily_gift', 'status'], 'user_packages_user_daily_status_idx');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_packages', function (Blueprint $table) {
            if (Schema::hasColumn('user_packages', 'is_daily_gift')) {
                $table->dropIndex('user_packages_user_daily_status_idx');
                $table->dropColumn('is_daily_gift');
            }
        });
    }
};

