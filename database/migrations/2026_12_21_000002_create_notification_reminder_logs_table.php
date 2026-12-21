<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('notification_reminder_logs')) {
            return;
        }

        Schema::create('notification_reminder_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('reminder_key', 191)->unique();
            $table->string('type', 64)->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->timestamp('sent_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_reminder_logs');
    }
};

