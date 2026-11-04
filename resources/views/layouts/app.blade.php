<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>try{if(JSON.parse(localStorage.getItem('darkMode'))===true)document.documentElement.classList.add('dark')}catch(e){}</script>
    <title>@yield('title', 'EventPass') — {{ __('app.layout.title_suffix') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('vendor/select2.min.css') }}">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        :root {
            --primary: #465fff;
            --primary-light: #ecf3ff;
            --primary-dark: #3641f5;
            --navy: #101828;
            --navy-light: #344054;
            --page-bg: #f9fafb;
            --white: #ffffff;
            --border: #e5e7eb;
            --text: #101828;
            --text-muted: #667085;
            --text-light: #99a1b5;
            --success: #12b76a;
            --success-bg: #ecfdf3;
            --warning: #f79009;
            --warning-bg: #fffaeb;
            --danger: #f04438;
            --danger-bg: #fef3f2;
            --shadow: 0 1px 2px rgba(16,24,40,.05);
            --shadow-md: 0 4px 8px -2px rgba(16,24,40,.10), 0 2px 4px -2px rgba(16,24,40,.06);
            --radius: 12px;
            --sidebar-w: 288px;
        }
        body { font-family: 'Outfit', sans-serif; background: var(--page-bg); color: var(--text); font-size: 14px; line-height: 1.5; }
        a { color: inherit; text-decoration: none; }
        button { cursor: pointer; font-family: inherit; }
        input, select, textarea { font-family: inherit; }

        /* ===== LAYOUT ===== */
        .layout { display: flex; min-height: 100vh; }
        .sidebar { width: var(--sidebar-w); background: var(--white); border-right: 1px solid var(--border); position: fixed; top: 0; left: 0; height: 100vh; display: flex; flex-direction: column; z-index: 100; overflow-y: auto; transition: transform .25s; }
        .main-content { margin-left: var(--sidebar-w); flex: 1; min-width: 0; display: flex; flex-direction: column; min-height: 100vh; }
        .topbar { background: var(--white); border-bottom: 1px solid var(--border); padding: 0 24px; height: 72px; display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 50; }
        .page-body { padding: 28px 28px; flex: 1; }

        /* ===== SIDEBAR ===== */
        .sidebar-brand { padding: 20px 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border); }
        .sidebar-brand-icon { width: 36px; height: 36px; background: var(--primary); border-radius: 10px; display: grid; place-items: center; color: #fff; font-size: 16px; }
        .sidebar-brand-text { color: var(--text); font-weight: 700; font-size: 17px; letter-spacing: -.3px; }
        .sidebar-brand-text span { color: var(--primary); }
        .sidebar-nav { padding: 16px 12px; flex: 1; }
        .nav-section-title { font-size: 11px; font-weight: 600; color: var(--text-light); letter-spacing: .5px; text-transform: uppercase; padding: 14px 12px 6px; }
        .nav-item { display: flex; align-items: center; gap: 12px; padding: 8px 12px; border-radius: 8px; color: #344054; font-size: 14px; font-weight: 500; transition: all .15s; margin-bottom: 4px; }
        .nav-item:hover { background: #f2f4f6; color: var(--text); }
        .nav-item.active { background: var(--primary-light); color: var(--primary); }
        .nav-item i { width: 20px; text-align: center; font-size: 15px; color: var(--text-muted); }
        .nav-item.active i { color: var(--primary); }
        .plan-card { background: #f9fafb; border: 1px solid var(--border); border-radius: 8px; margin: 0 1rem 1rem; padding: 20px 16px; text-align: center; }
        .plan-badge { display: inline-block; padding: 4px 12px; border-radius: 999px; background: var(--primary-light); color: var(--primary); font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 10px; }
        .plan-title { font-size: 15px; font-weight: 600; color: #101828; margin-bottom: 6px; }
        .plan-desc { font-size: 12.5px; color: #667085; line-height: 1.5; }

        /* ===== TOPBAR ===== */
        .topbar-left { display: flex; align-items: center; gap: 12px; flex: 0 0 auto; }
        .topbar-search { display: flex; align-items: center; gap: 8px; height: 44px; flex: 1 1 auto; max-width: 460px; border: 1px solid var(--border); border-radius: 10px; padding: 0 8px 0 14px; background: transparent; box-shadow: var(--shadow); transition: border-color .15s, box-shadow .15s; }
        .topbar-search:focus-within { border-color: #b6c0ff; box-shadow: 0 0 0 4px rgba(70,95,255,.12); }
        .topbar-search > i { color: var(--text-light); font-size: 13px; }
        .topbar-search input { border: none; outline: none; background: transparent; flex: 1; min-width: 0; font-size: 14px; font-family: inherit; color: var(--text); }
        .topbar-search input::placeholder { color: var(--text-light); }
        .ts-kbd { font-size: 11px; font-weight: 600; color: var(--text-light); border: 1px solid var(--border); border-bottom-width: 2px; border-radius: 6px; padding: 2px 8px; background: var(--page-bg); white-space: nowrap; }
        .topbar-actions { display: flex; align-items: center; gap: 10px; margin-left: auto; }
        .btn-icon { background: transparent; border: 1px solid #d1d5db; color: var(--text-muted); width: 44px; height: 44px; border-radius: 10px; display: grid; place-items: center; font-size: 16px; box-shadow: var(--shadow); transition: all .15s; }
        .btn-icon:hover { background: #f9fafb; color: var(--text); }
        .topbar-actions .btn { height: 44px; border-radius: 10px; padding: 0 16px; align-items: center; }
        .hamburger { display: none; }
        @media(max-width: 640px) { .ts-kbd { display: none; } }

        /* ===== PAGE HEADER & BREADCRUMB ===== */
        .page-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 24px; }
        .page-title { font-size: 20px; font-weight: 600; color: var(--text); }
        .page-crumb { display: flex; align-items: center; gap: 6px; font-size: 13px; color: var(--text-muted); flex-wrap: wrap; }
        .page-crumb a { color: var(--text-muted); display: inline-flex; align-items: center; gap: 6px; }
        .page-crumb a:hover { color: var(--primary); }
        .page-crumb i { font-size: 10px; color: var(--text-light); }
        .page-crumb .current { color: var(--text); font-weight: 500; }

        /* ===== BUTTONS ===== */
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 16px; border-radius: 8px; font-size: 14px; font-weight: 500; border: 1px solid transparent; transition: all .15s; cursor: pointer; white-space: nowrap; font-family: inherit; }
        .btn-primary { background: var(--primary); color: #fff; box-shadow: 0 1px 2px rgba(16,24,40,.05); }
        .btn-primary:hover { background: var(--primary-dark); }
        .btn-secondary { background: var(--white); color: #344054; border: 1px solid #d1d5db; box-shadow: var(--shadow); }
        .btn-secondary:hover { background: var(--page-bg); color: var(--text); }
        .btn-danger { background: var(--danger); color: #fff; box-shadow: 0 1px 2px rgba(16,24,40,.05); }
        .btn-danger:hover { background: #e0392e; }
        .btn-success { background: var(--success); color: #fff; }
        .btn-success:hover { background: #0e9f5c; }
        .btn-sm { padding: 7px 12px; font-size: 13px; }
        .btn-xs { padding: 5px 10px; font-size: 12px; border-radius: 6px; }

        /* ===== CARDS ===== */
        .card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; box-shadow: var(--shadow); }
        .card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; }
        .card-title { font-size: 16px; font-weight: 600; color: var(--text); }

        /* ===== STATS ===== */
        .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .stat-card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); padding: 20px; box-shadow: var(--shadow); }
        .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 18px; margin-bottom: 14px; }
        .stat-icon.blue { background: var(--primary-light); color: var(--primary); }
        .stat-icon.green { background: var(--success-bg); color: var(--success); }
        .stat-icon.orange { background: var(--warning-bg); color: var(--warning); }
        .stat-icon.red { background: var(--danger-bg); color: var(--danger); }
        .stat-value { font-size: 28px; font-weight: 700; color: var(--text); line-height: 1; }
        .stat-label { font-size: 13px; color: var(--text-muted); margin-top: 5px; }

        /* ===== TABLE ===== */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        thead th { background: var(--page-bg); padding: 11px 16px; font-size: 11px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .5px; border-bottom: 1px solid var(--border); text-align: left; white-space: nowrap; }
        tbody td { padding: 13px 16px; border-bottom: 1px solid #f2f4f6; font-size: 13.5px; vertical-align: middle; }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover td { background: var(--page-bg); }

        /* Mode kartu untuk tabel data di layar sempit: tiap baris jadi kartu, tiap sel berlabel */
        @media(max-width: 768px) {
            .table-wrap.stack { overflow: visible; }
            .table-wrap.stack table { display: block; }
            .table-wrap.stack thead { display: none; }
            .table-wrap.stack tbody { display: block; }
            .table-wrap.stack tr { display: block; background: var(--white); border: 1px solid var(--border); border-radius: 12px; margin-bottom: 10px; padding: 2px 14px; box-shadow: var(--shadow); }
            .table-wrap.stack td { display: flex; justify-content: space-between; align-items: center; gap: 14px; border-bottom: 1px solid #f2f4f6; padding: 10px 0; font-size: 13px; text-align: right; }
            .table-wrap.stack tr td:last-child { border-bottom: none; }
            .table-wrap.stack td::before { content: attr(data-label); font-size: 10.5px; font-weight: 700; color: var(--text-muted); text-transform: uppercase; letter-spacing: .4px; flex: 0 0 auto; text-align: left; }
            .table-wrap.stack td:not([data-label])::before { display: none; }
            .table-wrap.stack .guest-name-block { text-align: right; }
        }

        /* ===== BADGES ===== */
        .badge { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; white-space: nowrap; }
        .badge-green { background: var(--success-bg); color: #039855; }
        .badge-orange { background: var(--warning-bg); color: #dc6803; }
        .badge-red { background: var(--danger-bg); color: #d92d20; }
        .badge-gray { background: #f2f4f6; color: var(--text-muted); }
        .badge-blue { background: var(--primary-light); color: #1e293b; }

        @media (prefers-color-scheme: dark) {
            /* ===== DARK MODE BADGES ===== */
            html.dark .badge-green, html.dark .alert-success { background: #16a34a; color: #ffffff; }
            html.dark .badge-orange, html.dark .alert-warning { background: #d97706; color: #ffffff; }
            html.dark .badge-red, html.dark .alert-error { background: #dc2626; color: #ffffff; }
            html.dark .badge-blue { background: #3b82f6; color: #ffffff; }
            html.dark .badge-gray { background: #1e293b; color: #99a1b5; }
        }

        /* ===== FORMS ===== */
        .form-grid { display: grid; gap: 16px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 20px; }
        .form-group > label { font-size: 13px; font-weight: 500; color: #344054; }
        .req { color: var(--danger); }
        .error-msg { font-size: 12px; color: var(--danger); }
        .form-group:has(.error-msg) .form-control { border-color: var(--danger); }
        .form-label { font-size: 13px; font-weight: 500; color: #344054; }
        .form-control { border: 1px solid var(--border); border-radius: 10px; padding: 10px 14px; font-size: 14px; color: var(--text); outline: none; width: 100%; transition: border-color .15s, box-shadow .15s; background: var(--white); box-shadow: var(--shadow); }
        .form-control::placeholder { color: var(--text-light); }
        .form-control:focus { border-color: #b6c0ff; box-shadow: 0 0 0 4px rgba(70,95,255,.12); }
        .form-control.error { border-color: var(--danger); }
        .form-hint { font-size: 12px; color: var(--text-muted); }
        .form-error { font-size: 12px; color: var(--danger); }

        /* ===== PHASE 4: PLAN / ENTITLEMENT ===== */
        .grid-2col { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        @media (max-width: 900px) { .grid-2col { grid-template-columns: 1fr; } }
        .card-body { margin: -4px 0 0; }
        .detail-row { display: flex; align-items: baseline; justify-content: space-between; gap: 16px; padding: 8px 0; border-bottom: 1px solid #f2f4f6; font-size: 13.5px; }
        .detail-row:last-child { border-bottom: none; }
        .detail-label { color: var(--text-muted); font-size: 12.5px; flex-shrink: 0; }
        .feature-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 16px; }
        .feature-check { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--text); padding: 6px 0; cursor: pointer; }
        .feature-check input { accent-color: var(--primary); width: 16px; height: 16px; }
        .feature-readout { display: flex; align-items: center; gap: 8px; font-size: 13px; padding: 7px 10px; border-radius: 8px; border: 1px solid var(--border); }
        .feature-readout.on { background: var(--success-bg); color: #039855; border-color: #abefc6; }
        .feature-readout.off { background: #f2f4f6; color: var(--text-light); }
        html.dark .detail-row { border-bottom-color: rgba(255,255,255,.06); }
        html.dark .feature-readout { border-color: rgba(255,255,255,.1); }
        html.dark .feature-readout.on { background: rgba(3,152,85,.15); color: #3ecf8e; border-color: rgba(62,207,142,.3); }
        html.dark .feature-readout.off { background: rgba(255,255,255,.04); color: var(--text-light); }

        /* ===== ALERTS ===== */
        .alert { display: flex; align-items: center; gap: 10px; padding: 12px 16px; border-radius: 9px; font-size: 13.5px; margin-bottom: 20px; }
        .alert-success { background: var(--success-bg); color: #039855; border: 1px solid #abefc6; }
        .alert-error { background: var(--danger-bg); color: #d92d20; border: 1px solid #fecdca; }
        .alert-warning { background: var(--warning-bg); color: #dc6803; border: 1px solid #fedf89; }

        /* ===== MODAL ===== */
        .modal-backdrop { position: fixed; inset: 0; background: rgba(15,23,42,.5); z-index: 200; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .modal { background: var(--white); border-radius: 14px; padding: 28px; width: min(500px, 100%); box-shadow: 0 24px 80px rgba(0,0,0,.2); position: relative; max-height: 90vh; overflow-y: auto; }
        .modal.modal-wide { width: min(920px, 100%); }
        .modal-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; }
        .modal-title { font-size: 17px; font-weight: 700; }
        .modal-close { background: none; border: none; font-size: 18px; color: var(--text-muted); padding: 4px; cursor: pointer; }
        .modal-close:hover { color: var(--text); }
        .modal-footer { display: flex; justify-content: flex-end; gap: 10px; margin-top: 24px; }

        /* ===== GUEST ITEM ===== */
        .guest-name-block strong { display: block; font-size: 13.5px; font-weight: 600; }
        .guest-name-block small { font-size: 11.5px; color: var(--text-muted); }

        /* ===== EMPTY STATE ===== */
        .empty-state { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; padding: 60px 20px; color: var(--text-light); text-align: center; }
        .empty-state i { font-size: 40px; color: #d1d5db; }
        .empty-state h3 { font-size: 15px; color: var(--text-muted); }
        .empty-state p { font-size: 13px; }

        /* ===== EVENT CARDS ===== */
        .events-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(300px, 100%), 1fr)); gap: 18px; }
        .event-card { background: var(--white); border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; box-shadow: var(--shadow); transition: box-shadow .2s; }
        .event-card:hover { box-shadow: var(--shadow-md); }
        .event-card-banner { background: linear-gradient(135deg, #e0e7ff, #c7d2fe); height: 80px; display: flex; align-items: center; justify-content: center; font-size: 38px; color: var(--primary); }
        .event-card-body { padding: 16px; }
        .event-card-title { font-size: 15px; font-weight: 700; margin-bottom: 4px; color: var(--text); }
        .event-card-meta { font-size: 12px; color: var(--text-muted); display: flex; align-items: center; gap: 6px; margin-bottom: 12px; }
        .event-card-stats { display: flex; gap: 14px; padding: 12px 0; border-top: 1px solid var(--border); border-bottom: 1px solid var(--border); margin-bottom: 12px; }
        .event-card-stat { text-align: center; flex: 1; }
        .event-card-stat .val { font-size: 18px; font-weight: 700; color: var(--text); }
        .event-card-stat .lbl { font-size: 10px; color: var(--text-muted); text-transform: uppercase; letter-spacing: .5px; }
        .event-card-actions { display: flex; gap: 8px; }

        /* ===== PROGRESS BAR ===== */
        .progress-bar { height: 8px; background: #e5e7eb; border-radius: 10px; overflow: hidden; }
        .progress-fill { height: 100%; background: var(--primary); border-radius: 10px; transition: width .4s; }
        .progress-fill.green { background: var(--success); }
        .progress-fill.amber { background: var(--warning); }
        .progress-fill.red { background: var(--danger); }
        .usage-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px 20px; }
        @media (max-width: 900px) { .usage-grid { grid-template-columns: 1fr; } }
        .usage-row { display: flex; flex-direction: column; gap: 5px; }
        .usage-head { display: flex; justify-content: space-between; align-items: baseline; font-size: 12.5px; }
        .usage-label { color: var(--text-muted); font-weight: 600; }
        .usage-value { color: var(--text-dark); font-weight: 700; }
        .usage-caption { font-size: 11.5px; color: var(--text-muted); }
        .usage-caption.warn { color: var(--warning); font-weight: 600; }
        .usage-caption.crit { color: var(--danger); font-weight: 600; }
        .locked-note { font-size: 12.5px; color: var(--text-muted); background: var(--page-bg); border: 1px solid var(--border); border-radius: 8px; padding: 10px 12px; }
        /* Katalog plan: satu baris bisa digeser ke samping (tidak menumpuk ke bawah) */
        .plan-row { display: flex; gap: 16px; overflow-x: auto; padding-bottom: 8px; scroll-snap-type: x proximity; scrollbar-width: thin; scrollbar-color: #d1d5db transparent; }
        .plan-row > .plan-option-card { flex: 0 0 min(300px, 82vw); scroll-snap-align: start; }
        .plan-row::-webkit-scrollbar { height: 8px; }
        .plan-row::-webkit-scrollbar-track { background: transparent; }
        .plan-row::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 999px; }
        .plan-row::-webkit-scrollbar-thumb:hover { background: #b9c0cc; }
        html.dark .plan-row { scrollbar-color: #2c3a4f transparent; }
        html.dark .plan-row::-webkit-scrollbar-thumb { background: #2c3a4f; }
        html.dark .plan-row::-webkit-scrollbar-thumb:hover { background: #3a4a63; }
        .plan-option-current { border-color: var(--primary); box-shadow: 0 0 0 1px var(--primary); }

        /* ===== FILTER / SEARCH TOOLBAR ===== */
        .filter-bar { padding: 14px 16px; border-bottom: 1px solid var(--border); background: var(--page-bg); }
        .filter-grid { display: grid; grid-template-columns: minmax(200px, 2fr) minmax(160px, 1fr) minmax(160px, 1fr) auto; gap: 12px 16px; align-items: end; }
        @media (max-width: 900px) { .filter-grid { grid-template-columns: 1fr 1fr; } .filter-actions { grid-column: 1 / -1; } }
        @media (max-width: 560px) { .filter-grid { grid-template-columns: 1fr; } }
        .filter-field { display: flex; flex-direction: column; gap: 5px; min-width: 0; }
        .filter-field .form-label { font-size: 11.5px; text-transform: uppercase; letter-spacing: .4px; color: var(--text-muted); margin: 0; }
        .filter-actions { display: flex; gap: 8px; align-items: center; }

        /* ===== QR DISPLAY ===== */
        .qr-box { background: var(--white); border: 2px solid var(--border); border-radius: 12px; padding: 16px; display: inline-block; text-align: center; }
        .qr-box img, .qr-box svg { width: 150px; height: 150px; }

        /* ===== SCANNER ===== */
        .scanner-wrap { max-width: 700px; margin: 0 auto; }
        #reader { border: 2px dashed var(--border); border-radius: 12px; overflow: hidden; }
        .scan-result { padding: 16px; border-radius: 10px; margin-top: 16px; display: flex; align-items: center; gap: 12px; }
        .scan-result.success { background: var(--success-bg); color: #039855; border: 1px solid #abefc6; }
        .scan-result.error { background: var(--danger-bg); color: #d92d20; border: 1px solid #fecdca; }
        .scan-result.warning { background: var(--warning-bg); color: #dc6803; border: 1px solid #fedf89; }
        .scan-result i { font-size: 22px; flex-shrink: 0; }

        /* ===== RESPONSIVE ===== */
        /* Dialog konfirmasi global selalu di tengah layar (bukan mengalir di bawah layout) */
        #confirmModal { position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 210; width: min(440px, calc(100vw - 32px)); }

        /* Tablet & ke bawah: sidebar jadi drawer, kartu boleh wrap */
        @media(max-width: 1024px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
            .sidebar { transform: translateX(-100%); width: min(var(--sidebar-w), 86vw); }
            .sidebar.open { transform: translateX(0); box-shadow: 0 10px 40px rgba(16,24,40,.2); }
            .main-content { margin-left: 0; }
            .hamburger { display: grid; }
            .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.4); z-index: 99; }
            .sidebar-overlay.show { display: block; }
            .card-header { flex-wrap: wrap; gap: 10px; }
            .page-body { padding: 20px; }
        }

        /* Tablet: grid katalog event pakai kartu lebih ramping agar 2 kolom */
        @media(max-width: 834px) {
            .events-grid { grid-template-columns: repeat(auto-fill, minmax(min(260px, 100%), 1fr)); }
        }

        /* Mobile: topbar dua baris (search full-width di baris kedua) */
        @media(max-width: 768px) {
            .topbar { flex-wrap: wrap; height: auto; min-height: 64px; padding: 10px 16px; row-gap: 10px; }
            .topbar-left { order: 1; }
            .topbar-actions { order: 2; }
            .topbar-search { order: 3; flex-basis: 100%; max-width: none; height: 40px; }
            .topbar-actions .btn { height: 38px; padding: 0 12px; font-size: 13px; }
            .topbar-actions { flex-wrap: wrap; justify-content: flex-end; row-gap: 8px; }
            .btn-icon { width: 38px; height: 38px; font-size: 15px; }
            .um-avatar { width: 38px; height: 38px; font-size: 13px; }
            .page-body { padding: 16px; }
            .page-title { font-size: 18px; }
            .card { padding: 16px; }
            .form-row { grid-template-columns: 1fr; }
            .feature-grid { grid-template-columns: 1fr; }
            .modal { padding: 22px 18px; }
            .modal-header { margin-bottom: 16px; }
            .modal-footer { flex-wrap: wrap; }
            thead th { padding: 10px 12px; }
            tbody td { padding: 11px 12px; }
            .scanner-container { max-width: 100%; }
        }

        /* Mobile kecil */
        @media(max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr 1fr; }
            .stat-value { font-size: 22px; }
            .topbar { padding: 8px 12px; }
            /* Tombol aksi topbar jadi icon-only supaya muat satu baris */
            .topbar-actions { gap: 8px; }
            .topbar-actions .btn { font-size: 0; padding: 0 10px; height: 38px; }
            .topbar-actions .btn > i { font-size: 14px; }
            .page-body { padding: 12px; }
            .modal-backdrop { padding: 10px; }
            .um-menu, .notif-dropdown { max-width: calc(100vw - 24px); }
            .event-card-stats { gap: 8px; }
            .empty-state { padding: 40px 12px; }
        }

        /* ===== SELECT2 ===== */
        .select2-container { width: 100%; }
        .modal .select2-container { width: 100% !important; }
        .select2-container--default .select2-selection--single {
            height: 42px; border: 1px solid var(--border); border-radius: 10px;
            background: var(--white); transition: border-color .15s, box-shadow .15s; box-shadow: var(--shadow);
        }
        .select2-container--default .select2-selection--single:focus,
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: var(--primary); box-shadow: 0 0 0 3px rgba(70,95,255,.12); outline: none;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 40px; padding-left: 14px; padding-right: 32px; color: var(--text); font-size: 14px;
        }
        .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #98a2b3; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; right: 8px; }
        .select2-container--default .select2-selection--single .select2-selection__clear { margin-right: 22px; }
        /* Varian kecil: sejajar tinggi dengan .btn-sm di header tabel */
        .filter-sm.select2-container--default .select2-selection--single { height: 34px; border-radius: 8px; }
        .filter-sm.select2-container--default .select2-selection--single .select2-selection__rendered { line-height: 32px; padding-left: 12px; padding-right: 28px; font-size: 13px; }
        .filter-sm.select2-container--default .select2-selection--single .select2-selection__arrow { height: 32px; right: 6px; }
        /* Tombol yang duduk sejajar filter .filter-sm — tinggi 34px identik */
        .btn-filter { height: 34px; }
        .select2-dropdown {
            border: 1px solid var(--border); border-radius: 8px; overflow: hidden;
            box-shadow: 0 12px 32px rgba(15,23,42,.14); background: var(--white);
        }
        .select2-container--default .select2-search--dropdown .select2-search__field {
            border: 1px solid var(--border); border-radius: 6px; padding: 8px 10px; outline: none;
        }
        .select2-container--default .select2-results__option { font-size: 13.5px; padding: 8px 12px; }
        .select2-container--default .select2-results__option--highlighted[aria-selected] { background: var(--primary); color: #fff; }
        .select2-container--default .select2-results__option[aria-selected=true] { background: var(--primary-light); color: var(--primary); }
        .select2-container--default .select2-results__option--highlighted[aria-selected=true] { background: var(--primary); color: #fff; }
        .select2-container--default .select2-selection--multiple { min-height: 40px; border: 1px solid var(--border); border-radius: 8px; }
        .select2-container--default .select2-selection--multiple .select2-selection__choice { background: var(--primary-light); border: none; color: var(--primary); border-radius: 5px; font-size: 12px; padding: 3px 8px; }

        /* ===== UTILS ===== */
        .flex { display: flex; }
        .flex-col { flex-direction: column; }
        .items-center { align-items: center; }
        .justify-between { justify-content: space-between; }
        .gap-2 { gap: 8px; }
        .gap-3 { gap: 12px; }
        .gap-4 { gap: 16px; }
        .mt-1 { margin-top: 4px; }
        .mt-2 { margin-top: 8px; }
        .mt-3 { margin-top: 12px; }
        .mt-4 { margin-top: 16px; }
        .mb-4 { margin-bottom: 16px; }
        .mb-6 { margin-bottom: 24px; }
        .text-muted { color: var(--text-muted); }
        .text-sm { font-size: 12px; }
        .font-bold { font-weight: 700; }
        .w-full { width: 100%; }
        .text-center { text-align: center; }
        .hidden { display: none !important; }

        /* ===== NOTIFICATION ===== */
        .notif-wrap { position: relative; }
        .notif-count { position: absolute; top: -6px; right: -6px; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 999px; background: #fd853a; color: #fff; font-size: 10px; font-weight: 700; display: grid; place-items: center; border: 2px solid var(--white); }
        .notif-dropdown { position: absolute; top: calc(100% + 10px); right: 0; width: 360px; max-width: calc(100vw - 32px); background: var(--white); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 12px 32px rgba(16,24,40,.12); padding: 12px; z-index: 300; display: none; }
        .notif-dropdown.open { display: block; animation: notifIn .15s ease; }
        @keyframes notifIn { from { opacity: 0; transform: scale(.96) translateY(-4px); } to { opacity: 1; transform: none; } }
        .notif-head { display: flex; align-items: center; justify-content: space-between; padding: 4px 8px 12px; }
        .notif-title { font-size: 16px; font-weight: 600; color: var(--text); }
        .notif-close { background: none; border: none; color: var(--text-muted); font-size: 15px; padding: 6px 8px; border-radius: 8px; }
        .notif-close:hover { background: var(--page-bg); color: var(--text); }
        .notif-divider { height: 1px; background: var(--border); margin: 0 -12px 8px; }
        .notif-list { max-height: 320px; overflow-y: auto; display: flex; flex-direction: column; }
        .notif-item { display: flex; align-items: flex-start; gap: 12px; padding: 12px; border-radius: 10px; }
        .notif-item:hover { background: var(--page-bg); }
        .notif-ico { width: 40px; height: 40px; border-radius: 50%; display: grid; place-items: center; font-size: 14px; flex-shrink: 0; }
        .notif-ico.success { background: var(--success-bg); color: var(--success); }
        .notif-ico.danger { background: var(--danger-bg); color: var(--danger); }
        .notif-ico.info { background: var(--primary-light); color: var(--primary); }
        .notif-body { flex: 1; min-width: 0; }
        .notif-text { font-size: 13px; color: var(--text-muted); line-height: 1.45; }
        .notif-text b { color: var(--text); font-weight: 600; }
        .notif-time { font-size: 11px; color: var(--text-light); margin-top: 4px; display: flex; align-items: center; gap: 6px; }
        .notif-time::before { content: ''; width: 3px; height: 3px; border-radius: 50%; background: currentColor; display: inline-block; }
        .notif-empty { padding: 28px 12px; text-align: center; color: var(--text-light); font-size: 13px; }
        .notif-empty i { font-size: 26px; display: block; margin-bottom: 8px; color: var(--border); }

        /* ===== USER MENU (topbar profile) ===== */
        .um-wrap { position: relative; }
        .um-trigger { display: flex; align-items: center; background: transparent; border: none; padding: 0; cursor: pointer; font-family: inherit; }
        .um-avatar { width: 44px; height: 44px; border-radius: 50%; background: var(--primary); color: #fff; font-size: 15px; font-weight: 600; display: grid; place-items: center; flex-shrink: 0; transition: box-shadow .15s; }
        .um-trigger:hover .um-avatar { box-shadow: 0 0 0 4px rgba(70,95,255,.14); }
        .um-menu { position: absolute; top: calc(100% + 8px); right: 0; width: 260px; background: var(--white); border: 1px solid var(--border); border-radius: 16px; box-shadow: 0 20px 24px -4px rgba(16,24,40,.1), 0 1px 2px rgba(16,24,40,.05); padding: 12px; display: none; flex-direction: column; gap: 4px; z-index: 300; }
        .um-menu.open { display: flex; animation: notifIn .15s ease; }
        .um-info { padding: 8px 12px; }
        .um-fullname { display: block; font-size: 14px; font-weight: 500; color: #344054; }
        .um-email { display: block; margin-top: 2px; font-size: 12px; color: #667085; }
        .um-divider { height: 1px; background: #f2f4f6; margin: 6px -12px; }
        .um-item { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 8px; font-size: 14px; font-weight: 500; color: #344054; transition: background .2s, color .2s; }
        .um-item i { font-size: 17px; color: #667085; transition: color .2s; width: 20px; text-align: center; }
        .um-item:hover, .um-item:focus-visible { background: #f2f4f6; color: #344054; outline: none; }
        .um-item:hover i { color: #344054; }
        .um-signout { color: #ef4444; }
        .um-signout i { font-size: 16px; color: #ef4444; }
        .um-signout:hover, .um-signout:hover i, .um-signout:focus-visible { background: #fef3f2; color: #dc2626; }
        form.um-form { width: 100%; }
        button.um-item { width: 100%; background: none; border: none; text-align: left; cursor: pointer; font-family: inherit; }
        html.dark .um-fullname, html.dark .um-item { color: #99a1b5; }
        html.dark .um-menu { box-shadow: 0 20px 24px -4px rgba(3,7,18,.5), 0 0 0 1px rgba(255,255,255,.04); }
        html.dark .um-email { color: #99a1b5; }
        html.dark .um-divider { background: #2c3a4f; }
        html.dark .um-item:hover, html.dark .um-item:focus-visible { background: rgba(255,255,255,.05); color: #d1d5db; }
        html.dark .um-item:hover i { color: #d1d5db; }
        html.dark .um-signout, html.dark .um-signout i { color: #f97066; }
        html.dark .um-signout:hover, html.dark .um-signout:hover i { background: rgba(239,68,68,.1); color: #f97066; }

        /* ===== DARK MODE ===== */
        html.dark {
            --page-bg: #101828;
            --white: #1e2635;
            --border: #2c3a4f;
            --text: #f2f4f6;
            --text-muted: #99a1b5;
            --text-light: #6a7282;
            --primary-light: rgba(70,95,255,.16);
            --success-bg: rgba(18,183,106,.14);
            --warning-bg: rgba(247,144,9,.14);
            --danger-bg: rgba(240,68,56,.14);
            --shadow: 0 1px 2px rgba(3,7,18,.35);
            --shadow-md: 0 4px 16px rgba(3,7,18,.5);
        }
        html.dark body { background: #101828; }
        html.dark .sidebar { background: #101828; }
        html.dark .topbar { background: #1e2635; }
        html.dark .nav-item { color: #99a1b5; }
        html.dark .nav-item:hover { background: rgba(255,255,255,.05); color: #f2f4f6; }
        html.dark .nav-item.active { background: var(--primary-light); color: #7d9aff; }
        html.dark .nav-item.active i { color: #7d9aff; }
        html.dark .btn-icon { background: #1e2635; border-color: #2c3a4f; color: #99a1b5; }
        html.dark .btn-icon:hover { background: #24304a; color: #f2f4f6; }
        html.dark .btn-secondary { background: #1e2635; border-color: #2c3a4f; color: #d6dbe4; }
        html.dark .btn-secondary:hover { background: #24304a; color: #fff; }
        html.dark .form-control { background: #141c2b; border-color: #2c3a4f; color: #f2f4f6; }
        html.dark .form-control:focus { border-color: #465fff; }
        html.dark .form-label { color: #99a1b5; }
        html.dark .form-group > label { color: #99a1b5; }
        html.dark .modal { background: #1e2635; }
        html.dark .table-wrap table { color: var(--text); }
        html.dark tbody td { border-bottom-color: #232f43; }
        html.dark .table-wrap.stack td { border-bottom-color: #232f43; }
        html.dark tbody tr:hover td { background: #182234; }
        html.dark .badge-green, html.dark .alert-success { color: #3ecf8e; }
        html.dark .badge-orange, html.dark .alert-warning { color: #fdbd7f; }
        html.dark .badge-red, html.dark .alert-error { color: #fda29b; }
        html.dark .alert-success { border-color: rgba(18,183,106,.35); }
        html.dark .alert-error { border-color: rgba(240,68,56,.35); }
        html.dark .alert-warning { border-color: rgba(247,144,9,.35); }
        html.dark .scan-result.success { color: #3ecf8e; border-color: rgba(18,183,106,.35); }
        html.dark .scan-result.error { color: #fda29b; border-color: rgba(240,68,56,.35); }
        html.dark .scan-result.warning { color: #fdbd7f; border-color: rgba(247,144,9,.35); }
        html.dark .stat-icon.green { color: #3ecf8e; } html.dark .stat-icon.green i { color: inherit; }
        html.dark .stat-icon.red { color: #f97066; } html.dark .stat-icon.orange { color: #fdbd7f; }
        html.dark .badge-gray { background: #1e293b; color: #99a1b5; }
        html.dark .badge-green, html.dark .badge-orange, html.dark .badge-red { background: #1e293b; }
        html.dark .badge-blue { background: #3b82f6; }
        html.dark .progress-bar { background: #2c3a4f; }
        html.dark .qr-box { background: #141c2b; border-color: #2c3a4f; }
        html.dark .empty-state i { color: #475467; }
        html.dark .notif-dropdown { box-shadow: 0 12px 32px rgba(3,7,18,.55); }
        html.dark .plan-card { background: rgba(255,255,255,.03); }
        html.dark .plan-title { color: #f2f4f6; }
        html.dark .plan-desc { color: #99a1b5; }
        html.dark .select2-container--default .select2-selection--single { background: #141c2b; border-color: #2c3a4f; }
        html.dark .select2-container--default .select2-selection--single .select2-selection__rendered { color: #f2f4f6; }
        html.dark .select2-container--default .select2-selection--single .select2-selection__arrow b { border-color: #99a1b5 transparent transparent transparent; }
        html.dark .select2-dropdown { background: #1e2635; border-color: #2c3a4f; }
        html.dark .select2-container--default .select2-search--dropdown .select2-search__field { background: #141c2b; border-color: #2c3a4f; color: #f2f4f6; }
        html.dark .select2-container--default .select2-results__option { color: #d6dbe4; }
    </style>
    @stack('styles')
</head>
<body>
<div class="layout">
    <!-- Sidebar overlay for mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="sidebar-brand-icon"><i class="fa-solid fa-ticket"></i></div>
            <div class="sidebar-brand-text">Event<span>Pass</span></div>
        </div>

        <nav class="sidebar-nav">
            @if(Auth::user()->role === 'staff')
                <div class="nav-section-title">Menu</div>
                <a href="{{ route('staff.events.index') }}" class="nav-item {{ request()->routeIs('staff.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-qrcode"></i> {{ __('app.nav.scanner') }}
                </a>
            @else
                <div class="nav-section-title">Menu</div>
                <a href="{{ route('dashboard') }}" class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-pie"></i> {{ __('app.nav.dashboard') }}
                </a>
                <a href="{{ route('events.index') }}" class="nav-item {{ request()->routeIs('events.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-days"></i> {{ __('app.nav.events') }}
                </a>
                <a href="{{ route('plans.usage') }}" class="nav-item {{ request()->routeIs('plans.usage') ? 'active' : '' }}">
                    <i class="fa-solid fa-boxes-stacked"></i> {{ __('app.nav.plans') }}
                </a>
                @if(Auth::user()->isAdmin())
                    <div class="nav-section-title">{{ __('app.nav.admin') }}</div>
                    <a href="{{ route('admin.events.index') }}" class="nav-item {{ request()->routeIs('admin.events.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-calendar-plus"></i> {{ __('app.nav.manage_events') }}
                    </a>
                    <a href="{{ route('admin.plans.index') }}" class="nav-item {{ request()->routeIs('admin.plans.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-layer-group"></i> {{ __('app.nav.manage_plans') }}
                    </a>
                    <a href="{{ route('admin.entitlements.index') }}" class="nav-item {{ request()->routeIs('admin.entitlements.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-clipboard-list"></i> {{ __('app.nav.allocations') }}
                    </a>
                    <a href="{{ route('admin.users.index') }}" class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                        <i class="fa-solid fa-users-gear"></i> {{ __('app.nav.manage_users') }}
                    </a>
                @endif
            @endif
        </nav>

        @if(Auth::user()->role !== 'staff')
        <div class="sidebar-footer">
            @php
                $planUser = Auth::user();
                $userPlan = $planUser->plan;
                $planAgg = null;
                if (! $planUser->isAdmin() && $planUser->organizer) {
                    $planEvents = App\Models\Event::where('organizer_id', $planUser->organizer->id)
                        ->with('entitlement')->get();
                    $planAgg = app(App\Services\UsageService::class)->remainingBatch($planEvents)['summary'];
                }
            @endphp
            <div class="plan-card">
                @if($planUser->isAdmin())
                    <span class="plan-badge">{{ __('app.plan.admin_badge') }}</span>
                    <h3 class="plan-title">{{ __('app.plan.admin_title') }}</h3>
                    <p class="plan-desc">{{ __('app.plan.admin_desc') }}</p>
                @else
                    <span class="plan-badge">{{ __('app.plan.per_event') }}</span>
                    <h3 class="plan-title">{{ __('app.plan.events_count', ['n' => $planAgg ? $planAgg['events'] : 0]) }}</h3>
                    <p class="plan-desc">
                        @if($planAgg && $planAgg['events'] > 0)
                            {{ __('app.plan.invitations_used', ['used' => number_format($planAgg['used'])]) }}
                            @if($planAgg['limit'] !== null)
                                {{ __('app.plan.quota_limit', ['limit' => number_format($planAgg['limit'])]) }}
                            @else
                                {{ __('app.plan.quota_unlimited') }}
                            @endif
                        @else
                            {{ __('app.plan.no_events') }}
                        @endif
                    </p>
                    <p class="plan-desc" style="margin-top:6px;font-size:11.5px;">
                        {{ __('app.plan.default', ['name' => $userPlan?->name ?? __('app.plan.free')]) }}
                    </p>
                @endif
            </div>
        </div>
        @endif
    </aside>

    <!-- Main content -->
    <div class="main-content">
        <!-- Topbar -->
        <header class="topbar">
            <div class="topbar-left">
                <button class="btn-icon hamburger" onclick="toggleSidebar()" aria-label="{{ __('app.layout.open_menu') }}"><i class="fa-solid fa-bars"></i></button>
            </div>
            @if(Auth::user()->role !== 'staff')
            <form class="topbar-search" action="{{ route('search') }}" method="GET" role="search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input type="text" id="topbarSearch" name="q" value="{{ request('q') }}" placeholder="{{ __('app.layout.search_placeholder') }}" autocomplete="off" aria-label="{{ __('app.layout.search_placeholder') }}">
                <kbd class="ts-kbd">Ctrl K</kbd>
            </form>
            @endif
            <div class="topbar-actions">
                @include('partials.notifications')
                <button type="button" class="btn-icon" id="themeToggle" aria-label="{{ __('app.layout.change_theme') }}">
                    <i class="fa-regular fa-moon" data-icon-light></i>
                    <i class="fa-regular fa-sun" data-icon-dark style="display:none;"></i>
                </button>
                @yield('topbar-actions')
                <div class="um-wrap" id="userMenuWrap">
                    <button type="button" class="um-trigger" id="userMenuBtn" aria-expanded="false" aria-haspopup="menu" aria-controls="user-menu" aria-label="User menu">
                        <span class="um-avatar">{{ strtoupper(substr(Auth::user()->name, 0, 2)) }}</span>
                    </button>
                    <div class="um-menu" id="user-menu" role="menu" aria-labelledby="userMenuBtn">
                        <div class="um-info">
                            <span class="um-fullname">{{ Auth::user()->name }}</span>
                            <span class="um-email">{{ Auth::user()->email }}</span>
                        </div>
                        <div class="um-divider"></div>
                        <a href="{{ route('profile.show') }}" role="menuitem" class="um-item {{ request()->routeIs('profile.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-gear"></i> {{ __('app.profile.nav') }}
                        </a>
                        <div class="um-divider"></div>
                        <form action="{{ route('logout') }}" method="POST" class="um-form">
                            @csrf
                            <button type="submit" role="menuitem" class="um-item um-signout">
                                <i class="fa-solid fa-right-from-bracket"></i> {{ __('app.action.logout') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page body -->
        <div class="page-body">
            @hasSection('page-title')
                @php $crumbHtml = trim($__env->yieldContent('breadcrumb')); @endphp
                <div class="page-head">
                    <h2 class="page-title">@yield('page-title')</h2>
                    @if($crumbHtml !== '')
                        {!! $crumbHtml !!}
                    @else
                        <nav class="page-crumb" aria-label="Breadcrumb">
                            <a href="{{ route('dashboard') }}">{{ __('app.nav.home') }}</a>
                            <i class="fa-solid fa-angle-right"></i>
                            <span class="current">@yield('page-title')</span>
                        </nav>
                    @endif
                </div>
            @endif

            @if(session('success'))
                <div class="alert alert-success">
                    <i class="fa-solid fa-circle-check"></i>
                    {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-xmark"></i>
                    {{ session('error') }}
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

<!-- Global confirm dialog (pengganti pop-up bawaan browser) -->
<div class="modal-backdrop hidden" id="confirmBackdrop"></div>
<div class="modal hidden" id="confirmModal" style="max-width:440px;">
    <div class="modal-header">
        <h3 class="modal-title" id="confirmModalTitle">{{ __('app.layout.confirm_title') }}</h3>
        <button type="button" class="modal-close" id="confirmModalX" aria-label="Tutup">&times;</button>
    </div>
    <div style="padding:14px 20px;font-size:13.5px;color:var(--text);line-height:1.55;" id="confirmModalText"></div>
    <div class="modal-footer">
        <button type="button" class="btn btn-secondary" id="confirmModalCancel">{{ __('app.action.cancel') }}</button>
        <button type="button" class="btn btn-danger" id="confirmModalYes">{{ __('app.layout.confirm_yes') }}</button>
    </div>
</div>

<script src="{{ asset('vendor/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/select2.min.js') }}"></script>
<script>
function toggleSidebar() {
    const open = document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('show', open);
    document.body.style.overflow = open ? 'hidden' : '';
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('show');
    document.body.style.overflow = '';
}
// Auto-dismiss alerts
setTimeout(() => {
    document.querySelectorAll('.alert').forEach(el => {
        el.style.transition = 'opacity .5s';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 500);
    });
}, 4000);

// ===== DARK / LIGHT MODE =====
const themeToggle = document.getElementById('themeToggle');
function syncThemeIcons() {
    const dark = document.documentElement.classList.contains('dark');
    themeToggle.querySelector('[data-icon-light]').style.display = dark ? 'none' : '';
    themeToggle.querySelector('[data-icon-dark]').style.display = dark ? '' : 'none';
}
if (themeToggle) {
    syncThemeIcons();
    themeToggle.addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('darkMode', JSON.stringify(dark));
        syncThemeIcons();
    });
}

// ===== SEARCH SHORTCUT (Ctrl/Cmd + K) =====
document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        const s = document.getElementById('topbarSearch');
        if (s) { s.focus(); s.select(); }
    }
});

// ===== NOTIFICATION DROPDOWN =====
const notifBtn = document.getElementById('notifBtn');
const notifDropdown = document.getElementById('notifDropdown');
if (notifBtn && notifDropdown) {
    const closeNotif = () => {
        notifDropdown.classList.remove('open');
        notifBtn.setAttribute('aria-expanded', 'false');
    };
    notifBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const open = notifDropdown.classList.toggle('open');
        notifBtn.setAttribute('aria-expanded', open);
        const count = notifBtn.querySelector('.notif-count');
        if (count && open) count.remove();
    });
    document.getElementById('notifClose').addEventListener('click', closeNotif);
    document.addEventListener('click', (e) => {
        if (!notifDropdown.contains(e.target) && !notifBtn.contains(e.target)) closeNotif();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeNotif();
    });
}

// User menu (topbar profile dropdown)
const umWrap = document.getElementById('userMenuWrap');
const umBtn = document.getElementById('userMenuBtn');
const umMenu = document.getElementById('user-menu');
function closeUserMenu() {
    umWrap.classList.remove('open');
    umMenu.classList.remove('open');
    umBtn.setAttribute('aria-expanded', 'false');
}
umBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    const open = umMenu.classList.toggle('open');
    umWrap.classList.toggle('open', open);
    umBtn.setAttribute('aria-expanded', open);
});
document.addEventListener('click', (e) => {
    if (!umMenu.contains(e.target) && !umBtn.contains(e.target)) closeUserMenu();
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeUserMenu();
});

// ===== Generic dropdown menus (copy pola user-menu; aktif via atribut data-dropdown) =====
document.querySelectorAll('.um-wrap[data-dropdown]').forEach((wrap) => {
    const btn = wrap.querySelector('[aria-haspopup="menu"]');
    const menu = wrap.querySelector('.um-menu');
    if (!btn || !menu) return;
    const close = () => {
        menu.classList.remove('open');
        btn.setAttribute('aria-expanded', 'false');
    };
    btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const open = menu.classList.toggle('open');
        btn.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', (e) => {
        if (!wrap.contains(e.target)) close();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') close();
    });
});

// ===== Global confirm dialog: form data-confirm menggantikan confirm() bawaan =====
(function () {
    const backdrop = document.getElementById('confirmBackdrop');
    const modal = document.getElementById('confirmModal');
    const titleEl = document.getElementById('confirmModalTitle');
    const textEl = document.getElementById('confirmModalText');
    const yesBtn = document.getElementById('confirmModalYes');
    const cancelBtn = document.getElementById('confirmModalCancel');
    const closeBtn = document.getElementById('confirmModalX');
    let pendingForm = null;

    function openDialog(form) {
        pendingForm = form;
        titleEl.textContent = form.getAttribute('data-confirm-title') || @json(__('app.layout.confirm_title'));
        textEl.textContent = form.getAttribute('data-confirm') || @json(__('app.layout.confirm_default'));
        yesBtn.textContent = form.getAttribute('data-confirm-cta') || @json(__('app.layout.confirm_yes'));
        backdrop.classList.remove('hidden');
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        yesBtn.focus();
    }
    function closeDialog() {
        backdrop.classList.add('hidden');
        modal.classList.add('hidden');
        document.body.style.overflow = '';
        if (pendingForm) pendingForm.dataset.confirmed = '';
        pendingForm = null;
    }
    yesBtn.addEventListener('click', () => {
        const form = pendingForm;
        closeDialog();
        if (!form) return;
        form.dataset.confirmed = '1';
        form.requestSubmit();
    });
    cancelBtn.addEventListener('click', closeDialog);
    closeBtn.addEventListener('click', closeDialog);
    backdrop.addEventListener('click', (e) => { if (e.target === backdrop) closeDialog(); });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeDialog();
    });
    document.addEventListener('submit', (e) => {
        const form = e.target.closest ? e.target.closest('form[data-confirm]') : null;
        if (!form || form.dataset.confirmed === '1') return;
        e.preventDefault();
        openDialog(form);
    });
})();
</script>
<script>
// Select2 for every native <select> on the page.
window.initSelect2 = function (element) {
    if (!element || !window.jQuery || !jQuery.fn.select2) return;
    const $select = jQuery(element);
    if ($select.hasClass('select2-hidden-accessible')) {
        $select.select2('destroy');
    }
    $select.select2({
        width: $select.data('select2-width') || '100%',
        minimumResultsForSearch: Infinity,
        containerCssClass: $select.data('select2-class') || undefined,
    });
};

document.addEventListener('DOMContentLoaded', function () {
    if (!window.jQuery || !jQuery.fn.select2) return;
    document.querySelectorAll('select:not([data-select2="off"])').forEach(function (element) {
        window.initSelect2(element);
    });
});
</script>
@stack('scripts')
</body>
</html>
