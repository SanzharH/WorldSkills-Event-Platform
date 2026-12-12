<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Schema of the provided db-dump.sql, written portably so it runs on
 * SQLite as well as MySQL. Column names, types and foreign keys mirror the dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 45);
            $table->string('slug', 45);
            $table->string('email', 255)->nullable();
            $table->string('password_hash', 255);
        });

        Schema::create('attendees', function (Blueprint $table) {
            $table->increments('id');
            $table->string('firstname', 45);
            $table->string('lastname', 45);
            $table->string('username', 45);
            $table->string('email', 255);
            $table->string('registration_code', 6);
            $table->string('login_token', 255)->nullable();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('organizer_id')->index('fk_events_organizers1_idx');
            $table->string('name', 45)->nullable();
            $table->string('slug', 45)->nullable();
            $table->date('date')->nullable();
            $table->foreign('organizer_id', 'fk_events_organizers1')->references('id')->on('organizers');
        });

        Schema::create('channels', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('event_id')->index('fk_channels_events1_idx');
            $table->string('name', 45)->nullable();
            $table->foreign('event_id', 'fk_channels_events1')->references('id')->on('events');
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('channel_id')->index('fk_rooms_channels1_idx');
            $table->string('name', 45)->nullable();
            $table->integer('capacity')->nullable();
            $table->foreign('channel_id', 'fk_rooms_channels1')->references('id')->on('channels');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('room_id')->index('fk_sessions_rooms1_idx');
            $table->string('title', 255);
            $table->mediumText('description')->nullable();
            $table->string('speaker', 45)->nullable();
            $table->dateTime('start');
            $table->dateTime('end');
            $table->enum('type', ['talk', 'workshop']);
            $table->decimal('cost', 9, 2)->nullable();
            $table->foreign('room_id', 'fk_sessions_rooms1')->references('id')->on('rooms');
        });

        Schema::create('event_tickets', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('event_id')->index('fk_tickets_events_idx');
            $table->string('name', 45)->nullable();
            $table->decimal('cost', 9, 2)->nullable();
            $table->string('special_validity', 255)->nullable();
            $table->foreign('event_id', 'fk_tickets_events')->references('id')->on('events');
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('attendee_id')->index('fk_registrations_attendees1_idx');
            $table->unsignedInteger('ticket_id')->index('fk_registrations_tickets1_idx');
            $table->dateTime('registration_time')->nullable();
            $table->foreign('attendee_id', 'fk_registrations_attendees1')->references('id')->on('attendees');
            $table->foreign('ticket_id', 'fk_registrations_tickets1')->references('id')->on('event_tickets');
        });

        Schema::create('session_registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('registration_id')->index('fk_registrations_has_sessions_registrations1_idx');
            $table->unsignedInteger('session_id')->index('fk_registrations_has_sessions_sessions1_idx');
            $table->foreign('registration_id', 'fk_registrations_has_sessions_registrations1')->references('id')->on('registrations');
            $table->foreign('session_id', 'fk_registrations_has_sessions_sessions1')->references('id')->on('sessions');
        });
    }

    public function down(): void
    {
        foreach (['session_registrations', 'registrations', 'event_tickets', 'sessions', 'rooms', 'channels', 'events', 'attendees', 'organizers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
