<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Guest extends Model
{
    protected $fillable = ['event_id', 'name', 'phone', 'email', 'category', 'quota', 'notes', 'rsvp_status', 'check_in_status', 'qr_token'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(Rsvp::class);
    }

    public function checkIns(): HasMany
    {
        return $this->hasMany(CheckIn::class);
    }
}
