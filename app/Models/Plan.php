<?php

namespace App\Models;

use App\Support\Money;
use App\Support\PlanFeatures;
use App\Support\PlanLimits;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'name', 'slug', 'description', 'long_description', 'max_guests',
        'price', 'currency', 'billing_type', 'status', 'display_order',
        'max_invitations', 'max_attendees', 'max_staff', 'max_event_duration_days',
        'max_qr_codes', 'max_rsvp_submissions', 'max_checkin_attendees',
        'qr_generation', 'guest_import', 'guest_export', 'rsvp', 'digital_ticket',
        'qr_scanner', 'manual_checkin', 'attendance_reports', 'staff_management', 'custom_branding',
        'validity_type', 'validity_duration_days', 'grace_period_hours',
        'allow_extension', 'post_event_access_duration_days', 'extra_config',
    ];

    protected $casts = [
        'price' => 'integer',
        'display_order' => 'integer',
        'max_guests' => 'integer',
        'validity_duration_days' => 'integer',
        'grace_period_hours' => 'integer',
        'post_event_access_duration_days' => 'integer',
        'allow_extension' => 'boolean',
        'extra_config' => 'array',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function entitlements(): HasMany
    {
        return $this->hasMany(EventEntitlement::class);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', 'active')->orderBy('display_order')->orderBy('id');
    }

    /** NULL = tanpa batas. 0 lama pada max_guests berarti unlimited. */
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

    public function isUnlimited(): bool
    {
        return (int) $this->max_guests === 0;
    }

    public function isActiveForSale(): bool
    {
        return $this->status === 'active';
    }

    public function isArchived(): bool
    {
        return $this->status === 'archived';
    }

    public function priceLabel(): string
    {
        return (int) $this->price === 0
            ? 'Gratis'
            : Money::format((int) $this->price, $this->currency ?: 'IDR');
    }

    public function validityLabel(): string
    {
        return match ($this->validity_type) {
            'perpetual' => 'Permanen (tanpa kedaluwarsa)',
            'fixed_days' => 'Berlaku '.(int) $this->validity_duration_days.' hari sejak aktivasi',
            default => 'Sampai '.(int) ($this->post_event_access_duration_days ?? 7).' hari setelah event berakhir',
        };
    }

    /** Kolom snapshot plan — dipakai EventEntitlement::snapshotFromPlan(). */
    public function snapshotColumns(): array
    {
        $snapshot = [
            'plan_id' => $this->id,
            'plan_name' => $this->name,
            'plan_slug' => $this->slug,
            'plan_price_snapshot' => (int) $this->price,
            'plan_currency_snapshot' => $this->currency ?: 'IDR',
            'plan_billing_type_snapshot' => $this->billing_type ?: 'per_event',
            'validity_type' => $this->validity_type ?: 'event_grace',
            'validity_duration_days' => $this->validity_duration_days,
            'grace_period_hours' => $this->grace_period_hours,
            'allow_extension' => $this->allow_extension,
            'post_event_access_duration_days' => $this->post_event_access_duration_days,
        ];

        foreach (PlanLimits::KEYS as $key) {
            $snapshot[$key] = $this->limit($key);
        }
        foreach (PlanFeatures::KEYS as $key) {
            $snapshot[$key] = $this->hasFeature($key);
        }

        return $snapshot;
    }
}
