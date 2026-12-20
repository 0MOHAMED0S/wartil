<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('supervisor_roles')) {
            return;
        }

        Schema::create('supervisor_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supervisor_id')->constrained('supervisors')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['supervisor_id', 'role_id'], 'supervisor_roles_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supervisor_roles');
    }
};

