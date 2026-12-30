<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** What each program holds, how it joins the shared record, and what is still to be written back. */
return new class extends Migration
{
    public function up(): void
    {
        // One person can appear twice inside a program, so the number is compared, not forced to be unique.
        Schema::table('persons', function (Blueprint $table) {
            $table->dropUnique(['national_key']);
            $table->index('national_key');
            $table->string('relation', 40)->default('')->change();
            $table->string('national_number', 60)->nullable()->change();
            $table->string('mobile', 60)->nullable()->change();
        });
        Schema::table('households', fn (Blueprint $table) => $table->text('address')->nullable()->change());
        Schema::table('change_requests', function (Blueprint $table) {
            $table->text('old_value')->nullable()->change();
            $table->text('new_value')->nullable()->change();
        });
        Schema::table('program_user', fn (Blueprint $table) => $table->string('account', 190)->nullable()); // the person's username inside the program

        Schema::create('household_person', function (Blueprint $table) {
            $table->foreignId('household_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('persons')->cascadeOnDelete();
            $table->string('relation', 40)->nullable();
            $table->boolean('is_head')->default(false);
            $table->primary(['household_id', 'person_id']);
        });
        DB::table('household_person')->insertUsing(['household_id', 'person_id', 'relation'], DB::table('persons')->select('household_id', 'id', 'relation'));

        Schema::create('source_families', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained();
            $table->string('ref', 40);
            $table->foreignId('household_id')->nullable()->constrained();
            $table->string('head_ref', 40)->nullable();
            $table->string('booklet_number', 60)->nullable();
            $table->string('booklet_key', 60)->nullable()->index();
            $table->string('city', 60);
            $table->text('address')->nullable();
            $table->char('hash', 32);
            $table->unique(['program_id', 'ref']);
        });
        Schema::create('source_persons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained();
            $table->string('ref', 40);
            $table->foreignId('person_id')->nullable()->constrained('persons');
            $table->string('mobile_ref', 40)->nullable(); // where the program keeps this person's mobile; null = it keeps none
            $table->string('first_name', 100)->nullable();
            $table->string('father_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->boolean('birth_year_only')->default(false);
            $table->string('national_number', 60)->nullable();
            $table->string('mobile', 60)->nullable();
            $table->char('hash', 32);
            $table->unique(['program_id', 'ref']);
        });
        Schema::create('source_members', function (Blueprint $table) {
            $table->foreignId('source_family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('source_person_id')->constrained('source_persons')->cascadeOnDelete();
            $table->string('relation', 40)->nullable();
            $table->boolean('is_head')->default(false);
            $table->primary(['source_family_id', 'source_person_id']);
        });

        Schema::create('match_reviews', function (Blueprint $table) {
            $table->id();
            $table->string('kind', 10); // family, person
            $table->unsignedBigInteger('left_id');
            $table->unsignedBigInteger('right_id');
            $table->foreignId('left_program_id')->constrained('programs');
            $table->foreignId('right_program_id')->constrained('programs');
            $table->string('city', 60);
            $table->string('reason', 20); // booklet, number, name
            $table->unsignedTinyInteger('score');
            $table->string('status', 10)->default('pending'); // pending, same, different
            $table->json('moved')->nullable(); // what "same" joined, so it can be separated again
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['kind', 'left_id', 'right_id']);
            $table->index(['status', 'score']);
        });

        Schema::create('deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('change_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('program_id')->constrained();
            $table->string('field', 30);
            $table->string('ref', 40); // the person or family inside the program
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->string('status', 10)->default('waiting'); // waiting, done, conflict, refused, cancelled
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamps();
            $table->index(['status', 'id']);
        });

        Schema::create('sync_runs', function (Blueprint $table) {
            $table->id();
            $table->json('totals')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['sync_runs', 'deliveries', 'match_reviews', 'source_members', 'source_persons', 'source_families', 'household_person'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('program_user', fn (Blueprint $table) => $table->dropColumn('account'));
    }
};
