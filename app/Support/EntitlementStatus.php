<?php

namespace App\Support;

final class EntitlementStatus
{
    const PENDING = 'pending';

    const ACTIVE = 'active';

    const GRACE = 'grace';

    const EXPIRED = 'expired';

    const SUSPENDED = 'suspended';

    const CANCELLED = 'cancelled';

    public const ALL = [self::PENDING, self::ACTIVE, self::GRACE, self::EXPIRED, self::SUSPENDED, self::CANCELLED];

    /** Status yang dianggap "hidup" (satu per event, dijaga unique index parsial). */
    public const LIVE = [self::PENDING, self::ACTIVE, self::GRACE];

    /** Status "ditugaskan" — entitlement terakhir yang masih berlaku tampilannya (kecuali cancelled). */
    public const ASSIGNED = [self::PENDING, self::ACTIVE, self::GRACE, self::EXPIRED, self::SUSPENDED];

    public const LABELS = [
        self::PENDING => 'Menunggu Aktivasi',
        self::ACTIVE => 'Aktif',
        self::GRACE => 'Masa Tenggang',
        self::EXPIRED => 'Kedaluwarsa',
        self::SUSPENDED => 'Ditangguhkan',
        self::CANCELLED => 'Dibatalkan',
    ];

    /** Peta ke kelas badge yang ada di design system. */
    public const BADGES = [
        self::PENDING => 'badge-orange',
        self::ACTIVE => 'badge-green',
        self::GRACE => 'badge-orange',
        self::EXPIRED => 'badge-red',
        self::SUSPENDED => 'badge-red',
        self::CANCELLED => 'badge-gray',
    ];

    public static function label(string $status): string
    {
        return self::LABELS[$status] ?? $status;
    }

    public static function badge(string $status): string
    {
        return self::BADGES[$status] ?? 'badge-gray';
    }

    public static function blocksOperations(string $status): bool
    {
        return in_array($status, [self::EXPIRED, self::SUSPENDED, self::CANCELLED], true);
    }
}
