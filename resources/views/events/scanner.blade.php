@extends('layouts.app')

@section('title', __('app.event.scanner') . ' — ' . $event->name)
@section('page-title', __('app.scanner.title'))

@push('styles')
<style>
    /* ===== SCANNER: full-width two-column layout ===== */
    .scanner-layout { display: grid; grid-template-columns: 1fr 380px; gap: 20px; align-items: start; }
    .scanner-col-main { min-width: 0; }

    /* Info banner */
    .scanner-event-info { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; border-radius: 14px; padding: 20px 24px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .scanner-event-info h2 { font-size: 17px; font-weight: 700; margin-bottom: 4px; }
    .scanner-event-info p { font-size: 13px; opacity: .8; }
    .scanner-live-badge { background: rgba(0,0,0,.3); padding: 5px 12px; border-radius: 20px; font-size: 12px; display: flex; align-items: center; gap: 6px; white-space: nowrap; flex-shrink: 0; }
    .scanner-live-badge::before { content: ''; width: 8px; height: 8px; background: #22c55e; border-radius: 50%; animation: pulse 1.5s infinite; }
    @keyframes pulse { 0%,100% { opacity:1 } 50% { opacity:.4 } }

    /* Tabs */
    .scanner-tabs { display: flex; background: var(--page-bg); border-radius: 10px; padding: 4px; margin-bottom: 16px; border: 1px solid var(--border); }
    .scanner-tab { flex: 1; padding: 10px; text-align: center; font-size: 13.5px; font-weight: 600; border-radius: 8px; cursor: pointer; color: var(--text-muted); border: none; background: none; transition: all .15s; }
    .scanner-tab.active { background: var(--white); color: var(--primary); box-shadow: 0 1px 4px rgba(0,0,0,.1); }
    .tab-content { display: none; }
    .tab-content.active { display: block; }

    /* Camera area */
    .camera-wrap { position: relative; background: #0f172a; border-radius: 12px; overflow: hidden; min-height: 280px; }
    #reader { width: 100%; }
    #reader video { display: block; width: 100%; }
    #reader__scan_region { border-radius: 0 !important; }
    #reader__dashboard { background: transparent !important; border: none !important; padding: 0 !important; }
    #reader__dashboard_section_swaplink { display: none !important; }
    #reader__status_span { font-size: 12px !important; color: rgba(255,255,255,.6) !important; }

    /* Expand to fullscreen button */
    .camera-fs-btn { position: absolute; top: 10px; right: 10px; z-index: 10; background: rgba(0,0,0,.55); color: #fff; border: none; border-radius: 8px; width: 36px; height: 36px; display: grid; place-items: center; font-size: 14px; cursor: pointer; backdrop-filter: blur(4px); transition: background .15s; }
    .camera-fs-btn:hover { background: rgba(0,0,0,.85); }

    /* ===== FULLSCREEN CAMERA OVERLAY (seperti scan QRIS di aplikasi bank) ===== */
    .camera-fullscreen-overlay {
        display: none;
        position: fixed; inset: 0; z-index: 9999;
        background: #000;
        flex-direction: column;
    }
    .camera-fullscreen-overlay.active { display: flex; }

    .camera-fs-header {
        position: absolute; top: 0; left: 0; right: 0; z-index: 10;
        display: flex; align-items: center; justify-content: space-between;
        padding: env(safe-area-inset-top, 0px) 20px 16px;
        padding-top: max(env(safe-area-inset-top, 0px), 16px);
        background: linear-gradient(to bottom, rgba(0,0,0,.8), transparent);
        color: #fff;
    }
    .camera-fs-title { font-size: 16px; font-weight: 600; }
    .camera-fs-close {
        background: rgba(255,255,255,.15); border: none; color: #fff;
        border-radius: 10px; width: 44px; height: 44px;
        display: grid; place-items: center; font-size: 20px; cursor: pointer;
        backdrop-filter: blur(6px);
    }
    .camera-fs-close:hover { background: rgba(255,255,255,.3); }

    #readerFs { flex: 1; width: 100%; overflow: hidden; }
    #readerFs video { width: 100% !important; height: 100% !important; object-fit: cover; display: block; }
    #readerFs__scan_region { border-radius: 0 !important; }
    #readerFs__dashboard { display: none !important; }

    /* Viewfinder bracket (4 corner brackets) */
    .camera-fs-frame {
        position: absolute; top: 50%; left: 50%;
        transform: translate(-50%, calc(-50% - 24px));
        width: min(260px, 68vw); height: min(260px, 68vw);
        pointer-events: none; z-index: 5;
    }
    .camera-fs-frame::before, .camera-fs-frame::after,
    .camera-fs-frame > span::before, .camera-fs-frame > span::after {
        content: ''; position: absolute; width: 28px; height: 28px;
        border-color: #fff; border-style: solid;
    }
    .camera-fs-frame::before { top:0; left:0; border-width:3px 0 0 3px; border-radius:6px 0 0 0; }
    .camera-fs-frame::after  { top:0; right:0; border-width:3px 3px 0 0; border-radius:0 6px 0 0; }
    .camera-fs-frame > span::before { bottom:0; left:0; border-width:0 0 3px 3px; border-radius:0 0 0 6px; }
    .camera-fs-frame > span::after  { bottom:0; right:0; border-width:0 3px 3px 0; border-radius:0 0 6px 0; }

    /* Scanning line */
    .camera-fs-line {
        position: absolute; left: 50%; top: 50%;
        transform: translate(-50%, calc(-50% - 24px));
        width: min(244px, calc(68vw - 16px)); height: 2px;
        background: linear-gradient(to right, transparent, #465fff 30%, #465fff 70%, transparent);
        z-index: 6; pointer-events: none;
        animation: scanLine 2.2s ease-in-out infinite;
        transform-origin: center;
    }
    @keyframes scanLine {
        0%   { transform: translate(-50%, calc(-50% - 24px - min(110px, 30vw))); }
        50%  { transform: translate(-50%, calc(-50% - 24px + min(110px, 30vw))); }
        100% { transform: translate(-50%, calc(-50% - 24px - min(110px, 30vw))); }
    }

    .camera-fs-hint {
        position: absolute; top: 50%; left: 0; right: 0;
        transform: translateY(calc(-50% + min(148px, 38vw) - 8px));
        text-align: center; color: rgba(255,255,255,.75);
        font-size: 13px; z-index: 10; padding: 0 24px;
        pointer-events: none;
    }

    /* Result toast inside fullscreen */
    .camera-fs-toast {
        position: absolute; bottom: max(env(safe-area-inset-bottom, 0px), 32px); left: 20px; right: 20px;
        z-index: 20; border-radius: 16px; padding: 16px 18px;
        display: none; animation: slideInUp .25s ease;
        box-shadow: 0 8px 32px rgba(0,0,0,.35);
    }
    @keyframes slideInUp { from { opacity:0; transform:translateY(16px) } to { opacity:1; transform:translateY(0) } }
    .camera-fs-toast.valid   { background: #f0fdf4; border: 1.5px solid #86efac; }
    .camera-fs-toast.warning { background: #fffbeb; border: 1.5px solid #fcd34d; }
    .camera-fs-toast.error   { background: #fef2f2; border: 1.5px solid #fca5a5; }
    .fs-toast-title   { font-size: 15px; font-weight: 700; color: #101828; margin-bottom: 4px; }
    .fs-toast-sub     { font-size: 13px; color: #344054; }
    .fs-toast-actions { display: flex; gap: 8px; margin-top: 14px; flex-wrap: wrap; }

    /* Camera toolbar */
    .camera-toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 12px; }
    .camera-status { margin-top: 10px; font-size: 12.5px; color: var(--text-muted); text-align: center; }
    .camera-status.error { color: var(--danger); }

    /* Manual tab */
    .manual-input-group { display: flex; gap: 10px; }
    .manual-input-group input { flex: 1; min-width: 0; border: 2px solid var(--border); border-radius: 10px; padding: 12px 16px; font-size: 14px; outline: none; transition: border-color .15s; font-family: monospace; background: var(--white); color: var(--text); }
    .manual-input-group input:focus { border-color: var(--primary); }
    .manual-extra { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: center; margin-top: 12px; }
    .file-label { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 600; color: var(--primary); cursor: pointer; padding: 8px 12px; border: 1px solid #c7d2fe; border-radius: 8px; background: var(--primary-light); }
    .file-label input { display: none; }

    /* Scan result cards */
    #scanPanel:empty { display: none; }
    .scan-card { border-radius: 14px; padding: 18px; margin-bottom: 16px; border: 1.5px solid var(--border); background: var(--white); animation: slideIn .25s ease; }
    .scan-card.valid   { border-color: #86efac; background: #f0fdf4; }
    .scan-card.warning { border-color: #fcd34d; background: #fffbeb; }
    .scan-card.error   { border-color: #fca5a5; background: #fef2f2; }
    .scan-card.loading { border-color: #c7d2fe; background: #f5f7ff; }
    .scan-card-head { display: flex; align-items: flex-start; gap: 12px; }
    .scan-card-icon { font-size: 26px; flex-shrink: 0; margin-top: 1px; }
    .scan-card.valid .scan-card-icon   { color: var(--success); }
    .scan-card.warning .scan-card-icon { color: #d97706; }
    .scan-card.error .scan-card-icon   { color: var(--danger); }
    .scan-card.loading .scan-card-icon { color: var(--primary); }
    .scan-card-title { font-size: 16px; font-weight: 700; color: var(--text); }
    .scan-card-sub { font-size: 12.5px; color: var(--text-muted); margin-top: 2px; }
    .guest-meta-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 14px; }
    .guest-meta-item { background: var(--white); border: 1px solid var(--border); border-radius: 9px; padding: 8px 10px; }
    .guest-meta-item small { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; color: var(--text-light); font-weight: 700; }
    .guest-meta-item b { font-size: 13.5px; color: var(--text); }
    .scan-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--border); }
    .scan-actions label { font-size: 12.5px; font-weight: 600; color: var(--text-muted); }
    .scan-actions input[type=number] { width: 74px; border: 1.5px solid var(--border); border-radius: 8px; padding: 9px 10px; font-size: 14px; text-align: center; outline: none; background: var(--white); color: var(--text); }
    .scan-actions input[type=number]:focus { border-color: var(--primary); }
    .scan-actions .spacer { flex: 1; }
    .scan-note { margin-top: 10px; font-size: 12.5px; color: #92400e; background: rgba(255,255,255,.7); border-radius: 8px; padding: 8px 10px; }
    @keyframes slideIn { from { opacity:0; transform:translateY(-8px) } to { opacity:1; transform:translateY(0) } }

    /* Counter bar */
    .counter-bar { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0; background: var(--border); border: 1px solid var(--border); border-radius: 12px; overflow: hidden; margin-bottom: 16px; }
    .counter-item { text-align: center; padding: 14px 6px; background: var(--white); }
    .counter-val { font-size: 22px; font-weight: 700; color: var(--text); line-height: 1; }
    .counter-lbl { font-size: 10px; color: var(--text-light); text-transform: uppercase; letter-spacing: .5px; margin-top: 4px; }

    /* Recent check-ins */
    .recent-item { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--page-bg); animation: slideIn .3s ease; }
    .recent-item:last-child { border-bottom: none; }
    .recent-avatar { width: 34px; height: 34px; border-radius: 50%; background: #ecfdf3; color: var(--success); display: grid; place-items: center; font-weight: 700; font-size: 12px; flex-shrink: 0; }
    .recent-name { font-weight: 600; font-size: 13.5px; color: var(--text); }
    .recent-time { font-size: 11px; color: var(--text-light); margin-top: 1px; }
    .recent-badge { margin-left: auto; }

    /* ===== SIDE COLUMN — sticky, tinggi terkunci ke viewport ===== */
    /*
     * Kolom kanan di-sticky agar ikut scroll halaman tapi tidak melampaui viewport.
     * Tinggi maksimum = viewport dikurangi topbar (72px) dan padding page-body (28px atas).
     * Di dalam kolom, card Recent dibuat flex-grow + overflow scroll agar
     * #recentList tidak pernah jebol melewati batas bawah card kamera di kolom kiri.
     */
    .scanner-col-side {
        position: sticky;
        top: calc(72px + 28px); /* tinggi topbar + padding page-body */
        max-height: calc(100vh - 72px - 28px - 28px); /* sisakan juga padding bawah */
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 16px;
        overflow: hidden;
    }

    /* Card Recent harus mengisi sisa ruang kolom side yang tersisa */
    .recent-card {
        display: flex;
        flex-direction: column;
        min-height: 0;   /* penting: izinkan flex child menyusut */
        flex: 1;
        overflow: hidden; /* card frame tidak ikut scroll */
        /* padding card default (dari .card) masih berlaku untuk header,
           tapi bagian list kita atur sendiri agar tidak ada double padding */
        padding-bottom: 0;
    }

    /* List di dalam card recent: scroll di sini */
    #recentList {
        overflow-y: auto;
        flex: 1;
        min-height: 0;
        padding: 0 20px 16px; /* samakan dengan padding card */
        /* scrollbar tipis */
        scrollbar-width: thin;
        scrollbar-color: var(--border) transparent;
    }
    #recentList::-webkit-scrollbar { width: 4px; }
    #recentList::-webkit-scrollbar-track { background: transparent; }
    #recentList::-webkit-scrollbar-thumb { background: var(--border); border-radius: 4px; }

    /* ===== RESPONSIVE ===== */
    @media (max-width: 960px) {
        .scanner-layout { grid-template-columns: 1fr; }
        /* Di mobile/tablet kolom side tidak perlu sticky — ikut flow normal */
        .scanner-col-side {
            position: static;
            max-height: none;
            overflow: visible;
        }
        .recent-card { flex: none; }
        #recentList { overflow-y: visible; max-height: none; }
    }
    @media (max-width: 520px) {
        .scanner-event-info { flex-direction: column; align-items: flex-start; gap: 10px; }
        .guest-meta-grid { grid-template-columns: 1fr 1fr; }
        .manual-input-group { flex-direction: column; }
        .scan-actions .spacer { display: none; }
        .counter-val { font-size: 18px; }
        .counter-lbl { font-size: 9px; }
    }

    /* Dark mode */
    html.dark .scan-card.valid   { background: rgba(16,185,129,.08);  border-color: rgba(134,239,172,.3); }
    html.dark .scan-card.warning { background: rgba(245,158,11,.08);  border-color: rgba(252,211,77,.3); }
    html.dark .scan-card.error   { background: rgba(239,68,68,.08);   border-color: rgba(252,165,165,.3); }
    html.dark .scan-card.loading { background: rgba(99,102,241,.08);  border-color: rgba(199,210,254,.3); }
    html.dark .guest-meta-item { background: rgba(255,255,255,.04); }
    html.dark .camera-wrap { background: #000; }
    html.dark .counter-item { background: var(--white); }
    html.dark .scan-note { color: #fbbf24; background: rgba(255,255,255,.06); }
</style>
@endpush

@section('content')

{{-- Event Info Banner — full width --}}
<div class="scanner-event-info">
    <div>
        <h2>{{ $event->name }}</h2>
        <p>
            <i class="fa-solid fa-calendar"></i> {{ $event->starts_at->translatedFormat('d M Y, H:i') }}
            @if($event->venue_name) &nbsp;·&nbsp; <i class="fa-solid fa-location-dot"></i> {{ $event->venue_name }} @endif
        </p>
    </div>
    <div class="scanner-live-badge">{{ __('app.scanner.active') }}</div>
</div>

@if($scannerNotice)
<div style="background:var(--warning-bg);border:1px solid var(--warning);border-radius:10px;padding:12px 14px;font-size:13px;margin-bottom:20px;display:flex;gap:10px;align-items:flex-start;">
    <i class="fa-solid fa-circle-exclamation" style="color:var(--warning);margin-top:2px;flex-shrink:0;"></i>
    <span>{{ $scannerNotice }}</span>
</div>
@endif

{{-- Two-column layout: main (camera/manual) + side (counter, result, recent) --}}
<div class="scanner-layout">

    {{-- ===== MAIN COLUMN ===== --}}
    <div class="scanner-col-main">

        {{-- Tabs --}}
        <div class="scanner-tabs" role="tablist">
            <button type="button" class="scanner-tab active" onclick="switchTab('camera', this)" role="tab">
                <i class="fa-solid fa-camera"></i> {{ __('app.scanner.camera') }}
            </button>
            <button type="button" class="scanner-tab" onclick="switchTab('manual', this)" role="tab">
                <i class="fa-solid fa-keyboard"></i> {{ __('app.scanner.manual') }}
            </button>
        </div>

        {{-- Camera Tab --}}
        <div id="tab-camera" class="tab-content active">
            <div class="card" style="padding:16px;">
                <div class="camera-wrap">
                    <div id="reader"></div>
                    <button type="button" class="camera-fs-btn" id="expandBtn" onclick="openFullscreen()" title="{{ __('app.scanner.open_fullscreen') }}">
                        <i class="fa-solid fa-expand"></i>
                    </button>
                </div>
                <div class="camera-toolbar">
                    <button type="button" id="startBtn" class="btn btn-primary" onclick="startCamera()">
                        <i class="fa-solid fa-play"></i> {{ __('app.scanner.start_camera') }}
                    </button>
                    <button type="button" id="stopBtn" class="btn btn-secondary hidden" onclick="stopCamera()">
                        <i class="fa-solid fa-stop"></i> {{ __('app.scanner.stop_camera') }}
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="openFullscreen()" title="{{ __('app.scanner.fullscreen') }}">
                        <i class="fa-solid fa-expand"></i> {{ __('app.scanner.fullscreen') }}
                    </button>
                    <select id="cameraSelect" class="hidden" data-select2="off" onchange="restartCamera()" aria-label="{{ __('app.scanner.camera') }}"
                        style="height:38px;border:1px solid var(--border);border-radius:8px;padding:0 10px;font-size:13px;background:var(--page-bg);color:var(--text);flex:1;min-width:0;max-width:260px;"></select>
                </div>
                <div id="cameraStatus" class="camera-status">
                    {!! __('app.scanner.camera_status_initial') !!}
                </div>
            </div>
        </div>

        {{-- Manual Tab --}}
        <div id="tab-manual" class="tab-content">
            <div class="card">
                <p style="color:var(--text-muted);font-size:13px;margin-bottom:14px;">
                    {{ __('app.scanner.manual_desc') }}
                </p>
                <div class="manual-input-group">
                    <input type="text" id="manualToken" placeholder="{{ __('app.scanner.manual_placeholder') }}" autocomplete="off"
                        onkeydown="if(event.key==='Enter'){ event.preventDefault(); processManual(); }">
                    <button type="button" class="btn btn-primary" onclick="processManual()">
                        <i class="fa-solid fa-magnifying-glass"></i> {{ __('app.scanner.validate') }}
                    </button>
                </div>
                <div class="manual-extra">
                    <label class="file-label">
                        <i class="fa-solid fa-image"></i> {{ __('app.scanner.scan_from_image') }}
                        <input type="file" accept="image/*" onchange="scanImageFile(this)">
                    </label>
                </div>
                <div id="fileReader" style="position:absolute;left:-9999px;top:0;"></div>
            </div>
        </div>

    </div>{{-- /col-main --}}

    {{-- ===== SIDE COLUMN ===== --}}
    <div class="scanner-col-side">

        {{-- Counter bar --}}
        <div class="counter-bar">
            <div class="counter-item">
                <div class="counter-val" id="cntTotal">{{ $stats['total'] }}</div>
                <div class="counter-lbl">{{ __('app.scanner.total') }}</div>
            </div>
            <div class="counter-item">
                <div class="counter-val" id="cntCheckedIn" style="color:var(--success);">{{ $stats['checked_in'] }}</div>
                <div class="counter-lbl">{{ __('app.scanner.checkin') }}</div>
            </div>
            <div class="counter-item">
                <div class="counter-val" id="cntRemaining" style="color:#d97706;">{{ $stats['remaining'] }}</div>
                <div class="counter-lbl">{{ __('app.scanner.remaining') }}</div>
            </div>
            <div class="counter-item">
                <div class="counter-val" id="cntPct" style="color:var(--primary);">{{ $stats['percent'] }}%</div>
                <div class="counter-lbl">{{ __('app.scanner.attendance') }}</div>
            </div>
        </div>

        {{-- Shared result panel --}}
        <div id="scanPanel" aria-live="polite"></div>

        {{-- Recent Check-ins --}}
        <div class="card recent-card">
            <div class="card-header" style="margin-bottom:12px;flex-shrink:0;">
                <span class="card-title" style="font-size:14px;">
                    <i class="fa-solid fa-list-check" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.scanner.recent_checkins') }}
                </span>
                <button type="button" class="btn btn-secondary btn-xs" onclick="clearRecent()" title="{{ __('app.scanner.clear_list') }}">
                    <i class="fa-solid fa-broom"></i>
                </button>
            </div>
            <div id="recentList"></div>
        </div>

    </div>{{-- /col-side --}}

</div>{{-- /scanner-layout --}}

{{-- ===== FULLSCREEN CAMERA OVERLAY (seperti scan QRIS aplikasi bank) ===== --}}
<div class="camera-fullscreen-overlay" id="cameraFsOverlay">

    <div class="camera-fs-header">
        <span class="camera-fs-title"><i class="fa-solid fa-qrcode" style="margin-right:8px;"></i>{{ __('app.scanner.scan_qr') }}</span>
        <button type="button" class="camera-fs-close" onclick="closeFullscreen()" aria-label="{{ __('app.scanner.close') }}">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div id="readerFs"></div>

    <div class="camera-fs-frame"><span></span></div>
    <div class="camera-fs-line"></div>
    <div class="camera-fs-hint" id="fsHint">{{ __('app.scanner.aim_hint') }}</div>

    <div class="camera-fs-toast" id="fsToast"></div>

</div>

@endsection

@push('scripts')
<script src="{{ asset('vendor/html5-qrcode.min.js') }}"></script>
<script>
const SCAN_URL    = @json(route('events.scan', $event));
const CHECKIN_URL = @json(route('events.scan.checkin', $event));
const CSRF        = document.querySelector('meta[name=csrf-token]').getAttribute('content');
const STAFF_OPTIONS = @json($actorStaff === null
    ? $scannerStaff->map(fn ($s) => ['id' => $s->id, 'label' => $s->name.($s->role ? ' — '.$s->role : '')])->values()->all()
    : []);

// i18n strings for JS
const T = {
    cameraActive: @json(__('app.scanner.camera_active')),
    noCamera: @json(__('app.scanner.no_camera')),
    cameraDenied: @json(__('app.scanner.camera_denied')),
    cameraHttps: @json(__('app.scanner.camera_https')),
    libraryFail: @json(__('app.scanner.library_fail')),
    requesting: @json(__('app.scanner.requesting')),
    switchFail: @json(__('app.scanner.switch_fail')),
    aimHint: @json(__('app.scanner.aim_hint')),
    cameraUnavailable: @json(__('app.scanner.camera_unavailable')),
    validating: @json(__('app.scanner.validating')),
    pleaseWait: @json(__('app.scanner.please_wait')),
    alreadyCheckedIn: @json(__('app.scanner.already_checked_in')),
    qrInvalid: @json(__('app.scanner.qr_invalid')),
    qrInvalidMsg: @json(__('app.scanner.qr_invalid_msg')),
    connectionFailed: @json(__('app.scanner.connection_failed')),
    connectionRetry: @json(__('app.scanner.connection_retry')),
    noRecorder: @json(__('app.scanner.no_recorder')),
    category: @json(__('app.scanner.category')),
    quota: @json(__('app.scanner.quota')),
    rsvp: @json(__('app.scanner.rsvp')),
    rsvpPendingNote: @json(__('app.scanner.rsvp_pending_note')),
    cancel: @json(__('app.scanner.cancel')),
    confirmCheckin: @json(__('app.scanner.confirm_checkin')),
    people: @json(__('app.scanner.people')),
    checkinSuccess: @json(__('app.scanner.checkin_success')),
    checkinFailed: @json(__('app.scanner.checkin_failed')),
    serverError: @json(__('app.scanner.server_error')),
    serverRetry: @json(__('app.scanner.server_retry')),
    tokenEmpty: @json(__('app.scanner.token_empty')),
    qrUnreadable: @json(__('app.scanner.qr_unreadable')),
    minAttendees: @json(__('app.scanner.min_attendees')),
    attendeesLabel: @json(__('app.scanner.attendees_label')),
    processing: @json(__('app.scanner.processing')),
    noSession: @json(__('app.scanner.no_session')),
    rsvpOkSub: @json(__('app.scanner.rsvp_ok_sub')),
    rsvpDeclinedSub: @json(__('app.scanner.rsvp_declined_sub')),
    rsvpPendingSub: @json(__('app.scanner.rsvp_pending_sub')),
    rsvpDeclinedNote: @json(__('app.scanner.rsvp_declined_note')),
    rsvpPendingNote2: @json(__('app.scanner.rsvp_pending_note2')),
    recorder: @json(__('app.scanner.recorder')),
    eventNotStarted: @json(__('app.scanner.event_not_started')),
    eventEnded: @json(__('app.scanner.event_ended')),
    qrNotValid: @json(__('app.scanner.qr_not_valid')),
    alreadyCheckinShort: @json(__('app.scanner.already_checkin_short')),
};

const state = {
    total: {{ $stats['total'] }},
    checkedIn: {{ $stats['checked_in'] }},
    pendingToken: null,
    pendingGuest: null,
    busy: false,
};

let html5QrCode   = null;  // inline reader
let html5QrCodeFs = null;  // fullscreen reader
let cameraRunning    = false;
let cameraFsRunning  = false;
let lastScanAt = 0;
let resultSeq  = 0;
let recentItems = @json($recentCheckIns);

const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
}[char]));

const panel = () => document.getElementById('scanPanel');

// ===== STATS =====
function updateCounter(stats) {
    if (!stats) return;
    state.total     = Number(stats.total)      || 0;
    state.checkedIn = Number(stats.checked_in) || 0;
    document.getElementById('cntTotal').textContent     = state.total;
    document.getElementById('cntCheckedIn').textContent = state.checkedIn;
    document.getElementById('cntRemaining').textContent = Math.max(0, state.total - state.checkedIn);
    document.getElementById('cntPct').textContent       = (Number(stats.percent) || 0) + '%';
}

// ===== TABS =====
function switchTab(tab, button) {
    document.querySelectorAll('.tab-content').forEach((el) => el.classList.remove('active'));
    document.querySelectorAll('.scanner-tab').forEach((el) => el.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    if (button) button.classList.add('active');
    if (tab !== 'camera') stopCamera();
}

// ===== INLINE CAMERA =====
async function startCamera() {
    if (!window.Html5Qrcode) {
        setCameraStatus(T.libraryFail, true); return;
    }
    if (!window.isSecureContext) {
        setCameraStatus(T.cameraHttps, true); return;
    }
    if (cameraRunning) await stopCamera();
    if (cameraRunning) return;

    setCameraStatus(T.requesting);
    document.getElementById('startBtn').classList.add('hidden');
    document.getElementById('stopBtn').classList.remove('hidden');

    try {
        const cameras = await Html5Qrcode.getCameras();
        if (!cameras || cameras.length === 0) throw new Error(T.noCamera);

        const select = document.getElementById('cameraSelect');
        if (window.jQuery && jQuery(select).hasClass('select2-hidden-accessible')) jQuery(select).select2('destroy');
        select.innerHTML = cameras
            .map((c, i) => `<option value="${esc(c.id)}">${esc(c.label || ('Camera ' + (i+1)))}</option>`)
            .join('');
        select.classList.toggle('hidden', cameras.length < 2);

        const rear = cameras.find((c) => /back|rear|environment|belakang/i.test(c.label || ''));
        if (rear) select.value = rear.id;

        await startWithCamera(select.value || cameras[0].id);
        setCameraStatus(T.cameraActive);
    } catch (err) {
        console.error('Camera error:', err);
        await stopCamera();
        setTimeout(async () => {
            try {
                const cameras = await Html5Qrcode.getCameras();
                if (cameras && cameras.length > 0) {
                    await startWithCamera(cameras[0].id);
                    setCameraStatus(T.cameraActive);
                } else {
                    setCameraStatus(T.noCamera, true);
                }
            } catch (e2) {
                setCameraStatus(T.cameraDenied.replace(':error', e2?.message || e2), true);
            }
        }, 1000);
    }
}

async function startWithCamera(cameraId) {
    html5QrCode = new Html5Qrcode('reader', { formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE], verbose: false });
    await html5QrCode.start(
        { deviceId: { exact: cameraId } },
        { fps: 10, qrbox: (w, h) => { const s = Math.floor(Math.min(w, h) * 0.7); return { width: s, height: s }; }, aspectRatio: 1.0 },
        (text) => onDecoded(text),
        () => {}
    );
    cameraRunning = true;
    document.getElementById('startBtn').classList.add('hidden');
    document.getElementById('stopBtn').classList.remove('hidden');
}

async function stopCamera() {
    if (html5QrCode) {
        const inst = html5QrCode; html5QrCode = null; cameraRunning = false;
        try { if (inst.isScanning) await inst.stop(); inst.clear(); } catch (e) {}
    }
    cameraRunning = false;
    document.getElementById('startBtn').classList.remove('hidden');
    document.getElementById('stopBtn').classList.add('hidden');
}

async function restartCamera() {
    const select = document.getElementById('cameraSelect');
    if (!cameraRunning || !select.value) return;
    await stopCamera();
    try { await startWithCamera(select.value); setCameraStatus(T.cameraActive); }
    catch (e) { setCameraStatus(T.switchFail.replace(':error', e?.message || e), true); }
}

function setCameraStatus(message, isError = false) {
    const el = document.getElementById('cameraStatus');
    el.textContent = message;
    el.classList.toggle('error', isError);
}

function onDecoded(text) {
    if (state.pendingToken || state.busy) return;
    if (Date.now() - lastScanAt < 2000) return;
    lastScanAt = Date.now();
    validateToken(text);
}

// ===== FULLSCREEN CAMERA =====
async function openFullscreen() {
    const overlay = document.getElementById('cameraFsOverlay');
    overlay.classList.add('active');
    document.body.style.overflow = 'hidden';

    // Request native fullscreen on mobile
    try {
        if (overlay.requestFullscreen) await overlay.requestFullscreen();
        else if (overlay.webkitRequestFullscreen) await overlay.webkitRequestFullscreen();
    } catch (e) {}

    if (!window.Html5Qrcode) {
        document.getElementById('fsHint').textContent = T.libraryFail;
        return;
    }
    if (!window.isSecureContext) {
        document.getElementById('fsHint').textContent = T.cameraHttps;
        return;
    }

    try {
        const cameras = await Html5Qrcode.getCameras();
        if (!cameras || cameras.length === 0) {
            document.getElementById('fsHint').textContent = T.noCamera;
            return;
        }

        // Prefer rear/environment camera
        const preferred = cameras.find((c) => /back|rear|environment|belakang/i.test(c.label || '')) || cameras[cameras.length - 1];

        html5QrCodeFs = new Html5Qrcode('readerFs', { formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE], verbose: false });
        await html5QrCodeFs.start(
            { deviceId: { exact: preferred.id } },
            {
                fps: 15,
                qrbox: (w, h) => { const s = Math.floor(Math.min(w, h) * 0.65); return { width: s, height: s }; },
                aspectRatio: h / w, // portrait fill
                videoConstraints: { facingMode: 'environment' },
            },
            (text) => onDecodedFs(text),
            () => {}
        );
        cameraFsRunning = true;
        document.getElementById('fsHint').textContent = T.aimHint;
    } catch (err) {
        console.error('FS camera error:', err);
        // Fallback: try with facingMode environment
        try {
            if (html5QrCodeFs) { try { await html5QrCodeFs.stop(); } catch(e){} html5QrCodeFs = null; }
            html5QrCodeFs = new Html5Qrcode('readerFs', { formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE], verbose: false });
            await html5QrCodeFs.start(
                { facingMode: 'environment' },
                { fps: 15, qrbox: (w, h) => { const s = Math.floor(Math.min(w, h) * 0.65); return { width: s, height: s }; } },
                (text) => onDecodedFs(text),
                () => {}
            );
            cameraFsRunning = true;
            document.getElementById('fsHint').textContent = T.aimHint;
        } catch (e2) {
            document.getElementById('fsHint').textContent = T.cameraUnavailable;
        }
    }
}

async function closeFullscreen() {
    // Stop fullscreen camera
    if (html5QrCodeFs) {
        const inst = html5QrCodeFs; html5QrCodeFs = null; cameraFsRunning = false;
        try { if (inst.isScanning) await inst.stop(); inst.clear(); } catch (e) {}
    }
    cameraFsRunning = false;

    // Exit native fullscreen
    try {
        if (document.exitFullscreen) await document.exitFullscreen();
        else if (document.webkitExitFullscreen) await document.webkitExitFullscreen();
    } catch (e) {}

    document.getElementById('cameraFsOverlay').classList.remove('active');
    document.body.style.overflow = '';

    // Hide fs toast
    const toast = document.getElementById('fsToast');
    toast.style.display = 'none';
    toast.className = 'camera-fs-toast';
    toast.innerHTML = '';
}

// Handle native fullscreen exit (ESC key or browser button)
document.addEventListener('fullscreenchange', () => {
    if (!document.fullscreenElement) {
        const overlay = document.getElementById('cameraFsOverlay');
        if (overlay.classList.contains('active')) closeFullscreen();
    }
});
document.addEventListener('webkitfullscreenchange', () => {
    if (!document.webkitFullscreenElement) {
        const overlay = document.getElementById('cameraFsOverlay');
        if (overlay.classList.contains('active')) closeFullscreen();
    }
});

let lastFsScanAt = 0;
function onDecodedFs(text) {
    if (Date.now() - lastFsScanAt < 2500) return;
    lastFsScanAt = Date.now();
    validateTokenFs(text);
}

async function validateTokenFs(rawToken) {
    if (state.busy) return;
    state.busy = true;
    showFsToast('loading', T.validating, T.pleaseWait);

    try {
        const { ok, data } = await postJson(SCAN_URL, { token: rawToken });
        updateCounter(data.stats);

        if (ok && data.success) {
            state.pendingToken = rawToken;
            state.pendingGuest = data.guest;
            showFsConfirmCard(data.guest, data.state);
        } else if (data.state === 'already_checked_in') {
            state.pendingToken = null;
            const g = data.guest;
            const when = g?.checked_in_at ? formatDateTime(g.checked_in_at) : null;
            showFsToast('warning', T.alreadyCheckedIn, (g?.name || 'Guest') + (when ? ' — ' + when : ''));
        } else {
            state.pendingToken = null;
            showFsToast('error', T.qrInvalid, data.message || T.qrInvalidMsg);
        }
    } catch (e) {
        state.pendingToken = null;
        showFsToast('error', T.connectionFailed, T.connectionRetry);
    } finally {
        state.busy = false;
    }
}

function showFsToast(type, title, sub) {
    const toast = document.getElementById('fsToast');
    toast.className = 'camera-fs-toast ' + (type === 'loading' ? 'valid' : type);
    toast.innerHTML = `<div class="fs-toast-title">${esc(title)}</div><div class="fs-toast-sub">${esc(sub)}</div>`;
    toast.style.display = 'block';

    if (type === 'error' || type === 'warning') {
        setTimeout(() => { toast.style.display = 'none'; }, 4000);
    }
}

function showFsConfirmCard(guest, scanState) {
    const isPendingRsvp = scanState === 'pending_rsvp';
    const toast = document.getElementById('fsToast');
    const staffPicker = STAFF_OPTIONS.length
        ? `<div style="margin-top:10px;"><select id="fsStaffSelect" style="width:100%;height:34px;border:1px solid #d1d5db;border-radius:8px;padding:0 8px;font-size:13px;background:#fff;color:#101828;">
            <option value="">${esc(T.noRecorder)}</option>
            ${STAFF_OPTIONS.map((o) => '<option value="' + o.id + '">' + esc(o.label) + '</option>').join('')}
           </select></div>` : '';
    toast.className = 'camera-fs-toast ' + (isPendingRsvp ? 'warning' : 'valid');
    toast.innerHTML = `
        <div class="fs-toast-title">${esc(guest.name)}</div>
        <div class="fs-toast-sub">${esc(T.category)}: ${esc(guest.category || '-')} · ${esc(T.quota)}: ${esc(guest.quota)} · ${esc(T.rsvp)}: ${esc(guest.rsvp_status)}</div>
        ${isPendingRsvp ? '<div style="font-size:12px;color:#92400e;margin-top:6px;"><i class="fa-solid fa-circle-info"></i> ' + esc(T.rsvpPendingNote) + '</div>' : ''}
        ${staffPicker}
        <div class="fs-toast-actions">
            <button type="button" class="btn btn-secondary btn-sm" onclick="cancelFsPending()" style="flex:1;">${esc(T.cancel)}</button>
            <button type="button" class="btn btn-success btn-sm" id="fsConfirmBtn" onclick="confirmFsCheckIn()" style="flex:2;">
                <i class="fa-solid fa-check"></i> ${esc(T.confirmCheckin)} (${esc(guest.quota)} ${esc(T.people)})
            </button>
        </div>
        <div id="fsInlineError" style="display:none;margin-top:8px;font-size:12px;color:#d92d20;font-weight:600;"></div>`;
    toast.style.display = 'block';
}

function cancelFsPending() {
    state.pendingToken = null;
    state.pendingGuest = null;
    const toast = document.getElementById('fsToast');
    toast.style.display = 'none';
    toast.className = 'camera-fs-toast';
    toast.innerHTML = '';
}

async function confirmFsCheckIn() {
    if (!state.pendingToken || state.busy) return;
    const quota = Number(state.pendingGuest?.quota || 1);
    const btn = document.getElementById('fsConfirmBtn');
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i>'; }
    state.busy = true;

    try {
        const staffSel = document.getElementById('fsStaffSelect');
        const { ok, data } = await postJson(CHECKIN_URL, {
            token: state.pendingToken,
            attendees: quota,
            staff_id: staffSel ? staffSel.value : null,
        });
        updateCounter(data.stats);

        if (ok && data.success) {
            addRecent(data.guest, quota);
            state.pendingToken = null;
            state.pendingGuest = null;
            showFsToast('valid', T.checkinSuccess, data.guest.name + ' · ' + quota + ' ' + T.people + ' · ' + (data.guest.category || '-'));
            setTimeout(() => cancelFsPending(), 4000);
        } else if (data.state === 'already_checked_in') {
            state.pendingToken = null;
            showFsToast('warning', T.alreadyCheckedIn, T.alreadyCheckinShort.replace(':name', data.guest?.name || 'Guest'));
        } else {
            const errEl = document.getElementById('fsInlineError');
            if (errEl) { errEl.textContent = firstError(data) || T.checkinFailed; errEl.style.display = 'block'; }
        }
    } catch (e) {
        const errEl = document.getElementById('fsInlineError');
        if (errEl) { errEl.textContent = T.serverError; errEl.style.display = 'block'; }
    } finally {
        state.busy = false;
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fa-solid fa-check"></i> ' + esc(T.confirmCheckin) + ' (' + (state.pendingGuest?.quota || 1) + ' ' + T.people + ')'; }
    }
}

// ===== MANUAL =====
function processManual() {
    const input = document.getElementById('manualToken');
    const token = input.value.trim();
    if (!token) { renderError(T.tokenEmpty); return; }
    validateToken(token);
    input.value = '';
}

async function scanImageFile(input) {
    const file = input.files && input.files[0];
    if (!file) return;
    if (!window.Html5Qrcode) { renderError(T.libraryFail); input.value = ''; return; }
    const fileScanner = new Html5Qrcode('fileReader', { verbose: false });
    try {
        const text = await fileScanner.scanFile(file, false);
        await fileScanner.clear();
        validateToken(text);
    } catch (e) {
        try { await fileScanner.clear(); } catch (_) {}
        renderError(T.qrUnreadable);
    } finally { input.value = ''; }
}

// ===== VALIDATION (inline) =====
async function validateToken(rawToken) {
    if (state.busy) return;
    state.busy = true;
    renderLoading();
    try {
        const { ok, data } = await postJson(SCAN_URL, { token: rawToken });
        updateCounter(data.stats);
        if (ok && data.success) {
            state.pendingToken = rawToken;
            state.pendingGuest = data.guest;
            renderConfirmCard(data.guest, data.state);
        } else if (data.state === 'already_checked_in') {
            state.pendingToken = null; renderAlready(data.guest);
        } else if (data.state === 'event_not_started') {
            state.pendingToken = null; renderTimingError('event_not_started', data.message);
        } else if (data.state === 'event_ended') {
            state.pendingToken = null; renderTimingError('event_ended', data.message);
        } else {
            state.pendingToken = null; renderError(data.message || T.qrInvalidMsg);
        }
    } catch (e) {
        state.pendingToken = null; renderError(T.serverRetry);
    } finally { state.busy = false; }
}

async function confirmCheckIn() {
    if (!state.pendingToken || state.busy) return;
    const input    = document.getElementById('attendeeInput');
    const attendees = Number(input ? input.value : 0);
    const quota    = Number(state.pendingGuest?.quota || 1);
    if (!Number.isInteger(attendees) || attendees < 1) { showInlineError(T.minAttendees); return; }
    if (attendees > quota) { showInlineError(T.minAttendees.replace('1', quota)); return; }

    state.busy = true;
    setConfirmBusy(true);
    try {
        const staffSel = document.getElementById('staffIdSelect');
        const { ok, data } = await postJson(CHECKIN_URL, {
            token: state.pendingToken,
            attendees: attendees,
            staff_id: staffSel ? staffSel.value : null,
        });
        updateCounter(data.stats);
        if (ok && data.success) {
            addRecent(data.guest, attendees);
            state.pendingToken = null; state.pendingGuest = null;
            renderSuccess(data.guest, attendees);
        } else if (data.state === 'already_checked_in') {
            state.pendingToken = null; renderAlready(data.guest);
        } else if (data.state === 'event_not_started') {
            state.pendingToken = null; renderTimingError('event_not_started', data.message);
        } else if (data.state === 'event_ended') {
            state.pendingToken = null; renderTimingError('event_ended', data.message);
        } else {
            showInlineError(firstError(data) || T.checkinFailed);
        }
    } catch (e) {
        showInlineError(T.serverRetry);
    } finally { state.busy = false; setConfirmBusy(false); }
}

function cancelPending() {
    state.pendingToken = null; state.pendingGuest = null;
    resultSeq++;
    panel().innerHTML = '';
}

// ===== RENDERING =====
function renderLoading() {
    resultSeq++;
    panel().innerHTML = `
        <div class="scan-card loading">
            <div class="scan-card-head">
                <i class="fa-solid fa-spinner fa-spin scan-card-icon"></i>
                <div><div class="scan-card-title">${esc(T.validating)}</div><div class="scan-card-sub">${esc(T.pleaseWait)}</div></div>
            </div>
        </div>`;
}

function renderConfirmCard(guest, scanState) {
    const isPendingRsvp = scanState === 'pending_rsvp';
    const isDeclined    = guest.rsvp_status === 'declined';
    const rsvpLabel     = guest.rsvp_status === 'attending' ? 'Attending' : (isDeclined ? 'Declined' : 'Pending');
    const rsvpSub       = isDeclined
        ? T.rsvpDeclinedSub
        : (isPendingRsvp ? T.rsvpPendingSub : T.rsvpOkSub);
    const rsvpNote      = isDeclined
        ? '<div class="scan-note"><i class="fa-solid fa-circle-info"></i> ' + esc(T.rsvpDeclinedNote) + '</div>'
        : (isPendingRsvp ? '<div class="scan-note"><i class="fa-solid fa-circle-info"></i> ' + esc(T.rsvpPendingNote2) + '</div>' : '');
    const staffPicker   = STAFF_OPTIONS.length
        ? `<div style="margin-top:12px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                <label for="staffIdSelect" style="font-size:13px;color:var(--text-muted);white-space:nowrap;">${esc(T.recorder)}</label>
                <select id="staffIdSelect" style="flex:1;min-width:150px;max-width:260px;height:36px;border:1px solid var(--border);border-radius:8px;padding:0 10px;font-size:13.5px;background:var(--white);color:var(--text);">
                    <option value="">${esc(T.noRecorder)}</option>
                    ${STAFF_OPTIONS.map((o) => '<option value="' + o.id + '">' + esc(o.label) + '</option>').join('')}
                </select>
            </div>` : '';
    resultSeq++;
    panel().innerHTML = `
        <div class="scan-card ${isPendingRsvp ? 'warning' : 'valid'}">
            <div class="scan-card-head">
                <i class="fa-solid ${isPendingRsvp ? 'fa-triangle-exclamation' : 'fa-circle-check'} scan-card-icon"></i>
                <div>
                    <div class="scan-card-title">${esc(guest.name)}</div>
                    <div class="scan-card-sub">${rsvpSub}</div>
                </div>
            </div>
            <div class="guest-meta-grid">
                <div class="guest-meta-item"><small>${esc(T.category)}</small><b>${esc(guest.category || '-')}</b></div>
                <div class="guest-meta-item"><small>${esc(T.quota)}</small><b>${esc(guest.quota)} ${esc(T.people)}</b></div>
                <div class="guest-meta-item"><small>${esc(T.rsvp)}</small><b>${esc(rsvpLabel)}</b></div>
            </div>
            ${staffPicker}
            <div class="scan-actions">
                <label for="attendeeInput">${esc(T.attendeesLabel)}</label>
                <input type="number" id="attendeeInput" min="1" max="${esc(guest.quota)}" value="${esc(guest.quota)}" inputmode="numeric">
                <span style="font-size:12.5px;color:var(--text-muted);">${esc(T.attendeesLabel)} / ${esc(guest.quota)}</span>
                <span class="spacer"></span>
                <button type="button" class="btn btn-secondary btn-sm" onclick="cancelPending()">${esc(T.cancel)}</button>
                <button type="button" class="btn btn-success btn-sm" id="confirmBtn" onclick="confirmCheckIn()">
                    <i class="fa-solid fa-check"></i> ${esc(T.confirmCheckin)}
                </button>
            </div>
            ${rsvpNote}
            <div id="inlineError" style="display:none;margin-top:10px;font-size:12.5px;color:var(--danger);font-weight:600;"></div>
        </div>`;
}

function renderSuccess(guest, attendees) {
    const seq = ++resultSeq;
    panel().innerHTML = `
        <div class="scan-card valid">
            <div class="scan-card-head">
                <i class="fa-solid fa-circle-check scan-card-icon"></i>
                <div>
                    <div class="scan-card-title">${esc(T.checkinSuccess)}</div>
                    <div class="scan-card-sub">${esc(guest.name)} · ${esc(attendees)} ${esc(T.people)} · ${esc(guest.category || '-')}</div>
                </div>
            </div>
        </div>`;
    setTimeout(() => { if (seq === resultSeq) panel().innerHTML = ''; }, 6000);
}

function renderAlready(guest) {
    const when   = guest?.checked_in_at ? formatDateTime(guest.checked_in_at) : null;
    const people = guest?.attendees_checked ? guest.attendees_checked + ' ' + T.people : null;
    resultSeq++;
    panel().innerHTML = `
        <div class="scan-card warning">
            <div class="scan-card-head">
                <i class="fa-solid fa-triangle-exclamation scan-card-icon"></i>
                <div>
                    <div class="scan-card-title">${esc(T.alreadyCheckedIn)}</div>
                    <div class="scan-card-sub">${esc(guest?.name || 'Guest')}${when ? ' — ' + esc(when) : ''}${people ? ' (' + esc(people) + ')' : ''}</div>
                </div>
            </div>
        </div>`;
}

function renderTimingError(type, message) {
    const isNotStarted = type === 'event_not_started';
    resultSeq++;
    panel().innerHTML = `
        <div class="scan-card warning">
            <div class="scan-card-head">
                <i class="fa-solid ${isNotStarted ? 'fa-clock' : 'fa-calendar-xmark'} scan-card-icon"></i>
                <div>
                    <div class="scan-card-title">${isNotStarted ? esc(T.eventNotStarted) : esc(T.eventEnded)}</div>
                    <div class="scan-card-sub">${esc(message)}</div>
                </div>
            </div>
        </div>`;
}

function renderError(message) {
    resultSeq++;
    panel().innerHTML = `
        <div class="scan-card error">
            <div class="scan-card-head">
                <i class="fa-solid fa-circle-xmark scan-card-icon"></i>
                <div>
                    <div class="scan-card-title">${esc(T.qrNotValid)}</div>
                    <div class="scan-card-sub">${esc(message)}</div>
                </div>
            </div>
        </div>`;
}

function showInlineError(message) {
    const el = document.getElementById('inlineError');
    if (!el) { renderError(message); return; }
    el.textContent = message;
    el.style.display = 'block';
}

function setConfirmBusy(busy) {
    const btn = document.getElementById('confirmBtn');
    if (!btn) return;
    btn.disabled = busy;
    btn.innerHTML = busy ? '<i class="fa-solid fa-spinner fa-spin"></i> ' + esc(T.processing) : '<i class="fa-solid fa-check"></i> ' + esc(T.confirmCheckin);
}

// ===== RECENT CHECK-INS =====
function addRecent(guest, attendees) {
    recentItems.unshift({ name: guest.name, category: guest.category, attendees: attendees, checked_in: new Date().toISOString() });
    if (recentItems.length > 20) recentItems.pop();
    renderRecent();
}

function renderRecent() {
    const container = document.getElementById('recentList');
    if (!recentItems.length) {
        container.innerHTML = '<div style="text-align:center;padding:24px;color:var(--text-light);font-size:13px;"><i class="fa-solid fa-qrcode" style="font-size:24px;display:block;margin-bottom:8px;color:var(--border);"></i>' + esc(T.noSession) + '</div>';
        return;
    }
    container.innerHTML = recentItems.map((item) => `
        <div class="recent-item">
            <div class="recent-avatar">${esc(String(item.name || '?').substring(0, 2).toUpperCase())}</div>
            <div>
                <div class="recent-name">${esc(item.name)}</div>
                <div class="recent-time">${esc(formatDateTime(item.checked_in))} · ${esc(item.attendees || 1)} orang</div>
            </div>
            <span class="badge badge-blue recent-badge">${esc(item.category || '-')}</span>
            <span class="badge badge-green"><i class="fa-solid fa-check"></i></span>
        </div>`).join('');
}

function clearRecent() { recentItems = []; renderRecent(); }

// ===== HELPERS =====
async function postJson(url, payload) {
    const response = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(payload),
    });
    let data = {};
    try { data = await response.json(); } catch (e) {}
    return { ok: response.ok, status: response.status, data };
}

function firstError(data) {
    if (!data) return '';
    if (data.errors) { const v = Object.values(data.errors).flat(); if (v.length) return v[0]; }
    return data.message || '';
}

function formatDateTime(value) {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return date.toLocaleString(@json(app()->getLocale()) + '-' + @json(strtoupper(app()->getLocale())), { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}

renderRecent();

window.addEventListener('beforeunload', () => {
    if (html5QrCode)   try { html5QrCode.stop();   } catch (e) {}
    if (html5QrCodeFs) try { html5QrCodeFs.stop();  } catch (e) {}
});
</script>
@endpush
