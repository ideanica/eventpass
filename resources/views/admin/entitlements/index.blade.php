@extends('layouts.app')

@section('title', 'Alokasi Paket')
@section('page-title', 'Alokasi Paket')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Alokasi Paket</span>
</nav>
@endsection

@section('topbar-actions')
    <a href="{{ route('admin.entitlements.assign.form') }}" class="btn btn-primary btn-sm" title="Alokasi Paket Baru">
        <i class="fa-solid fa-plus"></i> Alokasi Paket Baru
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-clipboard-list" style="color:var(--primary);margin-right:8px;"></i>Alokasi Paket ({{ $entitlements->total() }})</span>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            {{-- Desktop filter (inline) --}}
            <form id="entFilterFormDesktop" method="GET" action="{{ route('admin.entitlements.index') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <input type="hidden" name="mode" value="{{ $mode }}">
                <div id="entFilterDesktopFields" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                    <select name="status" onchange="this.form.submit()" data-select2-class="filter-sm" data-select2-width="170px">
                        <option value="">Semua status</option>
                        @foreach(\App\Support\EntitlementStatus::ALL as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ \App\Support\EntitlementStatus::label($s) }}</option>
                        @endforeach
                    </select>
                    <select name="plan_id" onchange="this.form.submit()" data-select2-class="filter-sm" data-select2-width="160px">
                        <option value="">Semua paket</option>
                        @foreach($plans as $p)
                        <option value="{{ $p->id }}" {{ request('plan_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                    <select name="organizer_id" onchange="this.form.submit()" data-select2-class="filter-sm" data-select2-width="180px">
                        <option value="">Semua organizer</option>
                        @foreach($organizers as $o)
                        <option value="{{ $o->id }}" {{ request('organizer_id') == $o->id ? 'selected' : '' }}>{{ $o->memberName() }}</option>
                        @endforeach
                    </select>
                    <div style="display:flex;gap:6px;">
                        <a href="{{ route('admin.entitlements.index', array_merge(request()->query(), ['mode' => 'live'])) }}"
                           class="btn btn-sm {{ $mode === 'live' ? 'btn-primary' : 'btn-secondary' }}">Live</a>
                        <a href="{{ route('admin.entitlements.index', array_merge(request()->query(), ['mode' => 'history'])) }}"
                           class="btn btn-sm {{ $mode === 'history' ? 'btn-primary' : 'btn-secondary' }}">Riwayat</a>
                    </div>
                </div>
            </form>
            {{-- Mobile filter button --}}
            <button type="button" class="btn btn-secondary btn-sm" id="entFilterToggle" onclick="toggleEntFilter()" style="display:none;">
                <i class="fa-solid fa-sliders"></i> Filter
                @if(request()->hasAny(['status','plan_id','organizer_id']))<span class="badge badge-blue" style="font-size:10px;padding:2px 6px;margin-left:2px;">aktif</span>@endif
            </button>
        </div>
    </div>
    {{-- Mobile filter panel --}}
    <div id="entFilterPanel" style="display:none;padding:12px 16px;border-bottom:1px solid var(--border);background:var(--page-bg);">
        <form method="GET" action="{{ route('admin.entitlements.index') }}">
            <input type="hidden" name="mode" value="{{ $mode }}">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px;">
                <div>
                    <div style="font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:5px;">Status</div>
                    <select name="status" class="form-control" style="height:36px;font-size:13px;">
                        <option value="">Semua</option>
                        @foreach(\App\Support\EntitlementStatus::ALL as $s)
                        <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ \App\Support\EntitlementStatus::label($s) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:5px;">Paket</div>
                    <select name="plan_id" class="form-control" style="height:36px;font-size:13px;">
                        <option value="">Semua</option>
                        @foreach($plans as $p)
                        <option value="{{ $p->id }}" {{ request('plan_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="grid-column:1/-1;">
                    <div style="font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:5px;">Organizer</div>
                    <select name="organizer_id" class="form-control" style="height:36px;font-size:13px;">
                        <option value="">Semua</option>
                        @foreach($organizers as $o)
                        <option value="{{ $o->id }}" {{ request('organizer_id') == $o->id ? 'selected' : '' }}>{{ $o->memberName() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <div style="font-size:11px;font-weight:600;color:var(--text-muted);text-transform:uppercase;margin-bottom:5px;">Mode</div>
                    <div style="display:flex;gap:6px;">
                        <a href="{{ route('admin.entitlements.index', array_merge(request()->query(), ['mode' => 'live'])) }}"
                           class="btn btn-sm {{ $mode === 'live' ? 'btn-primary' : 'btn-secondary' }}" style="flex:1;justify-content:center;">Live</a>
                        <a href="{{ route('admin.entitlements.index', array_merge(request()->query(), ['mode' => 'history'])) }}"
                           class="btn btn-sm {{ $mode === 'history' ? 'btn-primary' : 'btn-secondary' }}" style="flex:1;justify-content:center;">Riwayat</a>
                    </div>
                </div>
            </div>
            <div style="display:flex;gap:6px;justify-content:flex-end;">
                <a href="{{ route('admin.entitlements.index', ['mode' => $mode]) }}" class="btn btn-secondary btn-xs"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                <button type="submit" class="btn btn-primary btn-xs"><i class="fa-solid fa-check"></i> Terapkan</button>
            </div>
        </form>
    </div>

@push('scripts')
<script>
function toggleEntFilter() {
    const panel = document.getElementById('entFilterPanel');
    const btn   = document.getElementById('entFilterToggle');
    const open  = panel.style.display === 'none' || !panel.style.display;
    panel.style.display = open ? 'block' : 'none';
    btn.querySelector('i').className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-sliders';
}
(function () {
    const mq = window.matchMedia('(max-width: 768px)');
    function apply(e) {
        document.getElementById('entFilterDesktopFields').style.display = e.matches ? 'none' : '';
        document.getElementById('entFilterToggle').style.display        = e.matches ? '' : 'none';
    }
    apply(mq);
    mq.addEventListener('change', apply);
})();
</script>
@endpush

    @if($entitlements->isEmpty())
        <div class="empty-state">
            <i class="fa-solid fa-cube"></i>
            <h3>Tidak ada alokasi paket</h3>
            <p>{{ $mode === 'live' ? 'Belum ada alokasi paket aktif — alokasikan lewat tombol Alokasi Paket Baru atau halaman Kelola Event.' : 'Belum ada riwayat alokasi paket.' }}</p>
        </div>
    @else
        <div class="table-wrap stack">
            <table>
                <thead>
                    <tr>
                        <th>Event</th>
                        <th>Organizer</th>
                        <th>Paket</th>
                        <th>Status</th>
                        <th>Aktivasi</th>
                        <th>Kedaluwarsa</th>
                        <th>Sisa</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($entitlements as $ent)
                    <tr>
                        <td data-label="Event"><strong>{{ $ent->event?->name ?? '— (event dihapus)' }}</strong></td>
                        <td style="font-size:13px;" data-label="Organizer">{{ $ent->organizer?->memberName() ?? '—' }}</td>
                        <td data-label="Paket"><span class="badge badge-blue">{{ $ent->plan_name }}</span></td>
                        <td data-label="Status"><span class="badge {{ $ent->statusBadge() }}">{{ $ent->statusLabel() }}</span></td>
                        <td style="font-size:12px;" data-label="Aktivasi">{{ $ent->activated_at ? $ent->activated_at->translatedFormat('d M Y') : '—' }}</td>
                        <td style="font-size:12px;" data-label="Kedaluwarsa">{{ $ent->expires_at ? $ent->expires_at->translatedFormat('d M Y') : 'Permanen' }}</td>
                        <td style="font-size:12px;" data-label="Sisa">
                            @if($ent->isPerpetual())
                                <span class="text-muted">∞</span>
                            @elseif($ent->daysRemaining() === 0)
                                <span style="color:var(--danger);font-weight:600;">habis</span>
                            @else
                                {{ $ent->daysRemaining() }} hari
                            @endif
                        </td>
                        <td style="text-align:right;" data-label="Aksi">
                            <a href="{{ route('admin.entitlements.show', $ent) }}" class="btn btn-secondary btn-xs"><i class="fa-solid fa-sliders"></i> Kelola</a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="padding:16px;">{{ $entitlements->appends(request()->query())->links() }}</div>
    @endif
</div>
@endsection
