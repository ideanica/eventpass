<?php

namespace App\Support;

final class PlanLimits
{
    public const KEYS = [
        'max_invitations',
        'max_attendees',
        'max_staff',
        'max_event_duration_days',
        'max_qr_codes',
        'max_rsvp_submissions',
        'max_checkin_attendees',
    ];

    public const LABELS = [
        'max_invitations' => 'Maksimal undangan (tamu)',
        'max_attendees' => 'Maksimal peserta (total kuota)',
        'max_staff' => 'Maksimal staf',
        'max_event_duration_days' => 'Maksimal durasi event (hari)',
        'max_qr_codes' => 'Maksimal QR code',
        'max_rsvp_submissions' => 'Maksimal submisi RSVP',
        'max_checkin_attendees' => 'Maksimal peserta check-in',
    ];

    public const USAGE_KEYS = [
        'max_invitations',
        'max_attendees',
        'max_staff',
        'max_qr_codes',
        'max_rsvp_submissions',
        'max_checkin_attendees',
    ];

    public const USAGE_LABELS = [
        'max_invitations' => 'Undangan',
        'max_attendees' => 'Kapasitas peserta',
        'max_staff' => 'Staf',
        'max_qr_codes' => 'QR code',
        'max_rsvp_submissions' => 'Submisi RSVP',
        'max_checkin_attendees' => 'Peserta check-in',
    ];

    public static function label(string $key): string
    {
        return self::LABELS[$key] ?? $key;
    }
}
