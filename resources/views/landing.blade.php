<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EventPass — Kelola Event &amp; Check-in Tamu</title>
    <meta name="description" content="EventPass: platform manajemen event dengan undangan digital, RSVP, QR code, dan scanner check-in.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@400;500;600;700;800&family=DM+Sans:wght@500;700&display=swap" rel="stylesheet">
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
        .nav-cta { margin-left: 10px; }
        .hamburger { display: none; width: 40px; height: 40px; border: 1px solid var(--hairline); border-radius: 10px; background: #fff; cursor: pointer; place-items: center; }
        .hamburger i { font-size: 15px; color: var(--text); }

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
        .perks { margin-top: 64px; display: grid; grid-template-columns: repeat(3, 1fr); border-top: 1px solid var(--hairline); }
        .perk { padding: 26px 24px; text-align: left; }
        .perk + .perk { border-left: 1px solid var(--hairline); }
        .perk i { font-size: 17px; color: var(--primary); }
        .perk h6 { margin-top: 12px; font-size: 15.5px; font-weight: 700; color: var(--text); }
        .perk p { margin-top: 5px; font-size: 14px; line-height: 1.55; color: var(--muted); }

        /* ===== LOGO WALL ===== */
        .logos { margin-top: 56px; padding-bottom: 8px; }
        .logo-wall { display: grid; grid-template-columns: repeat(5, 1fr); align-items: center; }
        .logo-cell { display: flex; justify-content: center; padding: 12px 8px; min-width: 0; }
        .logo-cell img { height: 30px; width: auto; max-width: 100%; filter: grayscale(1); opacity: .55; transition: filter .2s, opacity .2s; }
        .logo-cell:hover img { filter: grayscale(0); opacity: 1; }
        .logo-wordmark { display: flex; align-items: center; justify-content: center; font-family: 'DM Sans', sans-serif; font-size: 21px; font-weight: 700; line-height: 1; letter-spacing: -1.2px; color: #125ce8; text-transform: lowercase; white-space: nowrap; filter: grayscale(1); opacity: .55; transition: filter .2s, opacity .2s; }
        .logo-cell:hover .logo-wordmark { filter: grayscale(0); opacity: 1; }
        .logo-wordmark .wd-dot { color: #facc00; }
        .logo-wordmark .wd-caption { display: block; padding-top: 4px; font-size: 7px; font-weight: 500; letter-spacing: .4px; color: #1760db; text-transform: uppercase; }
        .logo-wordmark .wd-text { display: block; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 860px) {
            .nav-links { position: fixed; top: 84px; left: 16px; right: 16px; flex-direction: column; align-items: stretch; gap: 6px; background: #fff; border: 1px solid var(--hairline); border-radius: 16px; padding: 14px; box-shadow: 0 24px 48px -16px rgba(15, 23, 42, .18); opacity: 0; visibility: hidden; transform: translateY(-6px); transition: all .25s; }
            .nav.open .nav-links { opacity: 1; visibility: visible; transform: none; }
            .nav-links a.link { padding: 12px 14px; }
            .nav-cta { margin: 6px 0 0; justify-content: center; }
            .hamburger { display: grid; }
            .logo-wall { grid-template-columns: repeat(3, 1fr); gap: 18px 0; }
        }
        @media (max-width: 640px) {
            .hero { padding-top: 148px; padding-bottom: 56px; }
            .hero p.lead { font-size: 16px; }
            .hero-cta { margin-top: 30px; }
            .hero-cta .btn { width: 100%; }
            .perks { margin-top: 48px; grid-template-columns: 1fr; }
            .perk + .perk { border-left: none; border-top: 1px solid var(--hairline); }
            .logos { margin-top: 44px; }
            .logo-cell img { height: 24px; }
            .logo-wordmark { font-size: 18px; }
            .logo-wordmark .wd-caption { font-size: 6.5px; }
        }
        @media (max-width: 400px) {
            .nav-inner { padding: 16px 0; }
            .brand-name { font-size: 17px; }
            .brand-mark { width: 26px; height: 26px; }
            .hero { padding-top: 128px; }
            .hero h1 { font-size: 31px; letter-spacing: -.03em; }
            .logo-wall { grid-template-columns: repeat(2, 1fr); gap: 16px 0; }
            .logo-cell img { height: 22px; }
            .logo-wordmark { font-size: 16px; }
            .logo-wordmark .wd-caption { font-size: 6px; }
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
                    <a class="link" href="#home">Beranda</a>
                    <a class="link" href="/login">Masuk</a>
                    <a class="btn primary sm nav-cta" href="/register">Mulai Sekarang</a>
                </div>
                <button aria-label="Buka menu" class="hamburger" id="hamburger" type="button">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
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
                <a href="/register" class="btn primary">Mulai sekarang <i class="fa-solid fa-arrow-right" style="font-size:13px;"></i></a>
                <a href="/login" class="btn ghost">Sudah punya akun? Masuk</a>
            </div>

            <div class="perks">
                <div class="perk">
                    <i class="fa-solid fa-tags" aria-hidden="true"></i>
                    <h6>Harga paket fleksibel</h6>
                    <p>Bayar per event, tanpa kontrak panjang.</p>
                </div>
                <div class="perk">
                    <i class="fa-solid fa-bolt" aria-hidden="true"></i>
                    <h6>Check-in tercepat</h6>
                    <p>Scan QR atau manual dengan satu perangkat.</p>
                </div>
                <div class="perk">
                    <i class="fa-solid fa-heart" aria-hidden="true"></i>
                    <h6>Dibuat untuk hari-H</h6>
                    <p>Antarmuka yang dimengerti panitia lapangan.</p>
                </div>
            </div>

            <div class="logos">
                <div class="logo-wall" aria-label="Daftar klien">
                    <div class="logo-cell"><img src="/images/clients/microsoft.svg" alt="Microsoft" loading="lazy"></div>
                    <div class="logo-cell"><img src="/images/clients/google.svg" alt="Google" loading="lazy"></div>
                    <div class="logo-cell"><img src="/images/clients/google-cloud.svg" alt="Google Cloud" loading="lazy"></div>
                    <div class="logo-cell"><span class="logo-wordmark" role="img" aria-label="Coignitive"><span class="wd-text">coignitive<span class="wd-dot">.</span><span class="wd-caption">IT Creative Workspace</span></span></span></div>
                    <div class="logo-cell"><span class="logo-wordmark" role="img" aria-label="Creatiox"><span class="wd-text">creatiox<span class="wd-dot">.</span></span></span></div>
                </div>
            </div>
        </div>
    </main>

    <script>
        const nav = document.getElementById('nav');
        document.getElementById('hamburger').addEventListener('click', () => nav.classList.toggle('open'));
        document.querySelectorAll('#navlinks a').forEach(a => a.addEventListener('click', () => nav.classList.remove('open')));
    </script>
</body>
</html>
