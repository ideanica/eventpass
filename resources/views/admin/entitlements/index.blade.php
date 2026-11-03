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
    <a href="{{ route('admin.entitlements.assign.form') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus"></i> Alokasi Paket Baru
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-clipboard-list" style="color:var(--primary);margin-right:8px;"></i>Alokasi Paket ({{ $entitlements->total() }})</span>
        <form method="GET" action="{{ route('admin.entitlements.index') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <input type="hidden" name="mode" value="{{ $mode }}">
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
        </form>
    </div>

    @if($entitlements->isEmpty())
        <div class="empty-state">
            <i class="fa-solid fa-cube"></i>
            <h3>Tidak ada alokasi paket</h3>
            <p>{{ $mode === 'live' ? 'Belum ada alokasi paket aktif — alokasikan lewat tombol Alokasi Paket Baru atau halaman Kelola Event.' : 'Belum ada riwayat alokasi paket.' }}</p>
        </div>
    @else
        <div class="table-wrap">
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
                        <td><strong>{{ $ent->event?->name ?? '— (event dihapus)' }}</strong></td>
                        <td style="font-size:13px;">{{ $ent->organizer?->memberName() ?? '—' }}</td>
                        <td><span class="badge badge-blue">{{ $ent->plan_name }}</span></td>
                        <td><span class="badge {{ $ent->statusBadge() }}">{{ $ent->statusLabel() }}</span></td>
                        <td style="font-size:12px;">{{ $ent->activated_at ? $ent->activated_at->translatedFormat('d M Y') : '—' }}</td>
                        <td style="font-size:12px;">{{ $ent->expires_at ? $ent->expires_at->translatedFormat('d M Y') : 'Permanen' }}</td>
                        <td style="font-size:12px;">
                            @if($ent->isPerpetual())
                                <span class="text-muted">∞</span>
                            @elseif($ent->daysRemaining() === 0)
                                <span style="color:var(--danger);font-weight:600;">habis</span>
                            @else
                                {{ $ent->daysRemaining() }} hari
                            @endif
                        </td>
                        <td style="text-align:right;">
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
