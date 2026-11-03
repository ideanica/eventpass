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
        'venue_name', 'venue_address', 'invitation_url', 'rsvp_enabled',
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
        if ($this->ends_at) {
            return $this->ends_at;
        }

        // Fallback: starts_at + 1 hari bila ends_at tidak diset.
        // Guard null agar tidak crash pada event draft tanpa tanggal.
        $starts = $this->starts_at ?? Carbon::now();

        return (clone $starts)->addDay()->setTime(23, 59);
    }

    /**
     * RSVP dianggap selalu terbuka selama fitur RSVP default aktif (sementara waktu),
     * tanpa peduli nilai rsvp_enabled lama — jadi tidak perlu ditampilkan di form.
     */
    public function rsvpActive(): bool
    {
        return config('eventpass.rsvp_feature_always_on') || (bool) $this->rsvp_enabled;
    }

    /**
     * Hitung status event yang seharusnya berdasarkan waktu sekarang.
     *
     * Dipakai oleh SyncEventStatuses command dan EntitlementService::decide() sebagai fallback.
     * Tidak menyimpan ke database — hanya mengembalikan string status.
     *
     * Mengembalikan null bila status tidak perlu berubah atau tidak bisa ditentukan.
     */
    public function computeAutoStatus(): ?string
    {
        $now = \Carbon\Carbon::now();
        $starts = $this->starts_at;
        $ends = $this->ends_at;

        if ($starts === null || $this->status === 'archived') {
            return null;
        }

        if ($now->lt($starts)) {
            // Belum mulai → upcoming (hanya jika sudah ada entitlement / dipublikasi)
            if ($this->status === 'draft' && $this->entitlement !== null) {
                return 'upcoming';
            }

            return null;
        }

        // Tentukan batas akhir efektif: ends_at bila diset, atau starts_at + 1 hari
        // (sesuai operationalBaseEnd, agar konsisten dengan perhitungan expiry entitlement).
        $effectiveEnd = $ends ?? (clone $starts)->addDay()->setTime(23, 59);

        if ($now->lte($effectiveEnd)) {
            // Sedang berlangsung
            if (in_array($this->status, ['draft', 'upcoming'], true)) {
                return 'ongoing';
            }

            return null;
        }

        // Sudah selesai
        if (in_array($this->status, ['draft', 'upcoming', 'ongoing'], true)) {
            return 'completed';
        }

        return null;
    }
}
