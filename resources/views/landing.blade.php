<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EventPass — Kelola Event &amp; Check-in Tamu</title>
    <meta name="description" content="EventPass: platform manajemen event dengan undangan digital, RSVP, QR code, dan scanner check-in.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary: #465fff;
            --primary-dark: #3641f5;
            --primary-soft: #ecf3ff;
            --ink: #101828;
            --text-2: #344054;
            --muted: #667085;
            --hairline: #e5e7eb;
            --page: #ffffff;
            --line: rgba(70, 95, 255, .07);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body {
            font-family: 'Outfit', sans-serif;
            background: var(--page);
            color: var(--ink);
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }
        a { text-decoration: none; color: inherit; }
        .container { max-width: 1080px; margin: 0 auto; padding: 0 24px; }

        /* ===== NAV ===== */
        .nav { position: fixed; top: 0; left: 0; right: 0; z-index: 50; transition: background .25s, border-color .25s, box-shadow .25s; border-bottom: 1px solid transparent; }
        .nav.scrolled { background: rgba(255, 255, 255, .82); -webkit-backdrop-filter: blur(14px); backdrop-filter: blur(14px); border-bottom-color: var(--hairline); box-shadow: 0 6px 24px -18px rgba(16, 24, 40, .35); }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; padding: 20px 0; }
        .brand { display: flex; align-items: center; gap: 9px; }
        .brand-mark { width: 32px; height: 32px; border-radius: 9px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); display: grid; place-items: center; box-shadow: 0 6px 14px -6px rgba(70, 95, 255, .65); }
        .brand-mark i { color: #fff; font-size: 13px; }
        .brand-name { font-size: 19px; font-weight: 800; letter-spacing: -.02em; }
        .brand-name span { color: var(--primary); }
        .nav-links { display: flex; align-items: center; gap: 6px; }
        .nav-links a.link { padding: 8px 14px; font-size: 14.5px; font-weight: 600; color: var(--text-2); border-radius: 8px; transition: color .2s, background .2s; }
        .nav-links a.link:hover { color: var(--primary); background: var(--primary-soft); }
        .btn { position: relative; display: inline-flex; align-items: center; justify-content: center; gap: 9px; height: 44px; padding: 0 24px; border-radius: 999px; font-size: 15px; font-weight: 700; cursor: pointer; border: 1px solid transparent; transition: transform .18s, box-shadow .25s, background .2s, border-color .2s, color .2s; }
        .btn.primary { background: linear-gradient(180deg, var(--primary), var(--primary-dark)); color: #fff; box-shadow: inset 0 1px rgba(255, 255, 255, .28), 0 10px 24px -10px rgba(70, 95, 255, .7); }
        .btn.primary:hover { transform: translateY(-2px); box-shadow: inset 0 1px rgba(255, 255, 255, .28), 0 16px 30px -10px rgba(70, 95, 255, .75); }
        .btn.ghost { background: #fff; color: var(--text-2); border-color: var(--hairline); box-shadow: 0 1px 2px rgba(16, 24, 40, .04); }
        .btn.ghost:hover { border-color: #c7d2fe; background: #f8faff; color: var(--primary); transform: translateY(-2px); }
        .btn.sm { height: 38px; padding: 0 16px; font-size: 14px; border-radius: 10px; }

        /* ===== SOFT LINE PATTERN (hanya di bagian tertentu) ===== */
        .pattern-grid::before,
        .pattern-lines::before {
            content: '';
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 0;
        }
        .pattern-grid::before {
            background-image:
                linear-gradient(to right, var(--line) 1px, transparent 1px),
                linear-gradient(to bottom, var(--line) 1px, transparent 1px);
            background-size: 54px 54px;
            -webkit-mask-image: radial-gradient(ellipse 75% 62% at 50% 12%, #000 18%, transparent 78%);
            mask-image: radial-gradient(ellipse 75% 62% at 50% 12%, #000 18%, transparent 78%);
        }
        .pattern-lines::before {
            background-image:
                repeating-linear-gradient(118deg, rgba(70, 95, 255, .055) 0 1px, transparent 1px 26px),
                repeating-linear-gradient(28deg, rgba(16, 24, 40, .035) 0 1px, transparent 1px 42px);
            -webkit-mask-image:
                linear-gradient(to bottom, transparent 0%, #000 18%, #000 80%, transparent 100%),
                radial-gradient(ellipse 88% 70% at 50% 50%, #000 15%, transparent 78%);
            -webkit-mask-composite: source-in;
            mask-image:
                linear-gradient(to bottom, transparent 0%, #000 18%, #000 80%, transparent 100%),
                radial-gradient(ellipse 88% 70% at 50% 50%, #000 15%, transparent 78%);
            mask-composite: intersect;
        }

        /* ===== HERO ===== */
        .hero { position: relative; padding-top: 164px; padding-bottom: 64px; text-align: center; overflow: hidden; isolation: isolate; }
        .hero::after {
            content: '';
            position: absolute;
            inset: 0;
            z-index: -1;
            background:
                radial-gradient(640px 340px at 50% -80px, rgba(70, 95, 255, .12), transparent 70%),
                radial-gradient(480px 280px at 86% 60px, rgba(34, 211, 238, .08), transparent 70%),
                radial-gradient(420px 260px at 8% 120px, rgba(219, 39, 119, .055), transparent 70%);
        }
        .hero > .container { position: relative; z-index: 1; }
        .eyebrow { display: inline-flex; align-items: center; gap: 8px; padding: 7px 16px; border-radius: 999px; background: rgba(236, 243, 255, .9); border: 1px solid rgba(70, 95, 255, .14); color: var(--primary); font-size: 13px; font-weight: 700; letter-spacing: .01em; }
        .eyebrow::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--primary); box-shadow: 0 0 0 4px rgba(70, 95, 255, .14); }
        .hero h1 { margin: 26px auto 0; max-width: 780px; font-size: clamp(36px, 6.2vw, 62px); line-height: 1.06; font-weight: 800; letter-spacing: -.035em; text-wrap: balance; }
        .hero h1 em { font-style: normal; color: var(--primary); position: relative; white-space: nowrap; }
        .hero h1 em::after { content: ''; position: absolute; left: 0; right: 0; bottom: .06em; height: .14em; border-radius: 999px; background: linear-gradient(90deg, rgba(70, 95, 255, .25), rgba(70, 95, 255, .05)); z-index: -1; }
        .hero p.lead { margin: 22px auto 0; max-width: 570px; font-size: 17px; line-height: 1.65; color: var(--muted); }
        .hero-cta { margin-top: 36px; display: flex; flex-wrap: wrap; justify-content: center; gap: 14px; }

        /* ===== PERKS (EVENT TICKET STRIP) ===== */
        .perks {
            position: relative;
            margin-top: 68px;
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            overflow: hidden;
            text-align: left;
            border: 1px solid #dfe7ff;
            border-radius: 24px;
            background:
                linear-gradient(180deg, rgba(255, 255, 255, .96), rgba(247, 249, 255, .94));
            box-shadow:
                0 1px 2px rgba(16, 24, 40, .04),
                0 34px 64px -48px rgba(70, 95, 255, .55);
        }
        .perks::before {
            content: '';
            position: absolute;
            inset: 0 0 auto;
            height: 3px;
            background: linear-gradient(90deg, var(--primary), #22d3ee 48%, #db2777 100%);
            opacity: .85;
        }
        .perk {
            --accent: var(--primary);
            --accent-soft: #ecf3ff;
            --accent-ink: var(--primary);
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            min-height: 178px;
            padding: 28px 24px 26px;
            background: transparent;
            transition: background .3s ease;
        }
        .perk:hover { background: rgba(236, 243, 255, .55); }
        .perk + .perk::before {
            content: '';
            position: absolute;
            top: 22px;
            bottom: 22px;
            left: 0;
            border-left: 1.5px dashed rgba(70, 95, 255, .22);
        }
        .perk + .perk::after {
            content: '';
            position: absolute;
            top: -9px;
            left: -9px;
            width: 18px;
            height: calc(100% + 18px);
            pointer-events: none;
            background:
                radial-gradient(circle at 50% 9px, var(--page) 7.5px, transparent 8px),
                radial-gradient(circle at 50% calc(100% - 9px), var(--page) 7.5px, transparent 8px);
        }
        .perk.speed { --accent: #0891b2; --accent-soft: #ecfeff; --accent-ink: #0e7490; }
        .perk.heart { --accent: #db2777; --accent-soft: #fdf2f8; --accent-ink: #be185d; }
        .perk-head { display: flex; align-items: center; gap: 12px; width: 100%; }
        .perk-icon {
            position: relative;
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            display: grid;
            place-items: center;
            border-radius: 15px;
            border: 1px solid color-mix(in srgb, var(--accent) 16%, transparent);
            background:
                radial-gradient(circle at 30% 24%, rgba(255, 255, 255, .9), transparent 46%),
                var(--accent-soft);
            color: var(--accent-ink);
            font-size: 17px;
            box-shadow:
                inset 0 1px rgba(255, 255, 255, .8),
                0 10px 18px -14px color-mix(in srgb, var(--accent) 70%, transparent);
            transition: transform .25s ease, box-shadow .25s ease;
        }
        .perk:hover .perk-icon {
            transform: translateY(-2px);
            box-shadow:
                inset 0 1px rgba(255, 255, 255, .8),
                0 16px 22px -14px color-mix(in srgb, var(--accent) 75%, transparent);
        }
        .perk-rule {
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, color-mix(in srgb, var(--accent) 26%, transparent), transparent);
        }
        .perk-dot {
            width: 7px;
            height: 7px;
            flex: 0 0 7px;
            border-radius: 50%;
            background: var(--accent);
            box-shadow: 0 0 0 4px color-mix(in srgb, var(--accent) 12%, transparent);
        }
        .perk h6 { margin-top: 18px; font-size: 16.5px; font-weight: 700; letter-spacing: -.01em; color: var(--ink); }
        .perk p { margin-top: 6px; max-width: 26ch; font-size: 14px; line-height: 1.55; color: var(--muted); }

        /* ===== PLANS (FOLDER TABS) ===== */
        .plans { position: relative; margin-top: 84px; padding: 72px 0 104px; overflow: hidden; isolation: isolate; }
        .plans > .container { position: relative; z-index: 1; }
        .plans::after {
            content: '';
            position: absolute;
            inset: 0;
            z-index: -1;
            background:
                radial-gradient(760px 420px at 50% 34%, rgba(70, 95, 255, .08), transparent 74%),
                linear-gradient(180deg, #ffffff 0%, #fafbff 10%, #f3f6ff 42%, #f8faff 72%, #ffffff 100%);
        }
        .plans-head { text-align: center; }
        .plans-head h2 { margin-top: 16px; font-size: clamp(26px, 4vw, 36px); font-weight: 800; letter-spacing: -.03em; }
        .plans-head p { margin-top: 10px; font-size: 15px; color: var(--muted); }

        .plan-grid { margin-top: 54px; display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; align-items: stretch; }

        .folder {
            position: relative;
            display: flex;
            flex-direction: column;
            padding-top: 36px;
            opacity: 0;
            transform: translateY(26px) scale(.99);
            transition: opacity 1.15s cubic-bezier(.25, .46, .45, .94), transform 1.15s cubic-bezier(.25, .46, .45, .94);
            transition-delay: var(--d, 0s);
        }
        .folder.in { opacity: 1; transform: none; }

        /* Tab folder: ujung penanda di atas kartu + lengkung cekung di kanan */
        .folder-tab {
            position: absolute;
            top: 0;
            left: 0;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            height: 36px;
            max-width: calc(100% - 22px);
            padding: 0 18px;
            border-radius: 13px 13px 0 0;
            background: linear-gradient(180deg, #5a70ff, var(--primary));
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: .01em;
            white-space: nowrap;
            box-shadow: inset 0 1px rgba(255, 255, 255, .25);
            opacity: 0;
            transform: translateY(8px);
            transition: opacity .85s cubic-bezier(.25, .46, .45, .94), transform .85s cubic-bezier(.25, .46, .45, .94), background .25s;
            transition-delay: calc(var(--d, 0s) + .2s);
        }
        .folder-tab span { overflow: hidden; text-overflow: ellipsis; }
        .folder-tab i { font-size: 11px; opacity: .85; flex-shrink: 0; }
        .folder-tab::after {
            content: '';
            position: absolute;
            left: 100%;
            bottom: 0;
            width: 14px;
            height: 14px;
            background: radial-gradient(circle at 100% 0, transparent 13.5px, var(--primary) 14px);
        }
        .folder.in .folder-tab { opacity: 1; transform: none; }
        .folder:hover .folder-tab { background: linear-gradient(180deg, #6b7fff, var(--primary-dark)); }

        .folder-card {
            position: relative;
            z-index: 1;
            flex: 1;
            display: flex;
            flex-direction: column;
            border: 1px solid var(--hairline);
            border-radius: 0 18px 18px 18px;
            padding: 26px 20px 22px;
            background: #fff;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04), 0 14px 30px -26px rgba(16, 24, 40, .45);
            transition: box-shadow .28s, border-color .28s, transform .28s;
        }
        .folder:hover .folder-card {
            border-color: #c7d2fe;
            transform: translateY(-4px);
            box-shadow: 0 24px 42px -24px rgba(70, 95, 255, .45);
        }
        .plan-price { font-size: 24px; font-weight: 800; letter-spacing: -.03em; color: var(--ink); }
        .plan-price span { font-size: 12.5px; font-weight: 600; color: var(--muted); letter-spacing: 0; }
        .plan-desc { margin-top: 8px; min-height: 39px; font-size: 13px; line-height: 1.5; color: var(--muted); }
        .plan-list { margin: 16px 0 22px; display: grid; gap: 9px; }
        .plan-list li { list-style: none; display: flex; gap: 9px; align-items: flex-start; font-size: 13.5px; color: var(--text-2); line-height: 1.4; }
        .plan-list i { margin-top: 3px; font-size: 11px; color: var(--primary); flex-shrink: 0; }
        .folder-card .btn { margin-top: auto; width: 100%; }
        .folder-card .btn.ghost:hover { background: var(--primary); border-color: var(--primary); color: #fff; box-shadow: 0 10px 22px -10px rgba(70, 95, 255, .6); }

        /* ===== FOOTER ===== */
        .site-footer {
            position: relative;
            margin-top: 20px;
            overflow: hidden;
            border-top: 1px solid var(--hairline);
            background:
                radial-gradient(620px 280px at 50% 0%, rgba(70, 95, 255, .07), transparent 72%),
                linear-gradient(180deg, #ffffff 0%, #f8faff 60%, #ffffff 100%);
        }
        .site-footer::before {
            content: '';
            position: absolute;
            top: -1px;
            left: 50%;
            width: 220px;
            height: 2px;
            transform: translateX(-50%);
            border-radius: 999px;
            background: linear-gradient(90deg, transparent, var(--primary), #22d3ee, transparent);
            opacity: .7;
        }
        .footer-grid {
            display: grid;
            grid-template-columns: 1.7fr 1fr 1fr;
            gap: 44px;
            padding: 52px 0 40px;
        }
        .footer-brand .brand { margin-bottom: 16px; width: fit-content; }
        .footer-brand p { max-width: 34ch; font-size: 14.5px; line-height: 1.65; color: var(--muted); }
        .footer-title { margin-bottom: 14px; font-size: 12px; font-weight: 700; letter-spacing: .09em; text-transform: uppercase; color: var(--muted); }
        .footer-list { display: grid; gap: 10px; list-style: none; }
        .footer-list a { font-size: 14.5px; font-weight: 500; color: var(--text-2); transition: color .2s; }
        .footer-list a:hover { color: var(--primary); }
        .footer-wa {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 20px;
            padding: 9px 16px;
            border: 1px solid rgba(70, 95, 255, .16);
            border-radius: 999px;
            background: rgba(236, 243, 255, .8);
            color: var(--primary);
            font-size: 13.5px;
            font-weight: 700;
            transition: background .2s, border-color .2s, transform .2s;
        }
        .footer-wa:hover { background: var(--primary); border-color: var(--primary); color: #fff; transform: translateY(-2px); }
        .footer-wa i { font-size: 16px; }
        .footer-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 20px 0 28px;
            border-top: 1px solid var(--hairline);
            font-size: 13.5px;
            color: var(--muted);
        }
        .footer-bottom a { display: inline-flex; align-items: center; gap: 7px; font-weight: 600; color: var(--text-2); transition: color .2s; }
        .footer-bottom a:hover { color: var(--primary); }
        .footer-bottom i { font-size: 11px; }

        /* ===== SCROLL REVEAL ===== */
        .reveal { opacity: 0; transform: translateY(18px); transition: opacity 1.1s cubic-bezier(.25, .46, .45, .94), transform 1.1s cubic-bezier(.25, .46, .45, .94); transition-delay: var(--d, 0s); }
        .reveal.in { opacity: 1; transform: none; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 900px) {
            .plan-grid { grid-template-columns: repeat(2, 1fr); }
        }
        @media (max-width: 640px) {
            .nav-inner { padding: 16px 0; }
            .hero { padding-top: 132px; padding-bottom: 48px; }
            .hero p.lead { font-size: 16px; }
            .hero-cta { margin-top: 28px; }
            .hero-cta .btn { width: 100%; }
            .perks { margin-top: 46px; grid-template-columns: 1fr; border-radius: 20px; }
            .perk { min-height: 0; padding: 22px 20px 24px; }
            .perk + .perk::before {
                top: 0;
                bottom: auto;
                left: 20px;
                right: 20px;
                border-left: 0;
                border-top: 1.5px dashed rgba(70, 95, 255, .22);
            }
            .perk + .perk::after {
                top: -9px;
                left: -9px;
                width: calc(100% + 18px);
                height: 18px;
                background:
                    radial-gradient(circle at 9px 50%, var(--page) 7.5px, transparent 8px),
                    radial-gradient(circle at calc(100% - 9px) 50%, var(--page) 7.5px, transparent 8px);
            }
            .plans { margin-top: 52px; padding: 56px 0 72px; }
            .plan-grid { grid-template-columns: 1fr; gap: 22px; margin-top: 42px; }
            .footer-grid { grid-template-columns: 1fr; gap: 32px; padding: 40px 0 32px; }
            .footer-bottom { flex-direction: column; align-items: flex-start; gap: 12px; padding: 18px 0 24px; }
        }
        @media (max-width: 400px) {
            .brand-name { font-size: 17px; }
            .brand-mark { width: 28px; height: 28px; }
            .hero { padding-top: 118px; }
            .hero h1 { font-size: 31px; letter-spacing: -.03em; }
        }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            .reveal, .folder, .folder-tab { opacity: 1 !important; transform: none !important; transition: none !important; }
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
        <section class="hero pattern-grid">
            <div class="container">
                <span class="eyebrow reveal" style="--d:.05s">Platform Manajemen Event</span>
                <h1 class="reveal" style="--d:.12s">Kelola event &amp; tamu dengan <em>check-in secepat scan.</em></h1>
                <p class="lead reveal" style="--d:.2s">Undangan digital, RSVP, QR code pribadi, dan scanner real-time untuk panitia — semua dalam satu platform.</p>
                <div class="hero-cta reveal" style="--d:.28s">
                    <a href="/login" class="btn primary">Masuk ke dasbor <i class="fa-solid fa-arrow-right" style="font-size:13px;"></i></a>
                    <a href="#paket" class="btn ghost">Lihat paket</a>
                </div>

                <div class="perks">
                    <div class="perk reveal" style="--d:.36s">
                        <div class="perk-head">
                            <span class="perk-icon invite" aria-hidden="true"><i class="fa-solid fa-tags"></i></span>
                            <span class="perk-rule" aria-hidden="true"></span>
                            <span class="perk-dot" aria-hidden="true"></span>
                        </div>
                        <h6>Harga paket fleksibel</h6>
                        <p>Bayar per event, tanpa kontrak panjang.</p>
                    </div>
                    <div class="perk speed reveal" style="--d:.44s">
                        <div class="perk-head">
                            <span class="perk-icon speed" aria-hidden="true"><i class="fa-solid fa-bolt"></i></span>
                            <span class="perk-rule" aria-hidden="true"></span>
                            <span class="perk-dot" aria-hidden="true"></span>
                        </div>
                        <h6>Check-in tercepat</h6>
                        <p>Scan QR atau manual dengan satu perangkat.</p>
                    </div>
                    <div class="perk heart reveal" style="--d:.52s">
                        <div class="perk-head">
                            <span class="perk-icon heart" aria-hidden="true"><i class="fa-solid fa-calendar-check"></i></span>
                            <span class="perk-rule" aria-hidden="true"></span>
                            <span class="perk-dot" aria-hidden="true"></span>
                        </div>
                        <h6>Dibuat untuk hari-H</h6>
                        <p>Antarmuka yang dimengerti panitia lapangan.</p>
                    </div>
                </div>
            </div>
        </section>

        @if ($plans->isNotEmpty())
        <section id="paket" class="plans pattern-lines">
            <div class="container">
                <div class="plans-head">
                    <span class="eyebrow reveal">Paket Harga</span>
                    <h2 class="reveal" style="--d:.08s">Pilih paket sesuai skala event Anda</h2>
                    <p class="reveal" style="--d:.14s">Bayar per event, tanpa kontrak panjang.</p>
                </div>
                <div class="plan-grid">
                    @foreach ($plans as $plan)
                    <div class="folder" style="--d:{{ number_format($loop->index * 0.11, 2) }}s">
                        <div class="folder-tab">
                            <i class="fa-solid fa-folder" aria-hidden="true"></i>
                            <span>{{ $plan->name }}</span>
                        </div>
                        <div class="folder-card">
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
                    </div>
                    @endforeach
                </div>
            </div>
        </section>
        @endif
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-brand">
                    <a href="/" aria-label="EventPass" class="brand">
                        <span class="brand-mark" aria-hidden="true"><i class="fa-solid fa-ticket"></i></span>
                        <span class="brand-name">Event<span>Pass</span></span>
                    </a>
                    <p>Undangan digital, RSVP, dan check-in QR untuk event yang lebih rapi dan cepat.</p>
                    <a class="footer-wa" href="https://wa.me/6289616366135?text={{ rawurlencode('Halo, saya ingin bertanya tentang EventPass.') }}" target="_blank" rel="noopener">
                        <i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Chat WhatsApp
                    </a>
                </div>
                <div>
                    <h6 class="footer-title">Navigasi</h6>
                    <ul class="footer-list">
                        <li><a href="#home">Beranda</a></li>
                        <li><a href="#paket">Paket Harga</a></li>
                        <li><a href="/login">Masuk</a></li>
                    </ul>
                </div>
                <div>
                    <h6 class="footer-title">Fitur</h6>
                    <ul class="footer-list">
                        <li><a href="#home">Undangan Digital</a></li>
                        <li><a href="#home">RSVP Tamu</a></li>
                        <li><a href="#home">Check-in QR Code</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <span>&copy; {{ date('Y') }} EventPass. Semua hak dilindungi.</span>
                <a href="#home">Kembali ke atas <i class="fa-solid fa-arrow-up" aria-hidden="true"></i></a>
            </div>
        </div>
    </footer>

    <script>
        (function () {
            var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Nav latar saat halaman digulir
            var nav = document.getElementById('nav');
            function onScroll() {
                nav.classList.toggle('scrolled', window.scrollY > 12);
            }
            onScroll();
            window.addEventListener('scroll', onScroll, { passive: true });

            // Animasi muncul saat di-scroll
            var items = document.querySelectorAll('.reveal, .folder');
            if (reduce || !('IntersectionObserver' in window)) {
                items.forEach(function (el) { el.classList.add('in'); });
                return;
            }
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('in');
                        io.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -8% 0px' });

            items.forEach(function (el) {
                // Elemen yang sudah terlihat saat halaman dibuka langsung tampil
                var rect = el.getBoundingClientRect();
                if (rect.top < window.innerHeight * 0.92) {
                    requestAnimationFrame(function () { el.classList.add('in'); });
                } else {
                    io.observe(el);
                }
            });
        })();
    </script>
</body>
</html>
