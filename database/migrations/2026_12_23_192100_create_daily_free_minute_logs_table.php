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
        if (! Schema::hasTable('daily_free_minute_logs')) {
            Schema::create('daily_free_minute_logs', function (Blueprint $table) {
                $table->id();
                $table->string('cycle_date', 10)->index();
                $table->string('trigger_type', 32)->default('scheduled'); // scheduled | admin_toggle_on | new_student
                $table->string('target_audience', 40)->default('all_students');
                $table->unsignedInteger('minutes_per_student')->default(0);
                $table->boolean('rollover_enabled')->default(false);
                $table->unsignedInteger('max_cap')->nullable();
                $table->unsignedInteger('students_granted_count')->default(0);
                $table->unsignedInteger('total_minutes_granted')->default(0);
                $table->unsignedInteger('notifications_sent_count')->default(0);
                $table->string('status', 20)->default('completed'); // completed | skipped | failed
                $table->text('notes')->nullable();
                $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'created_at'], 'dfm_logs_status_created_idx');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_free_minute_logs');
    }
};

