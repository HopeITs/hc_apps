<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('key', 30)->unique();
            $table->string('name');
            $table->string('purpose');
            $table->string('logo', 60)->nullable();
            $table->string('url')->nullable();
            $table->unsignedSmallInteger('since')->nullable();
            $table->boolean('is_connected')->default(false);
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('username', 60)->unique();
            $table->string('name');
            $table->string('role', 20); // director, board, program
            $table->string('password');
            $table->string('locale', 2)->default('ar');
            $table->string('theme', 5)->default('auto');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('program_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20); // manager, entry
            $table->string('city', 60)->nullable(); // null = every city
            $table->unique(['user_id', 'program_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_user');
        Schema::dropIfExists('users');
        Schema::dropIfExists('programs');
    }
};
