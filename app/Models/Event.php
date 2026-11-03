<?php

namespace App\Models;

use App\Support\EntitlementStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Event extends Model
{
    protected $fillable = [
        'organizer_id', 'name', 'category', 'description', 'starts_at', 'ends_at',
        'venue_name', 'venue_address', 'rsvp_enabled',
        'rsvp_deadline', 'allow_plus_one', 'status',
        'brand_color', 'brand_logo_url',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'rsvp_deadline' => 'datetime',
        'rsvp_enabled' => 'boolean',
        'allow_plus_one' => 'boolean',
    ];

    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    public function staff(): HasMany
    {
        return $this->hasMany(Staff::class);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(EventEntitlement::class);
    }

    /** Entitlement yang ditugaskan ke event (pending/active/grace/expired/suspended), terbaru. */
    public function entitlement(): HasOne
    {
        return $this->hasOne(EventEntitlement::class)
            ->whereIn('status', EntitlementStatus::ASSIGNED)
            ->orderByDesc('id');
    }

    public function entitlementHistory(): HasMany
    {
        return $this->hasMany(EventEntitlement::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function currentPlanName(): string
    {
        return $this->entitlement?->plan_name ?? 'Tanpa paket';
    }

    /** Warna aksen branding yang valid (format #RRGGBB), atau null bila tidak diset. */
    public function brandColor(): ?string
    {
        $value = trim((string) $this->brand_color);

        return preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1 ? $value : null;
    }

    /** URL logo branding yang valid, atau null bila tidak diset. */
    public function brandLogoUrl(): ?string
    {
        $value = trim((string) $this->brand_logo_url);

        return $value !== '' && filter_var($value, FILTER_VALIDATE_URL) ? $value : null;
    }

    /** Basis perhitungan expiry: ends_at, fallback starts_at + 1 hari. */
    public function operationalBaseEnd(): Carbon
    {
        return $this->ends_at
            ? $this->ends_at
            : (clone $this->starts_at)->addDay()->setTime(23, 59);
    }

    /**
     * RSVP dianggap selalu terbuka selama fitur RSVP default aktif (sementara waktu),
     * tanpa peduli nilai rsvp_enabled lama — jadi tidak perlu ditampilkan di form.
     */
    public function rsvpActive(): bool
    {
        return config('eventpass.rsvp_feature_always_on') || (bool) $this->rsvp_enabled;
    }
}
