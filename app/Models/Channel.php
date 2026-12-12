<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Channel extends Model
{
    public $timestamps = false;

    protected $fillable = ['name'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }

    public function sessions(): HasManyThrough
    {
        return $this->hasManyThrough(EventSession::class, Room::class);
    }
}
