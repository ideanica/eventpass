<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckIn extends Model
{
    protected $table = 'check_ins';

    protected $fillable = ['guest_id', 'staff_id', 'attendees', 'checked_in_at', 'manual_reason'];

    protected $casts = ['checked_in_at' => 'datetime'];

    public function guest()
    {
        return $this->belongsTo(Guest::class);
    }

    public function staff()
    {
        return $this->belongsTo(Staff::class);
    }
}
