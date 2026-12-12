<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionRating extends Model
{
    public $timestamps = false;

    protected $fillable = ['attendee_id', 'session_id', 'rating', 'rated_at'];

    protected function casts(): array
    {
        return ['rated_at' => 'datetime', 'rating' => 'integer'];
    }

    public function attendee(): BelongsTo
    {
        return $this->belongsTo(Attendee::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(EventSession::class, 'session_id');
    }
}
