<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->string('booklet_number', 60)->nullable();
            $table->string('booklet_key', 60)->nullable()->index(); // digits only, for comparing
            $table->string('city', 60);
            $table->string('address')->nullable();
            $table->timestamps();
        });

        Schema::create('persons', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->foreignId('household_id')->constrained();
            $table->string('relation', 40);
            $table->string('first_name', 100);
            $table->string('father_name', 100)->nullable();
            $table->string('last_name', 100);
            $table->string('search_name', 320)->index();
            $table->date('birth_date')->nullable();
            $table->boolean('birth_year_only')->default(false);
            $table->string('national_number', 30)->nullable();
            $table->string('national_key', 30)->nullable()->unique();
            $table->string('mobile', 30)->nullable();
            $table->timestamps();
        });

        Schema::create('person_program', function (Blueprint $table) {
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->foreignId('program_id')->constrained();
            $table->string('external_ref', 60)->nullable(); // the record's number inside the program
            $table->primary(['person_id', 'program_id']);
        });

        Schema::create('change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained();
            $table->foreignId('person_id')->nullable()->constrained('persons'); // null = a field of the household
            $table->string('field', 30);
            $table->string('old_value')->nullable();
            $table->string('new_value')->nullable();
            $table->string('status', 12); // pending, applied, rejected, cancelled, undone, stale
            $table->boolean('is_instant');
            $table->foreignId('program_id')->constrained(); // the program that asked
            $table->foreignId('user_id')->constrained();
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('change_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('change_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->string('body', 500);
            $table->timestamp('created_at');
        });

        Schema::create('audit_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('action', 40);
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->timestamp('created_at')->index();
        });

        Schema::create('metric_snapshots', function (Blueprint $table) {
            $table->id();
            $table->json('payload');
            $table->timestamp('created_at');
        });

        Schema::create('desk_layouts', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->json('desk')->nullable();
            $table->json('reports')->nullable();
            $table->timestamp('updated_at');
        });
    }

    public function down(): void
    {
        foreach (['desk_layouts', 'metric_snapshots', 'audit_events', 'change_comments', 'change_requests', 'person_program', 'persons', 'households'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
