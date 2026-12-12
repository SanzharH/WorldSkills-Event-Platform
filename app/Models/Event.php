<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Event extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'slug', 'date'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    public function channels(): HasMany
    {
        return $this->hasMany(Channel::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(EventTicket::class);
    }

    public function rooms(): HasManyThrough
    {
        return $this->hasManyThrough(Room::class, Channel::class);
    }

    public function registrations(): HasManyThrough
    {
        return $this->hasManyThrough(Registration::class, EventTicket::class, 'event_id', 'ticket_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(EventRating::class);
    }

    /** Sessions of this event (event -> channels -> rooms -> sessions). */
    public function sessions()
    {
        return EventSession::query()
            ->whereIn('room_id', $this->rooms()->select('rooms.id'))
            ->orderBy('start');
    }
}
