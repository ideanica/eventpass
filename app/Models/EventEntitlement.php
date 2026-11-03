<?php

namespace App\Models;

use App\Support\EntitlementStatus;
use App\Support\PlanFeatures;
use App\Support\PlanLimits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventEntitlement extends Model
{
    protected $fillable = [
        'event_id', 'organizer_id', 'plan_id', 'parent_entitlement_id', 'allocation_source',
        'plan_name', 'plan_slug', 'plan_price_snapshot', 'plan_currency_snapshot', 'plan_billing_type_snapshot',
        'max_invitations', 'max_attendees', 'max_staff', 'max_event_duration_days',
        'max_qr_codes', 'max_rsvp_submissions', 'max_checkin_attendees',
        'qr_generation', 'guest_import', 'guest_export', 'rsvp', 'digital_ticket',
        'qr_scanner', 'manual_checkin', 'attendance_reports', 'staff_management', 'custom_branding',
        'validity_type', 'validity_duration_days', 'grace_period_hours', 'allow_extension',
        'post_event_access_duration_days',
        'status', 'activation_type', 'activated_at', 'expires_at', 'grace_ends_at',
        'extended_count', 'last_extended_at', 'payment_status', 'transaction_id',
        'assigned_by_user_id', 'suspended_reason', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'activated_at' => 'datetime',
            'expires_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'last_extended_at' => 'datetime',
            'allow_extension' => 'boolean',
            'plan_price_snapshot' => 'integer',
            'extended_count' => 'integer',
        ]
        + array_fill_keys(PlanLimits::KEYS, 'integer')
        + array_fill_keys(PlanFeatures::KEYS, 'boolean');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_entitlement_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_entitlement_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_user_id');
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->whereIn('status', EntitlementStatus::LIVE);
    }

    public function scopeHistory(Builder $query): Builder
    {
        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    public function limit(string $key): ?int
    {
        $value = $this->{$key};

        return $value === null ? null : (int) $value;
    }

    public function hasFeature(string $key): bool
    {
        if ($key === 'rsvp' && config('eventpass.rsvp_feature_always_on')) {
            return true;
        }

        return (bool) ($this->{$key} ?? false);
    }

    public function isPerpetual(): bool
    {
        return $this->validity_type === 'perpetual' || $this->expires_at === null;
    }

    /**
     * Sumber kebenaran tunggal status: dihitung dari waktu, bukan kolom mentah.
     */
    public function effectiveStatus(?string $reason = null): string
    {
        $reason = $reason ?: $this->status;

        if (in_array($reason, [EntitlementStatus::SUSPENDED, EntitlementStatus::CANCELLED, EntitlementStatus::PENDING], true)) {
            return $reason;
        }

        $now = now();

        if ($this->isPerpetual()) {
            return EntitlementStatus::ACTIVE;
        }
        if ($this->expires_at !== null && $now->lessThan($this->expires_at)) {
            return EntitlementStatus::ACTIVE;
        }
        if ($this->grace_ends_at !== null && $now->lessThan($this->grace_ends_at)) {
            return EntitlementStatus::GRACE;
        }

        return EntitlementStatus::EXPIRED;
    }

    public function isActive(): bool
    {
        return $this->effectiveStatus() === EntitlementStatus::ACTIVE;
    }

    public function isInGrace(): bool
    {
        return $this->effectiveStatus() === EntitlementStatus::GRACE;
    }

    public function isExpired(): bool
    {
        return $this->effectiveStatus() === EntitlementStatus::EXPIRED;
    }

    public function blocksOperations(): bool
    {
        return EntitlementStatus::blocksOperations($this->effectiveStatus());
    }

    public function statusLabel(): string
    {
        return EntitlementStatus::label($this->effectiveStatus());
    }

    public function statusBadge(): string
    {
        return EntitlementStatus::badge($this->effectiveStatus());
    }

    public function daysRemaining(): ?int
    {
        if ($this->isPerpetual()) {
            return null;
        }
        $reference = $this->grace_ends_at ?? $this->expires_at;
        if ($reference === null) {
            return null;
        }

        $now = now();

        return (int) max(0, ceil($now->diffInHours($reference, false) / 24));
    }

    public static function snapshotFromPlan(Plan $plan, array $overrides = []): array
    {
        return array_merge($plan->snapshotColumns(), $overrides);
    }
}
