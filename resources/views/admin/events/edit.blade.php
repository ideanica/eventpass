@extends('layouts.app')

@section('title', 'Edit Event (Admin)')
@section('page-title', 'Edit Event — '.$event->name)

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('admin.events.index') }}">Kelola Event</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Edit: {{ $event->name }}</span>
</nav>
@endsection

@section('content')

{{-- Info alokasi paket (baca-saja; kelola lewat halaman Alokasi Paket) --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <span class="card-title"><i class="fa-solid fa-clipboard-list" style="color:var(--primary);margin-right:8px;"></i>Alokasi Paket Event Ini</span>
        @if($entitlement)
            <span class="badge badge-blue">{{ $entitlement->plan_name }}</span>
            @include('partials.entitlement-status-badge', ['entitlement' => $entitlement])
        @else
            <span class="badge badge-gray">Tanpa paket</span>
        @endif
    </div>
    <div style="padding:16px;">
        @if($entitlement)
            <div class="detail-row"><span class="detail-label">Organizer</span><span>{{ $event->organizer?->memberName() ?? '—' }}</span></div>
            <div class="detail-row"><span class="detail-label">Aktivasi</span><span>{{ $entitlement->activated_at ? $entitlement->activated_at->translatedFormat('d F Y H.i') : 'Belum aktif (pending)' }}</span></div>
            <div class="detail-row"><span class="detail-label">Kedaluwarsa</span><span>{{ $entitlement->expires_at ? $entitlement->expires_at->translatedFormat('d F Y H.i') : 'Permanen' }}</span></div>
            <div class="detail-row"><span class="detail-label">Akses pasca-event</span><span>{{ (int) ($entitlement->post_event_access_duration_days ?? 7) }} hari · tenggang {{ (int) ($entitlement->grace_period_hours ?? 0) }} jam</span></div>
            <div class="locked-note" style="margin-top:10px;">
                <i class="fa-solid fa-circle-info" style="margin-right:6px;"></i>
                Mengganti paket / aktivasi / suspend / perpanjangan dilakukan di
                <a href="{{ route('admin.entitlements.show', $entitlement) }}" style="color:var(--primary);font-weight:600;">Kelola Alokasi Paket</a>.
                Mengubah tanggal selesai di sini otomatis menghitung ulang <strong>masa akses paket</strong>.
            </div>
        @else
            <div class="locked-note">
                Event ini belum punya alokasi paket. Alokasikan paket lewat
                <a href="{{ route('admin.entitlements.assign.form') }}?event_id={{ $event->id }}" style="color:var(--primary);font-weight:600;">Alokasi Paket</a>.
            </div>
        @endif
    </div>
</div>

<form action="{{ route('admin.events.update', $event) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-pen"></i> Informasi Event</span>
        </div>
        <div style="padding:16px;">
            @include('admin.events._fields', ['event' => $event])
        </div>
    </div>

    <div style="display:flex;gap:10px;">
        <a href="{{ route('admin.events.index') }}" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan Perubahan</button>
    </div>
</form>
@endsection
