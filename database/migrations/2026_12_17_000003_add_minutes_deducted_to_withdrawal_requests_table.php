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
        if (Schema::hasTable('withdrawal_requests') && ! Schema::hasColumn('withdrawal_requests', 'minutes_deducted')) {
            Schema::table('withdrawal_requests', function (Blueprint $table) {
                $table->unsignedInteger('minutes_deducted')->nullable()->after('amount');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('withdrawal_requests') && Schema::hasColumn('withdrawal_requests', 'minutes_deducted')) {
            Schema::table('withdrawal_requests', function (Blueprint $table) {
                $table->dropColumn('minutes_deducted');
            });
        }
    }
};

