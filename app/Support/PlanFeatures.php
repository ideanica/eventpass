<?php

namespace App\Support;

final class PlanFeatures
{
    public const KEYS = [
        'qr_generation',
        'guest_import',
        'guest_export',
        'rsvp',
        'digital_ticket',
        'qr_scanner',
        'manual_checkin',
        'attendance_reports',
        'staff_management',
        'custom_branding',
    ];

    public const LABELS = [
        'qr_generation' => 'Pembuatan QR code tamu',
        'guest_import' => 'Import tamu (CSV)',
        'guest_export' => 'Ekspor tamu (CSV)',
        'rsvp' => 'RSVP publik',
        'digital_ticket' => 'Tiket digital publik',
        'qr_scanner' => 'Scanner QR',
        'manual_checkin' => 'Check-in manual',
        'attendance_reports' => 'Laporan kehadiran',
        'staff_management' => 'Manajemen staf event',
        'custom_branding' => 'Custom branding',
    ];

    public static function label(string $key): string
    {
        return self::LABELS[$key] ?? $key;
    }
}
