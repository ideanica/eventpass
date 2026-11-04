@extends('layouts.app')

@section('title', 'Kelola Event')
@section('page-title', 'Kelola Event')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Kelola Event</span>
</nav>
@endsection

@section('topbar-actions')
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a href="{{ route('admin.entitlements.index') }}" class="btn btn-secondary btn-sm" title="Alokasi Paket">
            <i class="fa-solid fa-clipboard-list"></i> Alokasi Paket
        </a>
        <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm" title="Buat Event Baru">
            <i class="fa-solid fa-plus"></i> Buat Event Baru
        </a>
    </div>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-calendar-days" style="color:var(--primary);margin-right:8px;"></i>Semua Event ({{ $events->total() }})</span>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            {{-- Desktop: filter inline --}}
            <form id="filterFormDesktop" method="GET" action="{{ route('admin.events.index') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <div id="filterDesktopFields" style="display:flex;gap:8px;flex-wrap:wrap;">
                    <select name="organizer_id" onchange="this.form.submit()" data-select2-class="filter-sm" data-select2-width="200px">
                        <option value="">Semua organizer</option>
                        @foreach($organizers as $o)
                        <option value="{{ $o->id }}" {{ request('organizer_id') == $o->id ? 'selected' : '' }}>{{ $o->memberName() }}</option>
                        @endforeach
                    </select>
                    <select name="status" onchange="this.form.submit()" data-select2-class="filter-sm" data-select2-width="160px">
                        <option value="">Semua status</option>
                        @foreach(['draft','upcoming','ongoing','completed','archived'] as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                    @if(request()->hasAny(['organizer_id', 'status']))
                        <a href="{{ route('admin.events.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                    @endif
                </div>
            </form>
            {{-- Mobile: single filter button --}}
            <button type="button" class="btn btn-secondary btn-sm" id="evtFilterToggle" onclick="toggleEvtFilter()" style="display:none;">
                <i class="fa-solid fa-sliders"></i> Filter
                @if(request()->hasAny(['organizer_id','status']))<span class="badge badge-blue" style="font-size:10px;padding:2px 6px;margin-left:2px;">aktif</span>@endif
            </button>
        </div>
    </div>
    {{-- Mobile filter panel --}}
    <div id="evtFilterPanel" style="display:none;padding:12px 16px;border-bottom:1px solid var(--border);background:var(--page-bg);">
        <form method="GET" action="{{ route('admin.events.index') }}">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                <div>
                    <div style="font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:5px;">Organizer</div>
                    <select name="organizer_id" class="form-control" style="height:36px;font-size:13px;">
                        <option value="">Semua</option>
                        @foreach($organizers as $o)
                        <option value="{{ $o->id }}" {{ request('organizer_id') == $o->id ? 'selected' : '' }}>{{ $o->memberName() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:5px;">Status</div>
                    <select name="status" class="form-control" style="height:36px;font-size:13px;">
                        <option value="">Semua</option>
                        @foreach(['draft','upcoming','ongoing','completed','archived'] as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div style="display:flex;gap:6px;justify-content:flex-end;">
                <a href="{{ route('admin.events.index') }}" class="btn btn-secondary btn-xs"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                <button type="submit" class="btn btn-primary btn-xs"><i class="fa-solid fa-check"></i> Terapkan</button>
            </div>
        </form>
    </div>

    @if($events->isEmpty())
        <div class="empty-state">
            <i class="fa-solid fa-calendar-plus"></i>
            @if(request()->hasAny(['organizer_id', 'status']))
                <h3>Tidak ada event yang cocok</h3>
                <p>Ubah filter atau reset untuk melihat semua event.</p>
            @else
                <h3>Tidak ada event</h3>
                <p>Buat event untuk member lewat tombol Buat Event Baru di kanan atas.</p>
            @endif
        </div>
    @else
        <div class="table-wrap stack">
            <table>
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Organizer</th>
                        <th>Mulai</th>
                        <th>Status</th>
                        <th>Paket &amp; Akses</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($events as $ev)
                    <tr>
                        <td data-label="Event">
                            <strong>{{ $ev->name }}</strong>
                            <div class="text-muted" style="font-size:11.5px;">{{ $ev->category }}{{ $ev->venue_name ? ' · '.$ev->venue_name : '' }}</div>
                        </td>
                        <td style="font-size:13px;" data-label="Organizer">{{ $ev->organizer?->memberName() ?? '—' }}</td>
                        <td style="font-size:12.5px;" data-label="Mulai">{{ $ev->starts_at->translatedFormat('d M Y H.i') }}</td>
                        <td data-label="Status"><span class="badge {{ match($ev->status) { 'upcoming' => 'badge-blue', 'ongoing' => 'badge-green', 'completed', 'archived' => 'badge-gray', default => 'badge-orange' } }}">{{ match($ev->status) { 'draft' => 'Draft', 'upcoming' => 'Akan Datang', 'ongoing' => 'Berlangsung', 'completed' => 'Selesai', 'archived' => 'Diarsipkan', default => ucfirst($ev->status) } }}</span></td>
                        <td data-label="Paket &amp; Akses">
                            @if($ev->entitlement)
                                <span class="badge badge-blue">{{ $ev->entitlement->plan_name }}</span>
                                @include('partials.entitlement-status-badge', ['entitlement' => $ev->entitlement, 'dense' => true])
                            @else
                                <a href="{{ route('admin.entitlements.assign.form') }}?event_id={{ $ev->id }}" class="badge badge-orange" style="text-decoration:none;">Belum ada paket — alokasikan</a>
                            @endif
                        </td>
                        <td style="text-align:right;white-space:nowrap;" data-label="Aksi">
                            <a href="{{ route('admin.events.edit', $ev) }}" class="btn btn-secondary btn-xs" title="Edit informasi"><i class="fa-solid fa-pen"></i></a>
                            <button type="button" class="btn btn-danger btn-xs" title="Hapus event"
                                onclick="openDeleteModal({{ $ev->id }}, '{{ addslashes($ev->name) }}')">
                                <i class="fa-solid fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="padding:16px;">{{ $events->links() }}</div>
    @endif
</div>

{{-- DELETE MODAL (konfirmasi ketik nama) --}}
<div class="modal-backdrop hidden" id="deleteEventModal">
    <div class="modal" style="max-width:460px;">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-triangle-exclamation" style="color:var(--danger);margin-right:8px;"></i>Hapus Event Permanen</span>
            <button class="modal-close" onclick="closeModal('deleteEventModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="deleteEventForm" method="POST">
            @csrf
            @method('DELETE')
            <div class="form-grid" style="padding:0 20px;">
                <div class="locked-note" style="margin-bottom:12px;">
                    Menghapus event akan ikut menghapus <strong>seluruh tamu, QR, RSVP, check-in, staf, dan riwayat alokasi paket</strong> event ini. Tindakan ini tidak dapat dibatalkan.
                </div>
                <div class="form-group">
                    <label class="form-label">Ketik persis nama event: <b id="deleteEventName"></b></label>
                    <input type="text" name="confirm_name" class="form-control" autocomplete="off" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteEventModal')">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="fa-solid fa-trash"></i> Hapus Permanen</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
// Mobile filter toggle
function toggleEvtFilter() {
    const panel = document.getElementById('evtFilterPanel');
    const btn   = document.getElementById('evtFilterToggle');
    const open  = panel.style.display === 'none' || !panel.style.display;
    panel.style.display = open ? 'block' : 'none';
    btn.querySelector('i').className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-sliders';
}
(function () {
    const mq = window.matchMedia('(max-width: 768px)');
    function apply(e) {
        document.getElementById('filterDesktopFields').style.display = e.matches ? 'none' : '';
        document.getElementById('evtFilterToggle').style.display     = e.matches ? '' : 'none';
    }
    apply(mq);
    mq.addEventListener('change', apply);
})();

function openModal(id) {
    document.getElementById(id).classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function closeModal(id) {
    document.getElementById(id).classList.add('hidden');
    document.body.style.overflow = '';
}
document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
    backdrop.addEventListener('click', function(e) {
        if (e.target === this) closeModal(this.id);
    });
});

function openDeleteModal(eventId, eventName) {
    document.getElementById('deleteEventForm').action = '/admin/events/' + eventId;
    document.getElementById('deleteEventName').textContent = eventName;
    openModal('deleteEventModal');
}
</script>
@endpush
@endsection
