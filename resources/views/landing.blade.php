<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>EventPass — Kelola Event &amp; Check-in Tamu</title>
    <meta name="description" content="EventPass: platform manajemen event dengan undangan digital, RSVP, QR code, dan scanner check-in.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Urbanist:wght@400;500;600;700;800&family=DM+Sans:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #4f46e5;
            --text: #111827;
            --text-2: #374151;
            --muted: #6b7280;
            --muted-2: #9ca3af;
            --line: rgba(0, 0, 0, .05);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Urbanist', sans-serif;
            background: #fff;
            color: var(--text);
            -webkit-font-smoothing: antialiased;
        }
        a { text-decoration: none; color: inherit; }
        .container { max-width: 1120px; margin: 0 auto; padding: 0 24px; }

        /* ===== NAV ===== */
        .nav { position: absolute; top: 0; left: 0; right: 0; z-index: 10; border-bottom: 1px solid var(--line); }
        .nav-inner { position: relative; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 24px; padding: 16px 0; }
        .brand { display: flex; align-items: center; gap: 8px; }
        .brand-mark { display: flex; gap: 4px; align-items: center; }
        .brand-dot { width: 16px; height: 16px; border-radius: 50%; background: var(--text); }
        .brand-bar { width: 8px; height: 24px; background: var(--primary); border-radius: 2px; }
        .brand-name { font-size: 24px; font-weight: 800; color: var(--text); }
        .nav-links { display: flex; align-items: center; gap: 8px; }
        .nav-links a.link { padding: 8px 16px; font-size: 15px; font-weight: 500; color: #4b5563; transition: color .2s; }
        .nav-links a.link:hover { color: var(--primary); }
        .btn-pill { position: relative; display: inline-flex; align-items: center; justify-content: center; height: 38px; padding: 0 18px; overflow: hidden; font-size: 14px; font-weight: 600; }
        .btn-pill > span { position: relative; z-index: 1; }
        .btn-pill::before { content: ''; position: absolute; inset: 0; border-radius: 999px; background: var(--primary); transition: transform .3s; }
        .btn-pill:hover::before { transform: scale(1.05); }
        .btn-pill:active::before { transform: scale(.95); }
        .btn-pill.primary > span { color: #fff; }
        .hamburger { display: none; background: none; border: none; padding: 18px; margin: -18px; cursor: pointer; }
        .hamburger .line { width: 20px; height: 2px; border-radius: 2px; background: var(--text); transition: transform .3s; transform-origin: top; }
        .hamburger .line + .line { margin-top: 7px; transform-origin: bottom; }
        .nav.open .hamburger .line { transform: translateY(4.5px) rotate(45deg); }
        .nav.open .hamburger .line + .line { transform: translateY(-4px) rotate(-45deg); }

        /* ===== HERO ===== */
        .hero { position: relative; padding: 144px 0 48px; }
        .hero-blobs { position: absolute; inset: 0; display: grid; grid-template-columns: 1fr 1fr; margin: 0 -208px; opacity: .4; pointer-events: none; }
        .blob-1 { height: 224px; background: linear-gradient(to bottom right, var(--primary), #c084fc); filter: blur(106px); border-radius: 999px; }
        .blob-2 { height: 128px; background: linear-gradient(to right, #22d3ee, #7dd3fc); filter: blur(106px); border-radius: 999px; }
        .hero-content { position: relative; max-width: 830px; margin: 0 auto; text-align: center; }
        .hero h1 { font-size: 44px; line-height: 1.15; font-weight: 800; color: var(--text); text-wrap: balance; }
        .hero h1 em { font-style: normal; color: var(--primary); }
        .hero p.lead { margin-top: 32px; font-size: 17px; line-height: 1.7; color: var(--text-2); }
        .hero-cta { margin-top: 56px; display: flex; flex-wrap: wrap; justify-content: center; gap: 16px 24px; }
        .btn-pill.lg { height: 44px; padding: 0 24px; font-size: 16px; width: 100%; }
        .btn-pill.lg.ghost::before { background: linear-gradient(to bottom, rgba(79, 70, 229, .1), rgba(79, 70, 229, .1)); border: 1px solid transparent; }
        .btn-pill.lg.ghost > span { color: var(--primary); }

        .hero-perks { display: flex; justify-content: space-between; gap: 24px; border-top: 1px solid #f3f4f6; border-bottom: 1px solid #f3f4f6; padding: 32px 0; margin-top: 64px; }
        .hero-perk { text-align: left; flex: 1; }
        .hero-perk h6 { font-size: 17px; font-weight: 600; color: var(--text-2); }
        .hero-perk p { margin-top: 8px; font-size: 15px; color: var(--muted); }

        .logo-wall { margin-top: 48px; display: grid; grid-template-columns: repeat(3, 1fr); }
        .logo-cell { padding: 16px; display: flex; }
        .logo-cell img { height: 40px; width: auto; margin: auto; filter: grayscale(1); transition: filter .2s; }
        .logo-cell:hover img { filter: grayscale(0); }

        /* Wordmark ala navbar brand project coignitive: DM Sans, lowercase, tracking ketat, biru + titik kuning */
        .logo-wordmark { display: flex; align-items: center; justify-content: center; margin: auto; font-family: 'DM Sans', sans-serif; font-size: 26px; font-weight: 700; line-height: 1; letter-spacing: -1.2px; color: #125ce8; text-transform: lowercase; filter: grayscale(1); transition: filter .2s; }
        .logo-cell:hover .logo-wordmark { filter: grayscale(0); }
        .logo-wordmark .wd-dot { color: #facc00; }
        .logo-wordmark .wd-caption { display: block; padding-top: 5px; font-size: 8px; font-weight: 500; letter-spacing: .4px; color: #1760db; text-transform: uppercase; }
        .logo-wordmark .wd-text { display: block; }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1023px) {
            .nav-links { display: none; position: absolute; top: calc(100% + 8px); left: 0; right: 0; flex-direction: column; align-items: stretch; gap: 24px; background: #fff; border: 1px solid #f3f4f6; border-radius: 24px; padding: 32px; box-shadow: 0 25px 50px -12px rgba(71, 85, 105, .25); transform: translateY(4px) scale(.9); opacity: 0; visibility: hidden; transition: all .3s; }
            .nav.open .nav-links { display: flex; transform: none; opacity: 1; visibility: visible; }
            .nav-links a.link { padding: 0; }
            .nav-links .btn-pill { width: 100%; }
            .hamburger { display: block; }
        }
        @media (min-width: 768px) {
            .hero h1 { font-size: 60px; }
        }
        @media (min-width: 640px) {
            .logo-wall { grid-template-columns: repeat(5, 1fr); }
            .hero-cta .btn-pill.lg { width: auto; }
        }
        @media (max-width: 639px) {
            .hero { padding-top: 120px; }
            .hero-perks { display: none; }
        }
    </style>
</head>
<body>
    <nav class="nav" id="nav" aria-label="Menu utama">
        <div class="container">
            <div class="nav-inner">
                <div style="display:flex;align-items:center;justify-content:space-between;flex:1;">
                    <a href="/" aria-label="EventPass" class="brand">
                        <span class="brand-mark" aria-hidden="true">
                            <span class="brand-dot"></span>
                            <span class="brand-bar"></span>
                        </span>
                        <span class="brand-name">EventPass</span>
                    </a>
                    <button aria-label="Buka menu" class="hamburger" id="hamburger" type="button">
                        <span class="line" aria-hidden="true"></span>
                        <span class="line" aria-hidden="true"></span>
                    </button>
                </div>
                <div class="nav-links" id="navlinks">
                    <a class="link" href="#home">Beranda</a>
                    <a class="link" href="/login">Masuk</a>
                    <a class="btn-pill primary" href="/register"><span>Mulai Sekarang</span></a>
                </div>
            </div>
        </div>
    </nav>

    <main id="home" class="hero container">
        <div class="hero-blobs" aria-hidden="true">
            <div class="blob-1"></div>
            <div class="blob-2"></div>
        </div>
        <div class="hero-content">
            <h1>Kelola event &amp; tamu dengan <em>check-in secepat scan.</em></h1>
            <p class="lead">Undangan digital, RSVP, QR code pribadi, dan scanner real-time untuk panitia — semua dalam satu platform. Konfirmasi kehadiran ratusan tamu tanpa antre dan tanpa kertas.</p>
            <div class="hero-cta">
                <a href="/register" class="btn-pill lg primary"><span>Mulai sekarang</span></a>
                <a href="/login" class="btn-pill lg ghost"><span>Sudah punya akun? Masuk</span></a>
            </div>
            <div class="hero-perks">
                <div class="hero-perk">
                    <h6>Harga paket fleksibel</h6>
                    <p>Bayar per event, tanpa kontrak panjang.</p>
                </div>
                <div class="hero-perk">
                    <h6>Check-in tercepat</h6>
                    <p>Scan QR atau manual dengan satu perangkat.</p>
                </div>
                <div class="hero-perk">
                    <h6>Paling disukai panitia</h6>
                    <p>Dibuat untuk kerja lapangan saat hari-H.</p>
                </div>
            </div>
            <div class="logo-wall" aria-label="Digunakan oleh perusahaan dan komunitas">
                <div class="logo-cell"><img src="/images/clients/microsoft.svg" alt="Microsoft" loading="lazy"></div>
                <div class="logo-cell"><img src="/images/clients/google.svg" alt="Google" loading="lazy"></div>
                <div class="logo-cell"><img src="/images/clients/google-cloud.svg" alt="Google Cloud" loading="lazy"></div>
                <div class="logo-cell"><span class="logo-wordmark" role="img" aria-label="Coignitive"><span class="wd-text">coignitive<span class="wd-dot">.</span><span class="wd-caption">IT Creative Workspace</span></span></span></div>
                <div class="logo-cell"><span class="logo-wordmark" role="img" aria-label="Creatiox"><span class="wd-text">creatiox<span class="wd-dot">.</span></span></span></div>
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
