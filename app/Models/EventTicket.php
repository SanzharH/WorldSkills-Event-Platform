<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class EventTicket extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'cost', 'special_validity'];

    protected function casts(): array
    {
        return [
            'special_validity' => 'array',
            'cost' => 'float',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'ticket_id');
    }

    public function validityType(): ?string
    {
        return $this->special_validity['type'] ?? null;
    }

    /** Last moment the ticket may be bought (for the "date" rule). */
    public function validUntil(): ?Carbon
    {
        if ($this->validityType() !== 'date') {
            return null;
        }
        $value = $this->special_validity['date'];
        $date = Carbon::parse($value);

        // A plain date means "until the end of that day".
        return strlen($value) <= 10 ? $date->endOfDay() : $date;
    }

    /** NULL / "Available until September 1, 2019" / "30 tickets available". */
    public function description(): ?string
    {
        return match ($this->validityType()) {
            'date' => 'Available until '.$this->validUntil()->format('F j, Y'),
            'amount' => $this->special_validity['amount'].' tickets available',
            default => null,
        };
    }

    public function isAvailable(): bool
    {
        return match ($this->validityType()) {
            'date' => now()->lessThanOrEqualTo($this->validUntil()),
            'amount' => $this->registrations()->count() < (int) $this->special_validity['amount'],
            default => true,
        };
    }
}
