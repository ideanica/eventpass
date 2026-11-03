<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Transaction extends Model
{
    public const TYPES = [
        'plan_purchase', 'plan_upgrade', 'event_extension',
        'admin_assignment', 'refund', 'cancellation',
    ];

    public const STATUSES = ['pending', 'completed', 'failed', 'cancelled'];

    public const TYPE_LABELS = [
        'plan_purchase' => 'Pembelian Plan',
        'plan_upgrade' => 'Upgrade Plan',
        'event_extension' => 'Perpanjangan Akses Event',
        'admin_assignment' => 'Penugasan Admin',
        'refund' => 'Refund',
        'cancellation' => 'Pembatalan',
    ];

    public const STATUS_LABELS = [
        'pending' => 'Menunggu Konfirmasi Admin',
        'completed' => 'Selesai',
        'failed' => 'Gagal',
        'cancelled' => 'Dibatalkan',
    ];

    protected $fillable = [
        'reference', 'organizer_id', 'event_id', 'event_name_snapshot',
        'entitlement_id', 'plan_id', 'plan_name_snapshot', 'plan_price_snapshot',
        'transaction_type', 'amount', 'currency', 'status', 'duration_days',
        'payment_gateway', 'gateway_reference', 'completed_at', 'created_by_user_id', 'notes',
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'amount' => 'integer',
        'plan_price_snapshot' => 'integer',
        'duration_days' => 'integer',
    ];

    public function organizer(): BelongsTo
    {
        return $this->belongsTo(Organizer::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function entitlement(): BelongsTo
    {
        return $this->belongsTo(EventEntitlement::class, 'entitlement_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public static function generateReference(): string
    {
        return 'TRX-'.strtoupper(Str::random(12));
    }

    public function isSimulated(): bool
    {
        return $this->payment_gateway === 'simulated';
    }

    public function typeLabel(): string
    {
        return self::TYPE_LABELS[$this->transaction_type] ?? $this->transaction_type;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function badgeClass(): string
    {
        return match ($this->status) {
            'completed' => 'badge-green',
            'pending' => 'badge-orange',
            'failed' => 'badge-red',
            'cancelled' => 'badge-gray',
            default => 'badge-gray',
        };
    }

    public function amountLabel(): string
    {
        return (int) $this->amount === 0 ? 'Tanpa tagihan' : Money::format((int) $this->amount, $this->currency ?: 'IDR');
    }
}
