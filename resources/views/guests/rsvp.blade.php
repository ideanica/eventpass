<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Kehadiran — {{ $guest->event->name }}</title>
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
        .rsvp-card { max-width: 520px; margin: 0 auto; background: #fff; border-radius: 20px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,.12); }
        .rsvp-header { background: linear-gradient(135deg, var(--brand), var(--brand-dark)); color: #fff; padding: 26px 28px; text-align: center; }
        .rsvp-header h1 { font-size: 20px; font-weight: 700; margin-bottom: 6px; }
        .rsvp-header p { font-size: 13px; opacity: .85; }
        .rsvp-body { padding: 24px 28px 28px; }
        .guest-line { text-align: center; margin-bottom: 18px; }
        .guest-line .label { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #94a3b8; }
        .guest-line .name { font-size: 20px; font-weight: 700; color: #1c2434; }
        .current-status { text-align: center; margin-bottom: 18px; font-size: 13px; }
        .pill { display: inline-block; padding: 5px 14px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .pill-pending { background: #fef3c7; color: #b45309; }
        .pill-attending { background: #ecfdf3; color: #16a34a; }
        .pill-declined { background: #fee2e2; color: #dc2626; }
        .form-group { margin-bottom: 16px; }
        .form-label { display: block; font-size: 13px; font-weight: 600; color: #1c2434; margin-bottom: 6px; }
        .radio-row { display: flex; gap: 10px; }
        .radio-opt { flex: 1; }
        .radio-opt input { position: absolute; opacity: 0; }
        .radio-opt label { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 14px 10px; border: 2px solid #e2e8f0; border-radius: 12px; cursor: pointer; font-size: 13px; font-weight: 600; color: #475569; transition: all .15s; text-align: center; }
        .radio-opt label i { font-size: 18px; }
        .radio-opt input:checked + label { border-color: var(--brand); background: var(--brand-soft); color: var(--brand); }
        .radio-opt.opt-declinado input:checked + label { border-color: #dc2626; background: #fef2f2; color: #dc2626; }
        input[type=number], textarea { width: 100%; padding: 10px 12px; border: 2px solid #e2e8f0; border-radius: 10px; font-family: inherit; font-size: 14px; color: #1c2434; }
        input[type=number]:focus, textarea:focus { outline: none; border-color: var(--brand); }
        .hint { font-size: 12px; color: #94a3b8; margin-top: 5px; }
        .error { font-size: 12px; color: #dc2626; margin-top: 5px; }
        .btn-submit { width: 100%; padding: 13px; border: none; border-radius: 10px; background: var(--brand); color: #fff; font-family: inherit; font-size: 14px; font-weight: 700; cursor: pointer; margin-top: 6px; }
        .btn-submit:hover { background: var(--brand-dark); }
        .back-link { display: block; text-align: center; margin-top: 14px; font-size: 13px; color: var(--brand); text-decoration: none; font-weight: 600; }
        .deadline { text-align: center; font-size: 12px; color: #64748b; margin-bottom: 16px; }
    </style>
</head>
<body>
    <div class="page-brand">
        <div class="page-brand-icon">
            @if($brandLogo)
                <img src="{{ $brandLogo }}" alt="Logo {{ $guest->event->name }}">
            @else
                <i class="fa-solid fa-envelope-open-text"></i>
            @endif
        </div>
        <div class="page-brand-name">Event<span>Pass</span></div>
    </div>

    <div class="rsvp-card">
        <div class="rsvp-header">
            <h1>Konfirmasi Kehadiran</h1>
            <p>{{ $guest->event->name }}</p>
        </div>
        <div class="rsvp-body">
            @if(session('error'))
            <div style="background:#fee2e2;border:1px solid #fecaca;color:#b42318;border-radius:10px;padding:10px 14px;font-size:13px;font-weight:600;margin-bottom:16px;">
                <i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}
            </div>
            @endif
            <div class="guest-line">
                <div class="label">Tamu Undangan</div>
                <div class="name">{{ $guest->name }}</div>
            </div>

            @php $label = ['pending' => 'Belum merespons', 'attending' => 'Hadir', 'declined' => 'Berhalangan']; @endphp
            <div class="current-status">
                Status saat ini:
                <span class="pill pill-{{ $guest->rsvp_status }}">{{ $label[$guest->rsvp_status] ?? $guest->rsvp_status }}</span>
            </div>

            @if($guest->event->rsvp_deadline)
            <div class="deadline"><i class="fa-regular fa-clock"></i> Batas RSVP: {{ $guest->event->rsvp_deadline->format('d M Y H.i') }} WIB</div>
            @endif

            <form method="POST" action="{{ route('rsvp.submit', $guest->qr_token) }}">
                @csrf
                <div class="form-group">
                    <label class="form-label">Respon Anda</label>
                    <div class="radio-row">
                        <div class="radio-opt">
                            <input type="radio" name="status" id="rsvp-yes" value="attending" @checked(old('status', $guest->rsvp_status) === 'attending')>
                            <label for="rsvp-yes"><i class="fa-solid fa-face-smile"></i> Hadir</label>
                        </div>
                        <div class="radio-opt opt-declinado">
                            <input type="radio" name="status" id="rsvp-no" value="declined" @checked(old('status') === 'declined')>
                            <label for="rsvp-no"><i class="fa-solid fa-face-frown"></i> Berhalangan</label>
                        </div>
                    </div>
                    @error('status')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group" id="attendees-group">
                    <label class="form-label" for="attendees">Jumlah Orang</label>
                    <input type="number" name="attendees" id="attendees" min="1"
                        max="{{ $guest->quota + ($guest->event->allow_plus_one ? 1 : 0) }}"
                        value="{{ old('attendees', $guest->quota) }}">
                    <div class="hint">
                        Kuota undangan: {{ $guest->quota }} orang
                        @if($guest->event->allow_plus_one) + memungkinkan 1 pendamping @endif
                    </div>
                    @error('attendees')<div class="error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label" for="message">Pesan untuk Panitia (opsional)</label>
                    <textarea name="message" id="message" rows="3" placeholder="Contoh: mohon maaf datang terlambat...">{{ old('message') }}</textarea>
                    @error('message')<div class="error">{{ $message }}</div>@enderror
                </div>

                <button type="submit" class="btn-submit"><i class="fa-solid fa-paper-plane"></i> Kirim Konfirmasi</button>
            </form>

            <a class="back-link" href="{{ route('guest.public', $guest->qr_token) }}">
                <i class="fa-solid fa-arrow-left"></i> Kembali ke Tiket
            </a>
        </div>
    </div>

    <script>
        function toggleAttendees() {
            var declined = document.getElementById('rsvp-no').checked;
            document.getElementById('attendees-group').style.display = declined ? 'none' : '';
        }
        document.getElementById('rsvp-yes').addEventListener('change', toggleAttendees);
        document.getElementById('rsvp-no').addEventListener('change', toggleAttendees);
        toggleAttendees();
    </script>
</body>
</html>
