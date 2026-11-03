<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Organizer extends Model
{
    protected $fillable = ['name', 'email', 'plan', 'user_id'];

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function entitlements(): HasManyThrough
    {
        return $this->hasManyThrough(EventEntitlement::class, Event::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Nama akun member pemilik organizer (bukan nama badan usaha). */
    public function memberName(): string
    {
        return $this->user?->name ?: $this->name;
    }
}
