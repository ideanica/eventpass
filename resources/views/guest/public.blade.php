<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tiket Undangan — {{ $guest->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    @php
        // Custom branding hanya berlaku bila paket event memang memilikinya (Business).
        $branding = (bool) ($entitlement?->hasFeature('custom_branding') ?? false);
        $brandColor = $branding ? $guest->event->brandColor() : null;
        $brandLogo = $branding ? $guest->event->brandLogoUrl() : null;
    @endphp
    <style>
        :root {
            --brand: {{ $brandColor ?? '#3c50e0' }};
            --brand-dark: {{ $brandColor ? 'color-mix(in srgb, '.$brandColor.' 62%, #000)' : '#1e3a8a' }};
            --brand-soft: {{ $brandColor ? 'color-mix(in srgb, '.$brandColor.' 12%, #fff)' : '#eef2ff' }};
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Inter', sans-serif; background: #f1f5f9; min-height: 100vh; padding: 20px 16px; }

        .page-brand { max-width: 520px; margin: 0 auto 20px; display: flex; align-items: center; gap: 10px; }
        .page-brand-icon { width: 38px; height: 38px; background: var(--brand); border-radius: 10px; display: grid; place-items: center; color: #fff; font-size: 16px; overflow: hidden; }
        .page-brand-icon img { width: 100%; height: 100%; object-fit: cover; }
        .page-brand-name { font-size: 18px; font-weight: 700; color: #1c2434; }
        .page-brand-name span { color: #7c8edc; }

        .ticket { max-width: 520px; margin: 0 auto; background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.12); }

        .ticket-header { background: linear-gradient(135deg, var(--brand), var(--brand-dark)); color: #fff; padding: 28px 28px 36px; text-align: center; position: relative; }
        .ticket-header::after { content: ''; position: absolute; bottom: -1px; left: 0; right: 0; height: 44px; background: #fff; border-radius: 50% 50% 0 0 / 44px 44px 0 0; }
        .ticket-event-name { font-size: 22px; font-weight: 700; margin-bottom: 6px; }
        .ticket-event-cat { background: rgba(255,255,255,.2); display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; margin-bottom: 14px; }
        .ticket-event-details { margin-top: 16px; display: flex; justify-content: center; }
        .event-detail-row { display: flex; width: 100%; }
        .event-detail-cell { flex: 1 1 0; min-width: 0; display: flex; flex-direction: column; align-items: center; gap: 4px; padding: 0 10px; text-align: center; }
        .event-detail-cell + .event-detail-cell { border-left: 1px solid rgba(255,255,255,.28); }
        .event-detail-cell i { font-size: 14px; opacity: .85; }
        .event-detail-label { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; opacity: .65; }
        .event-detail-value { font-size: 12.5px; font-weight: 600; line-height: 1.35; overflow-wrap: anywhere; }

        .ticket-body { padding: 8px 28px 24px; }

        .guest-section { text-align: center; padding: 20px 0 18px; border-bottom: 1px dashed #e2e8f0; }
        .guest-title { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; margin-bottom: 4px; }
        .guest-name-big { font-size: 24px; font-weight: 700; color: #1c2434; margin-bottom: 8px; }
        .guest-badges { display: flex; align-items: center; justify-content: center; gap: 8px; }
        .guest-badge { display: inline-flex; align-items: center; gap: 4px; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .badge-category { background: var(--brand-soft); color: var(--brand); }
        .badge-quota { background: #ecfdf3; color: #16a34a; }
        @media (prefers-color-scheme: dark) {
            .badge-category { background: #1e293b; color: #a5f3fc; }
            .badge-quota { background: #0f172a; color: #94a3b8; }
        }

        .qr-section { padding: 20px 0 24px; display: flex; flex-direction: column; align-items: center; }
        .qr-label { font-size: 12px; color: #94a3b8; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 12px; text-align: center; }
        .qr-wrapper { display: flex; align-items: center; justify-content: center; padding: 12px; border: 2px solid #e2e8f0; border-radius: 14px; background: #fff; line-height: 0; }
        .qr-wrapper img, .qr-wrapper svg { width: 200px; height: 200px; display: block; object-fit: contain; }
        .qr-token { font-family: monospace; font-size: 11px; color: #94a3b8; margin-top: 10px; background: #f8fafc; padding: 4px 12px; border-radius: 5px; display: inline-block; text-align: center; }
        .event-description { max-width: 420px; margin: 16px auto 0; font-size: 12.5px; color: #64748b; line-height: 1.6; text-align: center; white-space: pre-line; }
        .qr-actions { display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 16px; flex-wrap: wrap; }
        .qr-btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; padding: 9px 16px; border-radius: 8px; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; border: 1px solid transparent; transition: all .15s; }
        .qr-btn-primary { background: var(--brand); color: #fff; }
        .qr-btn-primary:hover { background: var(--brand-dark); }
        .qr-btn-outline { background: #fff; color: #475569; border-color: #e2e8f0; }
        .qr-btn-outline:hover { background: #f8fafc; border-color: #cbd5e1; }

        .ticket-footer { background: #f8fafc; padding: 16px 28px; display: flex; align-items: center; justify-content: space-between; font-size: 12px; color: #94a3b8; }
        .ticket-footer a { color: var(--brand); font-weight: 600; }

        @media print {
            @page { margin: 10mm; }
            body { background: #fff; padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .page-brand, .qr-actions { display: none !important; }
            .ticket { box-shadow: none; max-width: 137mm; width: 137mm; margin: 0 auto; }
            .guest-section, .qr-section, .ticket-header { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="page-brand">
        <div class="page-brand-icon">
            @if($brandLogo)
                <img src="{{ $brandLogo }}" alt="Logo {{ $guest->event->name }}">
            @else
                <i class="fa-solid fa-ticket"></i>
            @endif
        </div>
        <div class="page-brand-name">Event<span>Pass</span></div>
    </div>

    @if(session('success'))
    <div style="max-width:520px;margin:0 auto 16px;background:#ecfdf3;border:1px solid #abefc6;color:#16a34a;border-radius:10px;padding:10px 14px;font-size:13px;font-weight:600;">
        <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
    </div>
    @endif
    @if(session('error'))
    <div style="max-width:520px;margin:0 auto 16px;background:#fee2e2;border:1px solid #fecaca;color:#b42318;border-radius:10px;padding:10px 14px;font-size:13px;font-weight:600;">
        <i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}
    </div>
    @endif

    <div class="ticket">
        {{-- Header --}}
        <div class="ticket-header">
            <div class="ticket-event-cat">{{ $guest->event->category }}</div>
            <div class="ticket-event-name">{{ $guest->event->name }}</div>
            <div class="ticket-event-details">
                @php
                    $event_start = $guest->event->starts_at;
                    $bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$event_start->month - 1];
                    $tanggal = $event_start->format('d') . ' ' . $bulan . ' ' . $event_start->format('Y');
                    $jam = $event_start->format('H.i');
                    if ($guest->event->ends_at) {
                        $jam .= ' - ' . $guest->event->ends_at->format('H.i');
                    }
                @endphp
                <div class="event-detail-row">
                    <div class="event-detail-cell">
                        <i class="fa-solid fa-calendar"></i>
                        <div class="event-detail-label">Tanggal</div>
                        <div class="event-detail-value">{{ $tanggal }}</div>
                    </div>
                    <div class="event-detail-cell">
                        <i class="fa-solid fa-clock"></i>
                        <div class="event-detail-label">Waktu</div>
                        <div class="event-detail-value">{{ $jam }} WIB</div>
                    </div>
                    @if($guest->event->venue_name)
                    <div class="event-detail-cell">
                        <i class="fa-solid fa-location-dot"></i>
                        <div class="event-detail-label">Lokasi</div>
                        <div class="event-detail-value">{{ $guest->event->venue_name }}</div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Body --}}
        <div class="ticket-body">
            @php $ent = $entitlement ?? null; @endphp
            @if($ent && $ent->blocksOperations())
            <div style="margin:12px 0 0;background:var(--red-bg,#fee2e2);border:1px solid #fecaca;color:#b42318;border-radius:10px;padding:10px 14px;font-size:12.5px;font-weight:600;text-align:center;">
                <i class="fa-solid fa-circle-info"></i>
                Masa akses event ini {{ $ent->statusLabel() === 'Ditangguhkan' ? 'sedang ditangguhkan' : 'sudah berakhir' }} — tetap bawa tiket ini, konfirmasi ke panitia jika diperlukan.
            </div>
            @endif

            {{-- Guest info --}}
            <div class="guest-section">
                <div class="guest-title">Tamu Undangan</div>
                <div class="guest-name-big">{{ $guest->name }}</div>
                <div class="guest-badges">
                    <span class="guest-badge badge-category"><i class="fa-solid fa-star"></i> {{ $guest->category }}</span>
                    <span class="guest-badge badge-quota"><i class="fa-solid fa-users"></i> {{ $guest->quota }} orang</span>
                    @if($guest->rsvp_status === 'attending')
                        <span class="guest-badge" style="background:var(--brand);color:var(--light);"><i class="fa-solid fa-circle-check"></i> Hadir</span>
                    @elseif($guest->rsvp_status === 'declined')
                        <span class="guest-badge" style="background:#dc2626;color:#fff;"><i class="fa-solid fa-circle-xmark"></i> Berhalangan</span>
                    @endif
                </div>
            </div>

            {{-- QR Code --}}
            <div class="qr-section">
                <div class="qr-label">Tunjukkan QR ini saat check-in</div>
                <div class="qr-wrapper">
                    <img src="{{ route('guests.qr.public', $guest->qr_token) }}" alt="QR Code {{ $guest->name }}">
                </div>
                <div class="qr-token">{{ $guest->qr_token }}</div>
                @if($guest->event->description)
                <div class="event-description">{{ $guest->event->description }}</div>
                @endif
                <div class="qr-actions">
                    @if($guest->event->rsvpActive() && ($entitlement?->hasFeature('rsvp') ?? true))
                    <a href="{{ route('rsvp.form', $guest->qr_token) }}" class="qr-btn qr-btn-primary">
                        <i class="fa-solid fa-envelope-circle-check"></i> Konfirmasi Kehadiran
                    </a>
                    @endif
                    <a href="{{ route('guests.qr.public.download', $guest->qr_token) }}" class="qr-btn qr-btn-primary">
                        <i class="fa-solid fa-download"></i> Unduh QR
                    </a>
                    <button type="button" class="qr-btn qr-btn-outline" onclick="window.print()">
                        <i class="fa-solid fa-print"></i> Cetak
                    </button>
                </div>
            </div>
        </div>

        {{-- Footer --}}
        <div class="ticket-footer">
            <span><i class="fa-solid fa-shield-check"></i> Tiket Resmi</span>
            <span>ID: #{{ $guest->id }}</span>
        </div>
    </div>
</body>
</html>
