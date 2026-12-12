<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A conference session (table "sessions"). Named EventSession to avoid
 * confusion with HTTP sessions.
 */
class EventSession extends Model
{
    protected $table = 'sessions';

    public $timestamps = false;

    protected $fillable = ['room_id', 'title', 'description', 'speaker', 'start', 'end', 'type', 'cost'];

    protected function casts(): array
    {
        return [
            'start' => 'datetime',
            'end' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function registrations(): BelongsToMany
    {
        return $this->belongsToMany(Registration::class, 'session_registrations', 'session_id', 'registration_id');
    }

    public function ratings(): HasMany
    {
        return $this->hasMany(SessionRating::class, 'session_id');
    }

    /**
     * True when another session in the same room overlaps [start, end).
     */
    public static function roomIsBooked(int $roomId, string $start, string $end, ?int $ignoreId = null): bool
    {
        return static::query()
            ->where('room_id', $roomId)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('start', '<', $end)
            ->where('end', '>', $start)
            ->exists();
    }
}
