<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRating extends Model
{
    public $timestamps = false;

    protected $fillable = ['attendee_id', 'event_id', 'rating', 'comment', 'rated_at'];

    protected function casts(): array
    {
        return ['rated_at' => 'datetime', 'rating' => 'integer'];
    }

    public function attendee(): BelongsTo
    {
        return $this->belongsTo(Attendee::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
