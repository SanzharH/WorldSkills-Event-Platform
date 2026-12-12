<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Organizer extends Authenticatable
{
    public $timestamps = false;

    protected $fillable = ['name', 'slug', 'email', 'password_hash'];

    protected $hidden = ['password_hash'];

    /** The dump has no remember_token column. */
    protected $rememberTokenName = '';

    public function getAuthPasswordName(): string
    {
        return 'password_hash';
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
