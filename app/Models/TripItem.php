<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One scheduled stop in a saved trip.
 */
class TripItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'day_number' => 'integer',
        'position' => 'integer',
    ];

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'content_id');
    }

    public function slotLabel(): string
    {
        return (string) config('trips.slots.'.$this->slot.'.label', ucfirst((string) $this->slot));
    }
}
