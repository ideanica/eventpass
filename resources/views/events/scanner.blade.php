@extends('layouts.app')

@section('title', 'Scanner — ' . $event->name)
@section('page-title', 'QR Scanner')

@section('topbar-actions')
    <a href="{{ route('events.show', $event) }}" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Kembali
    </a>
@endsection

@push('styles')
<style>
    .scanner-container { max-width: 720px; margin: 0 auto; }
    .scanner-event-info { background: linear-gradient(135deg, var(--primary), var(--primary-dark)); color: #fff; border-radius: 14px; padding: 20px 24px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .scanner-event-info h2 { font-size: 17px; font-weight: 700; margin-bottom: 4px; }
    .scanner-event-info p { font-size: 13px; opacity: .8; }
    .scanner-live-badge { background: rgba(0,0,0,.3); padding: 5px 12px; border-radius: 20px; font-size: 12px; display: flex; align-items: center; gap: 6px; white-space: nowrap; }
    .scanner-live-badge::before { content: ''; width: 8px; height: 8px; background: #22c55e; border-radius: 50%; animation: pulse 1.5s infinite; }
    @keyframes pulse { 0%,100% { opacity:1 } 50% { opacity:.4 } }

    @media (prefers-color-scheme: dark) {
        .scanner-live-badge { background: rgba(0,0,0,.5); }
        .scanner-live-badge::before { background: #86efac; }
    }

    .scanner-tabs { display: flex; background: var(--page-bg); border-radius: 10px; padding: 4px; margin-bottom: 20px; }
    .scanner-tab { flex: 1; padding: 10px; text-align: center; font-size: 13.5px; font-weight: 600; border-radius: 8px; cursor: pointer; color: var(--text-muted); border: none; background: none; transition: all .15s; }
    .scanner-tab.active { background: #fff; color: var(--primary); box-shadow: 0 1px 4px rgba(0,0,0,.1); }

    .tab-content { display: none; }
    .tab-content.active { display: block; }

    #reader { border-radius: 12px; overflow: hidden; background: #0f172a; min-height: 280px; }
    #reader video { border-radius: 12px; }

    /* Override html5-qrcode library default styles */
    #reader__scan_region { border-radius: 12px !important; }
    #reader__dashboard { background: transparent !important; border: none !important; padding: 0 !important; }
    #reader__dashboard_section_swaplink { display: none !important; }
    #reader__status_span { font-size: 12px !important; }

    .camera-toolbar { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 12px; }
    .camera-toolbar select { border: 1px solid var(--border); border-radius: 8px; padding: 8px 10px; font-size: 13px; background: var(--page-bg); max-width: 100%; }
    .camera-status { margin-top: 10px; font-size: 12.5px; color: var(--text-muted); text-align: center; }
    .camera-status.error { color: var(--danger); }

    .manual-wrap { max-width: 520px; margin: 0 auto; }
    .manual-input-group { display: flex; gap: 10px; }
    .manual-input-group input { flex: 1; min-width: 0; border: 2px solid var(--border); border-radius: 10px; padding: 12px 16px; font-size: 14px; outline: none; transition: border-color .15s; font-family: monospace; }
    .manual-input-group input:focus { border-color: var(--primary); }
    .manual-extra { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: center; margin-top: 12px; }
    .file-label { display: inline-flex; align-items: center; gap: 6px; font-size: 12.5px; font-weight: 600; color: var(--primary); cursor: pointer; padding: 8px 12px; border: 1px solid #c7d2fe; border-radius: 8px; background: var(--primary-light); }
    .file-label input { display: none; }

    /* ===== SHARED SCAN RESULT ===== */
    #scanPanel:empty { display: none; }
    .scan-card { border-radius: 14px; padding: 18px; margin-bottom: 16px; border: 1.5px solid var(--border); background: #fff; animation: slideIn .25s ease; }
    .scan-card.valid { border-color: #86efac; background: #f0fdf4; }
    .scan-card.warning { border-color: #fcd34d; background: #fffbeb; }
    .scan-card.error { border-color: #fca5a5; background: #fef2f2; }
    .scan-card.loading { border-color: #c7d2fe; background: #f5f7ff; }
    .scan-card-head { display: flex; align-items: flex-start; gap: 12px; }
    .scan-card-icon { font-size: 26px; flex-shrink: 0; margin-top: 1px; }
    .scan-card.valid .scan-card-icon { color: var(--success); }
    .scan-card.warning .scan-card-icon { color: #d97706; }
    .scan-card.error .scan-card-icon { color: var(--danger); }
    .scan-card.loading .scan-card-icon { color: var(--primary); }
    .scan-card-title { font-size: 16px; font-weight: 700; color: var(--text); }
    .scan-card-sub { font-size: 12.5px; color: var(--text-muted); margin-top: 2px; }
    .guest-meta-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 14px; }
    .guest-meta-item { background: #fff; border: 1px solid var(--border); border-radius: 9px; padding: 8px 10px; }
    .guest-meta-item small { display: block; font-size: 10px; text-transform: uppercase; letter-spacing: .5px; color: var(--text-light); font-weight: 700; }
    .guest-meta-item b { font-size: 13.5px; color: var(--text); }
    .scan-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 14px; padding-top: 14px; border-top: 1px dashed var(--border); }
    .scan-actions label { font-size: 12.5px; font-weight: 600; color: var(--text-muted); }
    .scan-actions input[type=number] { width: 74px; border: 1.5px solid var(--border); border-radius: 8px; padding: 9px 10px; font-size: 14px; text-align: center; outline: none; }
    .scan-actions input[type=number]:focus { border-color: var(--primary); }
    .scan-actions .spacer { flex: 1; }
    .scan-note { margin-top: 10px; font-size: 12.5px; color: #92400e; background: rgba(255,255,255,.7); border-radius: 8px; padding: 8px 10px; }

    .recent-list { margin-top: 24px; }
    .recent-list h3 { font-size: 14px; font-weight: 700; color: var(--text-muted); margin-bottom: 12px; display: flex; align-items: center; gap: 8px; }
    .recent-item { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid var(--page-bg); animation: slideIn .3s ease; }
    @keyframes slideIn { from { opacity:0; transform:translateY(-8px) } to { opacity:1; transform:translateY(0) } }
    .recent-item:last-child { border-bottom: none; }
    .recent-avatar { width: 34px; height: 34px; border-radius: 50%; background: #ecfdf3; color: var(--success); display: grid; place-items: center; font-weight: 700; font-size: 12px; flex-shrink: 0; }
    .recent-name { font-weight: 600; font-size: 13.5px; }
    .recent-time { font-size: 11px; color: var(--text-light); margin-top: 1px; }
    .recent-badge { margin-left: auto; }

    .counter-bar { display: flex; align-items: center; gap: 16px; background: var(--page-bg); border: 1px solid var(--border); border-radius: 10px; padding: 12px 16px; margin-bottom: 20px; }
    .counter-item { text-align: center; flex: 1; }
    .counter-val { font-size: 22px; font-weight: 700; color: var(--text); }
    .counter-lbl { font-size: 11px; color: var(--text-light); text-transform: uppercase; letter-spacing: .5px; }
    .counter-divider { width: 1px; height: 36px; background: var(--border); }

    @media (max-width: 520px) {
        .guest-meta-grid { grid-template-columns: 1fr 1fr; }
        .scanner-event-info { flex-direction: column; align-items: flex-start; }
        .manual-input-group { flex-direction: column; }
        .scan-actions .spacer { display: none; }
    }
</style>
@endpush

@section('content')
<div class="scanner-container">

    {{-- Event Info Banner --}}
    <div class="scanner-event-info">
        <div>
            <h2>{{ $event->name }}</h2>
            <p><i class="fa-solid fa-calendar"></i> {{ $event->starts_at->format('d M Y, H:i') }}
                @if($event->venue_name) · <i class="fa-solid fa-location-dot"></i> {{ $event->venue_name }} @endif
            </p>
        </div>
        <div class="scanner-live-badge">Scanner Aktif</div>
    </div>

    @if($scannerNotice)
    <div style="background:var(--warning-bg);border:1px solid var(--warning);border-radius:10px;padding:12px 14px;font-size:13px;margin-bottom:16px;display:flex;gap:10px;align-items:flex-start;">
        <i class="fa-solid fa-circle-exclamation" style="color:var(--warning);margin-top:2px;"></i>
        <span>{{ $scannerNotice }}</span>
    </div>
    @endif

    {{-- Counter bar --}}
    <div class="counter-bar">
        <div class="counter-item">
            <div class="counter-val" id="cntTotal">{{ $stats['total'] }}</div>
            <div class="counter-lbl">Total Tamu</div>
        </div>
        <div class="counter-divider"></div>
        <div class="counter-item">
            <div class="counter-val" id="cntCheckedIn" style="color:var(--success);">{{ $stats['checked_in'] }}</div>
            <div class="counter-lbl">Check-in</div>
        </div>
        <div class="counter-divider"></div>
        <div class="counter-item">
            <div class="counter-val" id="cntRemaining" style="color:#d97706;">{{ $stats['remaining'] }}</div>
            <div class="counter-lbl">Belum</div>
        </div>
        <div class="counter-divider"></div>
        <div class="counter-item">
            <div class="counter-val" id="cntPct" style="color:var(--primary);">{{ $stats['percent'] }}%</div>
            <div class="counter-lbl">% Hadir</div>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="scanner-tabs" role="tablist">
        <button type="button" class="scanner-tab active" onclick="switchTab('camera', this)" role="tab">
            <i class="fa-solid fa-camera"></i> Kamera
        </button>
        <button type="button" class="scanner-tab" onclick="switchTab('manual', this)" role="tab">
            <i class="fa-solid fa-keyboard"></i> Manual
        </button>
    </div>

    {{-- Shared result panel (camera & manual) --}}
    <div id="scanPanel" aria-live="polite"></div>

    {{-- Camera Tab --}}
    <div id="tab-camera" class="tab-content active">
        <div class="card">
            <div id="reader" style="width:100%;"></div>
            <div class="camera-toolbar">
                <button type="button" id="startBtn" class="btn btn-primary" onclick="startCamera()">
                    <i class="fa-solid fa-play"></i> Mulai Kamera
                </button>
                <button type="button" id="stopBtn" class="btn btn-secondary hidden" onclick="stopCamera()">
                    <i class="fa-solid fa-stop"></i> Hentikan
                </button>
                <select id="cameraSelect" class="hidden" data-select2="off" data-select2-width="260px" onchange="restartCamera()" aria-label="Pilih kamera"></select>
            </div>
            <div id="cameraStatus" class="camera-status">
                Tekan “Mulai Kamera” lalu arahkan kamera ke QR code tamu.
            </div>
        </div>
    </div>

    {{-- Manual Tab --}}
    <div id="tab-manual" class="tab-content">
        <div class="card">
            <p style="color:var(--text-muted);font-size:13px;margin-bottom:14px;">
                Masukkan token QR secara manual, tempel URL undangan, atau pilih gambar QR dari galeri.
            </p>
            <div class="manual-wrap">
                <div class="manual-input-group">
                    <input type="text" id="manualToken" placeholder="Token atau URL undangan..." autocomplete="off"
                        onkeydown="if(event.key==='Enter'){ event.preventDefault(); processManual(); }">
                    <button type="button" class="btn btn-primary" onclick="processManual()">
                        <i class="fa-solid fa-magnifying-glass"></i> Validasi
                    </button>
                </div>
                <div class="manual-extra">
                    <label class="file-label">
                        <i class="fa-solid fa-image"></i> Scan dari Gambar
                        <input type="file" accept="image/*" onchange="scanImageFile(this)">
                    </label>
                </div>
            </div>
            <div id="fileReader" style="position:absolute;left:-9999px;top:0;"></div>
        </div>
    </div>

    {{-- Recent Check-ins --}}
    <div class="card" style="margin-top:20px;">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-list-check" style="color:var(--primary);margin-right:8px;"></i>Check-in Terbaru</span>
            <button type="button" class="btn btn-secondary btn-sm" onclick="clearRecent()">
                <i class="fa-solid fa-broom"></i> Bersihkan
            </button>
        </div>
        <div id="recentList"></div>
    </div>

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

const state = {
    total: {{ $stats['total'] }},
    checkedIn: {{ $stats['checked_in'] }},
    pendingToken: null,
    pendingGuest: null,
    busy: false,
};

let html5QrCode = null;
let cameraRunning = false;
let lastScanAt = 0;
let resultSeq = 0;
let recentItems = @json($recentCheckIns);

const esc = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'
}[char]));

const panel = () => document.getElementById('scanPanel');

// ===== STATS =====
function updateCounter(stats) {
    if (!stats) return;
    state.total = Number(stats.total) || 0;
    state.checkedIn = Number(stats.checked_in) || 0;
    document.getElementById('cntTotal').textContent = state.total;
    document.getElementById('cntCheckedIn').textContent = state.checkedIn;
    document.getElementById('cntRemaining').textContent = Math.max(0, state.total - state.checkedIn);
    document.getElementById('cntPct').textContent = (Number(stats.percent) || 0) + '%';
}

// ===== TABS =====
function switchTab(tab, button) {
    document.querySelectorAll('.tab-content').forEach((el) => el.classList.remove('active'));
    document.querySelectorAll('.scanner-tab').forEach((el) => el.classList.remove('active'));
    document.getElementById('tab-' + tab).classList.add('active');
    if (button) button.classList.add('active');
    if (tab !== 'camera') stopCamera();
}

// ===== CAMERA =====
async function startCamera() {
    if (!window.Html5Qrcode) {
        setCameraStatus('Library scanner gagal dimuat. Gunakan input manual.', true);
        return;
    }

    if (!window.isSecureContext) {
        setCameraStatus('Kamera hanya bisa diakses melalui HTTPS atau localhost. Gunakan input manual.', true);
        return;
    }

    // Stop camera yang sebelumnya jika masih running
    if (cameraRunning) {
        await stopCamera();
    }

    if (cameraRunning) return;

    setCameraStatus('Meminta izin kamera...');
    document.getElementById('startBtn').classList.add('hidden');
    document.getElementById('stopBtn').classList.remove('hidden');

    try {
        // Pastikan element reader ada
        const readerElement = document.getElementById('reader');
        if (!readerElement) {
            throw new Error('Element reader tidak ditemukan.');
        }

        const cameras = await Html5Qrcode.getCameras();
        if (!cameras || cameras.length === 0) {
            throw new Error('Tidak ada kamera yang terdeteksi.');
        }

        const select = document.getElementById('cameraSelect');
        if (window.jQuery && jQuery(select).hasClass('select2-hidden-accessible')) {
            jQuery(select).select2('destroy');
        }
        select.innerHTML = cameras
            .map((camera, index) => `<option value="${esc(camera.id)}">${esc(camera.label || 'Kamera ' + (index + 1))}</option>`)
            .join('');
        select.classList.toggle('hidden', cameras.length < 2);

        // Prefer the rear camera on phones.
        const rear = cameras.find((camera) => /back|rear|environment|belakang/i.test(camera.label || ''));
        if (rear) select.value = rear.id;

        if (cameras.length >= 2 && window.initSelect2) {
            window.initSelect2(select);
        }

        await startWithCamera(select.value || cameras[0].id);
        setCameraStatus('Kamera aktif. Arahkan ke QR code tamu.');
    } catch (error) {
        // Log error untuk debugging
        console.error('Camera error:', error);
        await stopCamera();
        // Memberi jeda sebelum coba lagi
        setTimeout(async () => {
            try {
                // Coba mulai kamera lagi dengan kamera default
                const cameras = await Html5Qrcode.getCameras();
                if (cameras && cameras.length > 0) {
                    await startWithCamera(cameras[0].id);
                    setCameraStatus('Kamera aktif (disaikkan kembali). Arahkan ke QR code tamu.');
                } else {
                    setCameraStatus('Kamera tidak bisa diakses: Tidak ada kamera terdeteksi. Gunakan input manual.', true);
                }
            } catch (retryError) {
                setCameraStatus('Kamera tidak bisa diakses: ' + (retryError?.message || retryError) + '. Gunakan input manual.', true);
            }
        }, 1000);
    }
}

async function startWithCamera(cameraId) {
    html5QrCode = new Html5Qrcode('reader', {
        formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
        verbose: false,
    });

    await html5QrCode.start(
        { deviceId: { exact: cameraId } },
        {
            fps: 10,
            qrbox: (width, height) => {
                const size = Math.floor(Math.min(width, height) * 0.7);
                return { width: size, height: size };
            },
            aspectRatio: 1.0,
        },
        (decodedText) => onDecoded(decodedText),
        () => {}
    );

    cameraRunning = true;
    document.getElementById('startBtn').classList.add('hidden');
    document.getElementById('stopBtn').classList.remove('hidden');
}

async function stopCamera() {
    if (html5QrCode) {
        const instance = html5QrCode;
        html5QrCode = null;
        cameraRunning = false;
        try {
            if (instance.isScanning) await instance.stop();
            instance.clear();
        } catch (error) {
            // Camera may already be stopped — nothing to do.
        }
    }
    cameraRunning = false;
    document.getElementById('startBtn').classList.remove('hidden');
    document.getElementById('stopBtn').classList.add('hidden');
}

async function restartCamera() {
    const select = document.getElementById('cameraSelect');
    if (!cameraRunning || !select.value) return;
    await stopCamera();
    try {
        await startWithCamera(select.value);
        setCameraStatus('Kamera aktif. Arahkan ke QR code tamu.');
    } catch (error) {
        setCameraStatus('Gagal mengganti kamera: ' + (error?.message || error), true);
    }
}

function setCameraStatus(message, isError = false) {
    const el = document.getElementById('cameraStatus');
    el.textContent = message;
    el.classList.toggle('error', isError);
}

function onDecoded(text) {
    // Ignore repeated frames while a result is waiting for confirmation.
    if (state.pendingToken || state.busy) return;
    if (Date.now() - lastScanAt < 2000) return;
    lastScanAt = Date.now();
    validateToken(text);
}

// ===== MANUAL =====
function processManual() {
    const input = document.getElementById('manualToken');
    const token = input.value.trim();
    if (!token) {
        renderError('Token kosong. Masukkan token atau URL undangan terlebih dahulu.');
        return;
    }
    validateToken(token);
    input.value = '';
}

async function scanImageFile(input) {
    const file = input.files && input.files[0];
    if (!file) return;

    if (!window.Html5Qrcode) {
        renderError('Library scanner gagal dimuat. Masukkan token secara manual.');
        input.value = '';
        return;
    }

    const fileScanner = new Html5Qrcode('fileReader', { verbose: false });
    try {
        const text = await fileScanner.scanFile(file, false);
        await fileScanner.clear();
        validateToken(text);
    } catch (error) {
        try { await fileScanner.clear(); } catch (e) {}
        renderError('QR code tidak terbaca dari gambar tersebut. Coba gambar yang lebih jelas.');
    } finally {
        input.value = '';
    }
}

// ===== VALIDATION =====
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
            state.pendingToken = null;
            renderAlready(data.guest);
        } else if (data.state === 'event_not_started') {
            state.pendingToken = null;
            renderTimingError('event_not_started', data.message);
        } else if (data.state === 'event_ended') {
            state.pendingToken = null;
            renderTimingError('event_ended', data.message);
        } else {
            state.pendingToken = null;
            renderError(data.message || 'QR code tidak valid.');
        }
    } catch (error) {
        state.pendingToken = null;
        renderError('Gagal menghubungi server. Periksa koneksi lalu coba lagi.');
    } finally {
        state.busy = false;
    }
}

async function confirmCheckIn() {
    if (!state.pendingToken || state.busy) return;

    const input = document.getElementById('attendeeInput');
    const attendees = Number(input ? input.value : 0);
    const quota = Number(state.pendingGuest?.quota || 1);

    if (!Number.isInteger(attendees) || attendees < 1) {
        showInlineError('Jumlah hadir minimal 1 orang.');
        return;
    }
    if (attendees > quota) {
        showInlineError('Jumlah hadir tidak boleh melebihi kuota (' + quota + ' orang).');
        return;
    }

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
            state.pendingToken = null;
            state.pendingGuest = null;
            renderSuccess(data.guest, attendees);
        } else if (data.state === 'already_checked_in') {
            state.pendingToken = null;
            renderAlready(data.guest);
        } else if (data.state === 'event_not_started') {
            state.pendingToken = null;
            renderTimingError('event_not_started', data.message);
        } else if (data.state === 'event_ended') {
            state.pendingToken = null;
            renderTimingError('event_ended', data.message);
        } else {
            showInlineError(firstError(data) || 'Check-in gagal. Coba lagi.');
        }
    } catch (error) {
        showInlineError('Gagal menghubungi server. Periksa koneksi lalu coba lagi.');
    } finally {
        state.busy = false;
        setConfirmBusy(false);
    }
}

function cancelPending() {
    state.pendingToken = null;
    state.pendingGuest = null;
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
                <div>
                    <div class="scan-card-title">Memvalidasi QR code...</div>
                    <div class="scan-card-sub">Mohon tunggu sebentar.</div>
                </div>
            </div>
        </div>`;
}

function renderConfirmCard(guest, scanState) {
    const isPendingRsvp = scanState === 'pending_rsvp';
    const isDeclined = guest.rsvp_status === 'declined';
    const rsvpLabel = guest.rsvp_status === 'attending' ? 'Attending' : (isDeclined ? 'Declined' : 'Pending');
    const rsvpSub = isDeclined
        ? 'QR valid, tetapi tamu menyatakan tidak hadir (RSVP declined).'
        : (isPendingRsvp ? 'QR valid, namun tamu belum mengonfirmasi RSVP.' : 'QR valid. Periksa data lalu konfirmasi check-in.');
    const rsvpNote = isDeclined
        ? '<div class="scan-note"><i class="fa-solid fa-circle-info"></i> Tamu menyatakan tidak hadir. Konfirmasi hanya jika tamu benar-benar datang.</div>'
        : (isPendingRsvp ? '<div class="scan-note"><i class="fa-solid fa-circle-info"></i> Tamu belum RSVP. Pastikan tamu memang diundang sebelum melanjutkan.</div>' : '');

    resultSeq++;
    const staffPicker = STAFF_OPTIONS.length
        ? `<div style="margin-top:12px;display:flex;align-items:center;gap:8px;">
                <label for="staffIdSelect" style="font-size:13px;color:var(--text-muted);white-space:nowrap;">Petugas pencatat</label>
                <select id="staffIdSelect" style="flex:1;max-width:260px;height:36px;border:1px solid var(--border);border-radius:8px;padding:0 10px;font-size:13.5px;background:var(--white);color:var(--text);">
                    <option value="">Tanpa pencatat</option>
                    ${STAFF_OPTIONS.map((o) => '<option value="' + o.id + '">' + esc(o.label) + '</option>').join('')}
                </select>
            </div>`
        : '';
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
                <div class="guest-meta-item"><small>Kategori</small><b>${esc(guest.category || '-')}</b></div>
                <div class="guest-meta-item"><small>Kuota</small><b>${esc(guest.quota)} orang</b></div>
                <div class="guest-meta-item"><small>RSVP</small><b>${esc(rsvpLabel)}</b></div>
            </div>
            ${staffPicker}
            <div class="scan-actions">
                <label for="attendeeInput">Jumlah hadir</label>
                <input type="number" id="attendeeInput" min="1" max="${esc(guest.quota)}" value="${esc(guest.quota)}" inputmode="numeric">
                <span style="font-size:12.5px;color:var(--text-muted);">dari kuota ${esc(guest.quota)} orang</span>
                <span class="spacer"></span>
                <button type="button" class="btn btn-secondary btn-sm" onclick="cancelPending()">Batal</button>
                <button type="button" class="btn btn-success btn-sm" id="confirmBtn" onclick="confirmCheckIn()">
                    <i class="fa-solid fa-check"></i> Konfirmasi Check-in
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
                    <div class="scan-card-title">Check-in berhasil!</div>
                    <div class="scan-card-sub">${esc(guest.name)} · ${esc(attendees)} orang · ${esc(guest.category || '-')}</div>
                </div>
            </div>
        </div>`;
    setTimeout(() => {
        if (seq === resultSeq) panel().innerHTML = '';
    }, 6000);
}

function renderAlready(guest) {
    const when = guest && guest.checked_in_at ? formatDateTime(guest.checked_in_at) : null;
    const people = guest && guest.attendees_checked ? guest.attendees_checked + ' orang' : null;

    resultSeq++;
    panel().innerHTML = `
        <div class="scan-card warning">
            <div class="scan-card-head">
                <i class="fa-solid fa-triangle-exclamation scan-card-icon"></i>
                <div>
                    <div class="scan-card-title">Sudah check-in</div>
                    <div class="scan-card-sub">
                        ${esc(guest?.name || 'Tamu')} sudah tercatat check-in
                        ${when ? 'pada ' + esc(when) : 'sebelumnya'}${people ? ' (' + esc(people) + ')' : ''}.
                    </div>
                </div>
            </div>
        </div>`;
}

function renderTimingError(type, message) {
    const isNotStarted = type === 'event_not_started';
    const icon = isNotStarted ? 'fa-clock' : 'fa-calendar-xmark';
    const title = isNotStarted ? 'Acara Belum Dimulai' : 'Acara Sudah Berakhir';
    resultSeq++;
    panel().innerHTML = `
        <div class="scan-card warning">
            <div class="scan-card-head">
                <i class="fa-solid ${esc(icon)} scan-card-icon"></i>
                <div>
                    <div class="scan-card-title">${esc(title)}</div>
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
                    <div class="scan-card-title">QR tidak valid</div>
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
    btn.innerHTML = busy
        ? '<i class="fa-solid fa-spinner fa-spin"></i> Memproses...'
        : '<i class="fa-solid fa-check"></i> Konfirmasi Check-in';
}

// ===== RECENT CHECK-INS =====
function addRecent(guest, attendees) {
    recentItems.unshift({
        name: guest.name,
        category: guest.category,
        attendees: attendees,
        checked_in: new Date().toISOString(),
    });
    if (recentItems.length > 20) recentItems.pop();
    renderRecent();
}

function renderRecent() {
    const container = document.getElementById('recentList');
    if (!recentItems.length) {
        container.innerHTML = '<div style="text-align:center;padding:24px;color:var(--text-light);font-size:13px;"><i class="fa-solid fa-qrcode" style="font-size:24px;display:block;margin-bottom:8px;color:var(--border);"></i>Belum ada check-in sesi ini</div>';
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

function clearRecent() {
    recentItems = [];
    renderRecent();
}

// ===== HELPERS =====
async function postJson(url, payload) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': CSRF,
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(payload),
    });

    let data = {};
    try { data = await response.json(); } catch (error) { data = {}; }

    return { ok: response.ok, status: response.status, data };
}

function firstError(data) {
    if (!data) return '';
    if (data.errors) {
        const values = Object.values(data.errors).flat();
        if (values.length) return values[0];
    }
    return data.message || '';
}

function formatDateTime(value) {
    if (!value) return '-';
    const date = new Date(value);
    if (Number.isNaN(date.getTime())) return '-';
    return date.toLocaleString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric',
        hour: '2-digit', minute: '2-digit',
    });
}

renderRecent();

// Clean up on page leave
window.addEventListener('beforeunload', () => {
    if (html5QrCode) {
        try { html5QrCode.stop(); } catch (error) {}
    }
});
</script>
@endpush
