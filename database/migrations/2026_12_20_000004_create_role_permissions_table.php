<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('role_permissions')) {
            return;
        }

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->string('module', 60);
            $table->string('action', 60);
            $table->string('scope', 30)->default('all');
            $table->timestamps();

            $table->unique(['role_id', 'module', 'action'], 'role_permissions_unique');
            $table->index(['module', 'action'], 'role_permissions_module_action_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};

