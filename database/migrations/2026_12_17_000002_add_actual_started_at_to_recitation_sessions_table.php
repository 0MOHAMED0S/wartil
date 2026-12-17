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
        if (Schema::hasTable('recitation_sessions') && ! Schema::hasColumn('recitation_sessions', 'actual_started_at')) {
            Schema::table('recitation_sessions', function (Blueprint $table) {
                $table->timestamp('actual_started_at')->nullable()->after('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('recitation_sessions') && Schema::hasColumn('recitation_sessions', 'actual_started_at')) {
            Schema::table('recitation_sessions', function (Blueprint $table) {
                $table->dropColumn('actual_started_at');
            });
        }
    }
};

