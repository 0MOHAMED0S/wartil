<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('supervisor_permission_overrides')) {
            return;
        }

        Schema::create('supervisor_permission_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id')->constrained('supervisors')->cascadeOnDelete();
            $table->string('module', 60);
            $table->string('action', 60);
            $table->string('effect', 10); // allow | deny
            $table->string('scope', 30)->nullable();
            $table->timestamps();

            $table->unique(['supervisor_id', 'module', 'action'], 'sup_perm_overrides_unique');
            $table->index(['supervisor_id', 'effect'], 'sup_perm_overrides_effect_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervisor_permission_overrides');
    }
};

