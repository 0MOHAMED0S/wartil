<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = [
        'call_sessions',
        'slot_bookings',
        'recitation_sessions',
    ];

    /**
     * Expand Agora Cloud Recording columns to TEXT NULL across all recording tables
     * without dropping or modifying existing production data.
     */
    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $hasResourceId = Schema::hasColumn($tableName, 'agora_resource_id');
            $hasRecordingUrl = Schema::hasColumn($tableName, 'recording_url');

            if (! $hasResourceId && ! $hasRecordingUrl) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($hasResourceId, $hasRecordingUrl) {
                if ($hasResourceId) {
                    $table->text('agora_resource_id')->nullable()->change();
                }

                if ($hasRecordingUrl) {
                    $table->text('recording_url')->nullable()->change();
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $hasResourceId = Schema::hasColumn($tableName, 'agora_resource_id');
            $hasRecordingUrl = Schema::hasColumn($tableName, 'recording_url');

            if (! $hasResourceId && ! $hasRecordingUrl) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($hasResourceId, $hasRecordingUrl) {
                if ($hasResourceId) {
                    $table->string('agora_resource_id', 255)->nullable()->change();
                }

                if ($hasRecordingUrl) {
                    $table->string('recording_url', 255)->nullable()->change();
                }
            });
        }
    }
};

