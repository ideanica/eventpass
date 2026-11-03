<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rsvp extends Model
{
    protected $fillable = ['guest_id', 'status', 'attendees', 'message', 'responded_at'];

    protected $casts = ['responded_at' => 'datetime'];

    public function guest()
    {
        return $this->belongsTo(Guest::class);
    }
}
