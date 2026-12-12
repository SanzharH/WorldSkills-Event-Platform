<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Task 1.1: event ratings and session ratings (3NF).
 * Every non-key column depends only on the surrogate key; the natural key
 * (attendee, event|session) is enforced as unique, so one rating per attendee.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_ratings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('attendee_id');
            $table->unsignedInteger('event_id');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->dateTime('rated_at');
            $table->unique(['attendee_id', 'event_id']);
            $table->index('event_id');
            $table->foreign('attendee_id')->references('id')->on('attendees');
            $table->foreign('event_id')->references('id')->on('events');
        });

        Schema::create('session_ratings', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('attendee_id');
            $table->unsignedInteger('session_id');
            $table->unsignedTinyInteger('rating');
            $table->dateTime('rated_at');
            $table->unique(['attendee_id', 'session_id']);
            $table->index('session_id');
            $table->foreign('attendee_id')->references('id')->on('attendees');
            $table->foreign('session_id')->references('id')->on('sessions');
        });

        // Rating must be an integer 1..5. SQLite only supports CHECK at create
        // time, so on SQLite we enforce it with triggers; MySQL gets a CHECK.
        foreach (['event_ratings', 'session_ratings'] as $table) {
            if (DB::getDriverName() === 'sqlite') {
                foreach (['INSERT', 'UPDATE'] as $op) {
                    $name = strtolower("{$table}_rating_check_{$op}");
                    DB::unprepared("CREATE TRIGGER {$name} BEFORE {$op} ON {$table}
                        WHEN NEW.rating < 1 OR NEW.rating > 5
                        BEGIN SELECT RAISE(ABORT, 'rating must be between 1 and 5'); END;");
                }
            } else {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_rating_check CHECK (rating BETWEEN 1 AND 5)");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('session_ratings');
        Schema::dropIfExists('event_ratings');
    }
};
