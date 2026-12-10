<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        Schema::create('role_group_roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('role_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->boolean('required');
            $table->timestamps();

            $table->unique(['role_group_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_group_roles');
        Schema::dropIfExists('role_groups');
    }
};
