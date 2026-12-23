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
        if (! Schema::hasTable('notifications')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            if (! Schema::hasIndex('notifications', 'notifications_created_at_idx')) {
                $table->index('created_at', 'notifications_created_at_idx');
            }
            if (! Schema::hasIndex('notifications', 'notifications_read_created_idx')) {
                $table->index(['read_at', 'created_at'], 'notifications_read_created_idx');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table) {
            if (Schema::hasIndex('notifications', 'notifications_created_at_idx')) {
                $table->dropIndex('notifications_created_at_idx');
            }
            if (Schema::hasIndex('notifications', 'notifications_read_created_idx')) {
                $table->dropIndex('notifications_read_created_idx');
            }
        });
    }
};

