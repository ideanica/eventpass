<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EventPass — Kelola Event &amp; Check-in Tamu</title>
    <meta name="description" content="EventPass: platform manajemen event dengan undangan digital, RSVP, QR code, dan scanner check-in.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary: #4f46e5;
            --primary-soft: #eef2ff;
            --text: #0f172a;
            --text-2: #475569;
            --muted: #64748b;
            --hairline: #e2e8f0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Urbanist', sans-serif;
            background: #fff;
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }
        a { text-decoration: none; color: inherit; }
        .container { max-width: 1080px; margin: 0 auto; padding: 0 24px; }

        /* ===== NAV ===== */
        .nav { position: absolute; top: 0; left: 0; right: 0; z-index: 10; }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; padding: 22px 0; }
        .brand { display: flex; align-items: center; gap: 9px; }
        .brand-mark { width: 30px; height: 30px; border-radius: 8px; background: var(--primary); display: grid; place-items: center; }
        .brand-mark i { color: #fff; font-size: 13px; }
        .brand-name { font-size: 19px; font-weight: 800; letter-spacing: -.02em; }
        .brand-name span { color: var(--primary); }
        .nav-links { display: flex; align-items: center; gap: 6px; }
        .nav-links a.link { padding: 8px 14px; font-size: 14.5px; font-weight: 600; color: var(--text-2); border-radius: 8px; transition: color .2s, background .2s; }
        .nav-links a.link:hover { color: var(--primary); background: var(--primary-soft); }
        .btn { position: relative; display: inline-flex; align-items: center; justify-content: center; gap: 9px; height: 42px; padding: 0 22px; border-radius: 999px; font-size: 15px; font-weight: 700; transition: transform .15s, box-shadow .2s, background .2s; cursor: pointer; }
        .btn.primary { background: var(--primary); color: #fff; box-shadow: 0 8px 20px -8px rgba(79, 70, 229, .55); }
        .btn.primary:hover { transform: translateY(-1px); box-shadow: 0 12px 26px -8px rgba(79, 70, 229, .6); }
        .btn.ghost { background: transparent; color: var(--text-2); border: 1px solid var(--hairline); }
        .btn.ghost:hover { border-color: #cbd5e1; background: #f8fafc; color: var(--text); }
        .btn.sm { height: 36px; padding: 0 18px; font-size: 14px; }

        /* ===== HERO ===== */
        .hero { position: relative; padding-top: 168px; padding-bottom: 72px; text-align: center; overflow: hidden; }
        .hero-wash { position: absolute; inset: 0; z-index: -1; background:
            radial-gradient(600px 340px at 50% -60px, rgba(79, 70, 229, .08), transparent 70%),
            radial-gradient(520px 300px at 82% 40px, rgba(34, 211, 238, .05), transparent 70%); }
        .eyebrow { display: inline-flex; align-items: center; gap: 8px; padding: 7px 16px; border-radius: 999px; background: var(--primary-soft); color: var(--primary); font-size: 13px; font-weight: 700; letter-spacing: .01em; }
        .eyebrow::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--primary); }
        .hero h1 { margin: 26px auto 0; max-width: 760px; font-size: clamp(36px, 6.5vw, 60px); line-height: 1.08; font-weight: 800; letter-spacing: -.035em; text-wrap: balance; }
        .hero h1 em { font-style: normal; color: var(--primary); }
        .hero p.lead { margin: 22px auto 0; max-width: 560px; font-size: 17px; line-height: 1.65; color: var(--muted); }
        .hero-cta { margin-top: 38px; display: flex; flex-wrap: wrap; justify-content: center; gap: 14px; }

        /* ===== PERKS ===== */
        .perks { margin-top: 64px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
        .perk { padding: 24px 22px; text-align: left; border: 1px solid var(--hairline); border-radius: 16px; background: #fff; transition: box-shadow .2s, border-color .2s, transform .2s; }
        .perk:hover { border-color: #cbd5e1; box-shadow: 0 16px 32px -20px rgba(15, 23, 42, .22); transform: translateY(-2px); }
        .perk-icon { width: 42px; height: 42px; border-radius: 12px; display: grid; place-items: center; font-size: 16px; }
        .perk-icon.invite { background: var(--primary-soft); color: var(--primary); }
        .perk-icon.speed { background: #ecfeff; color: #0891b2; }
        .perk-icon.heart { background: #fdf2f8; color: #db2777; }
        .perk h6 { margin-top: 16px; font-size: 15.5px; font-weight: 700; color: var(--text); }
        .perk p { margin-top: 5px; font-size: 14px; line-height: 1.55; color: var(--muted); }

        /* ===== PLANS ===== */
        .plans { margin-top: 80px; padding-bottom: 96px; }
        .plans-head { text-align: center; }
        .plans-head h2 { margin-top: 16px; font-size: clamp(26px, 4vw, 34px); font-weight: 800; letter-spacing: -.03em; }
        .plans-head p { margin-top: 10px; font-size: 15px; color: var(--muted); }
        .plan-grid { margin-top: 36px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; align-items: stretch; }
        .plan-card { display: flex; flex-direction: column; border: 1px solid var(--hairline); border-radius: 16px; padding: 24px 20px; background: #fff; transition: box-shadow .2s, border-color .2s; }
        .plan-card:hover { border-color: #cbd5e1; box-shadow: 0 16px 32px -20px rgba(15, 23, 42, .2); }
        .plan-name { font-size: 15px; font-weight: 700; color: var(--text); }
        .plan-price { margin-top: 14px; font-size: 24px; font-weight: 800; letter-spacing: -.03em; color: var(--text); }
        .plan-price span { font-size: 12.5px; font-weight: 600; color: var(--muted); letter-spacing: 0; }
        .plan-desc { margin-top: 8px; font-size: 13px; line-height: 1.5; color: var(--muted); }
        .plan-list { margin: 16px 0 20px; display: grid; gap: 9px; }
        .plan-list li { list-style: none; display: flex; gap: 9px; align-items: flex-start; font-size: 13.5px; color: var(--text-2); }
        .plan-list i { margin-top: 3px; font-size: 11px; color: var(--primary); }
        .plan-card .btn { margin-top: auto; width: 100%; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 860px) {
            .plan-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 640px) {
            .hero { padding-top: 148px; padding-bottom: 56px; }
            .hero p.lead { font-size: 16px; }
            .hero-cta { margin-top: 30px; }
            .hero-cta .btn { width: 100%; }
            .perks { margin-top: 48px; grid-template-columns: 1fr; }
            .plans { margin-top: 56px; padding-bottom: 64px; }
            .plan-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 400px) {
            .nav-inner { padding: 16px 0; }
            .brand-name { font-size: 17px; }
            .brand-mark { width: 26px; height: 26px; }
            .hero { padding-top: 128px; }
            .hero h1 { font-size: 31px; letter-spacing: -.03em; }
        }
    </style>
</head>
<body>
    <nav class="nav" id="nav" aria-label="Menu utama">
        <div class="container">
            <div class="nav-inner">
                <a href="/" aria-label="EventPass" class="brand">
                    <span class="brand-mark" aria-hidden="true"><i class="fa-solid fa-ticket"></i></span>
                    <span class="brand-name">Event<span>Pass</span></span>
                </a>
                <div class="nav-links" id="navlinks">
                    <a class="link" href="/login">Masuk</a>
                </div>
            </div>
        </div>
    </nav>

    <main id="home">
        <div class="hero container">
            <div class="hero-wash" aria-hidden="true"></div>
            <span class="eyebrow">Platform Manajemen Event</span>
            <h1>Kelola event &amp; tamu dengan <em>check-in secepat scan.</em></h1>
            <p class="lead">Undangan digital, RSVP, QR code pribadi, dan scanner real-time untuk panitia — semua dalam satu platform.</p>
            <div class="hero-cta">
                <a href="/login" class="btn primary">Masuk ke dasbor <i class="fa-solid fa-arrow-right" style="font-size:13px;"></i></a>
                <a href="#paket" class="btn ghost">Lihat paket</a>
            </div>

            <div class="perks">
                <div class="perk">
                    <span class="perk-icon invite" aria-hidden="true"><i class="fa-solid fa-tags"></i></span>
                    <h6>Harga paket fleksibel</h6>
                    <p>Bayar per event, tanpa kontrak panjang.</p>
                </div>
                <div class="perk">
                    <span class="perk-icon speed" aria-hidden="true"><i class="fa-solid fa-bolt"></i></span>
                    <h6>Check-in tercepat</h6>
                    <p>Scan QR atau manual dengan satu perangkat.</p>
                </div>
                <div class="perk">
                    <span class="perk-icon heart" aria-hidden="true"><i class="fa-solid fa-calendar-check"></i></span>
                    <h6>Dibuat untuk hari-H</h6>
                    <p>Antarmuka yang dimengerti panitia lapangan.</p>
                </div>
            </div>
        </div>
        @if ($plans->isNotEmpty())
        <section id="paket" class="plans container">
            <div class="plans-head">
                <span class="eyebrow">Paket Harga</span>
                <h2>Pilih paket sesuai skala event Anda</h2>
                <p>Bayar per event, tanpa kontrak panjang.</p>
            </div>
            <div class="plan-grid">
                @foreach ($plans as $plan)
                <div class="plan-card">
                    <div class="plan-name">{{ $plan->name }}</div>
                    <div class="plan-price">{{ $plan->priceLabel() }}@if ((int) $plan->price > 0)<span> / event</span>@endif</div>
                    <p class="plan-desc">{{ $plan->description }}</p>
                    <ul class="plan-list">
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i>{{ number_format((int) ($plan->max_invitations ?? $plan->max_guests), 0, ',', '.') }} undangan digital</li>
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i>{{ $plan->max_staff ? $plan->max_staff.' staf panitia' : 'Staf tanpa batas' }}</li>
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i>{{ $plan->max_event_duration_days ? 'Event sampai '.$plan->max_event_duration_days.' hari' : 'Durasi event tanpa batas' }}</li>
                        @if ($plan->hasFeature('guest_export'))
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i>Ekspor data tamu</li>
                        @endif
                        @if ($plan->hasFeature('attendance_reports'))
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i>Laporan kehadiran</li>
                        @endif
                        @if ($plan->hasFeature('custom_branding'))
                        <li><i class="fa-solid fa-check" aria-hidden="true"></i>Custom branding</li>
                        @endif
                    </ul>
                    @php
                        $waPrice = (int) $plan->price > 0 ? ' ('.$plan->priceLabel().' per event)' : '';
                        $waHref = 'https://wa.me/6289616366135?text='.rawurlencode("Halo, saya tertarik dengan paket {$plan->name}{$waPrice} di EventPass. Mohon info cara pemesanannya.");
                    @endphp
                    <a href="{{ $waHref }}" class="btn ghost sm" target="_blank" rel="noopener"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Pilih paket</a>
                </div>
                @endforeach
            </div>
        </section>
        @endif
    </main>
</body>
</html>
