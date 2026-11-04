@extends('layouts.app')

@section('title', 'Detail Plan '.$plan->name)
@section('page-title', 'Detail Plan')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('admin.plans.index') }}">Plans</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ $plan->name }}</span>
</nav>
@endsection

@section('topbar-actions')
    <a href="{{ route('admin.plans.edit', $plan) }}" class="btn btn-primary btn-sm" title="Ubah Plan">
        <i class="fa-solid fa-pen"></i> Ubah Plan
    </a>
@endsection

@section('content')
<div class="grid-2col">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-layer-group" style="color:var(--primary);margin-right:8px;"></i>Informasi Umum</span>
        </div>
        <div class="card-body">
            <div class="detail-row"><span class="detail-label">Nama</span><span>{{ $plan->name }} <span class="badge badge-gray">{{ $plan->slug }}</span></span></div>
            <div class="detail-row"><span class="detail-label">Harga</span><span>{{ $plan->priceLabel() }} @if((int)$plan->price > 0)<span style="color:var(--text-muted);font-size:12px;">/ {{ $plan->billing_type }}</span>@endif</span></div>
            <div class="detail-row">
                <span class="detail-label">Status</span>
                <span>
                    @php $stBadge = ['active' => 'badge-green', 'inactive' => 'badge-orange', 'archived' => 'badge-gray'][$plan->status] ?? 'badge-gray'; @endphp
                    <span class="badge {{ $stBadge }}">{{ ucfirst($plan->status) }}</span>
                </span>
            </div>
            <div class="detail-row"><span class="detail-label">Urutan tampil</span><span>{{ (int) $plan->display_order }}</span></div>
            @if($plan->description)
                <div class="detail-row"><span class="detail-label">Deskripsi</span><span>{{ $plan->description }}</span></div>
            @endif
            @if($plan->long_description)
                <div class="detail-row" style="align-items:flex-start;"><span class="detail-label">Deskripsi lengkap</span><span style="white-space:pre-line;">{{ $plan->long_description }}</span></div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-hourglass-half" style="color:var(--primary);margin-right:8px;"></i>Masa Berlaku</span>
        </div>
        <div class="card-body">
            <div class="detail-row"><span class="detail-label">Tipe</span><span>{{ $plan->validityLabel() }}</span></div>
            @if($plan->validity_type === 'event_grace')
                <div class="detail-row"><span class="detail-label">Akses pasca-event</span><span>{{ (int) ($plan->post_event_access_duration_days ?? 7) }} hari setelah event berakhir</span></div>
            @elseif($plan->validity_type === 'fixed_days')
                <div class="detail-row"><span class="detail-label">Durasi</span><span>{{ (int) $plan->validity_duration_days }} hari sejak aktivasi</span></div>
            @endif
            @if($plan->validity_type !== 'perpetual' && (int) $plan->grace_period_hours > 0)
                <div class="detail-row"><span class="detail-label">Grace period</span><span>{{ (int) $plan->grace_period_hours }} jam</span></div>
            @endif
            <div class="detail-row"><span class="detail-label">Boleh diperpanjang</span><span>{{ $plan->allow_extension ? 'Ya' : 'Tidak' }}</span></div>
        </div>
    </div>
</div>

<div class="grid-2col" style="margin-top:16px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-gauge-high" style="color:var(--primary);margin-right:8px;"></i>Batas Penggunaan</span>
        </div>
        <div class="card-body">
            @foreach(\App\Support\PlanLimits::KEYS as $key)
                <div class="detail-row">
                    <span class="detail-label">{{ \App\Support\PlanLimits::label($key) }}</span>
                    <span>{{ $plan->limit($key) === null ? 'Tanpa batas' : number_format($plan->limit($key)) }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-toggle-on" style="color:var(--primary);margin-right:8px;"></i>Fitur</span>
        </div>
        <div class="card-body">
            <div class="feature-grid">
                @foreach(\App\Support\PlanFeatures::KEYS as $key)
                    <div class="feature-readout {{ $plan->hasFeature($key) ? 'on' : 'off' }}">
                        <i class="fa-solid fa-{{ $plan->hasFeature($key) ? 'check' : 'xmark' }}"></i>
                        {{ \App\Support\PlanFeatures::label($key) }}
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>

<div class="card" style="margin-top:16px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-link" style="color:var(--primary);margin-right:8px;"></i>Alokasi Paket yang Menggunakan Plan Ini</span>
        <span style="font-size:12.5px;color:var(--text-muted);">{{ $plan->entitlements_count }} total</span>
    </div>
    <div class="table-wrap stack">
        <table>
            <thead>
                <tr>
                    <th>Event</th>
                    <th>Organizer</th>
                    <th>Status</th>
                    <th>Aktivasi</th>
                    <th>Kedaluwarsa</th>
                </tr>
            </thead>
            <tbody>
                @forelse($plan->entitlements as $ent)
                    <tr>
                        <td data-label="Event">{{ $ent->event->name ?? '—' }}</td>
                        <td style="color:var(--text-muted);font-size:12.5px;" data-label="Organizer">{{ $ent->organizer->name ?? '—' }}</td>
                        <td data-label="Status"><span class="badge {{ $ent->statusBadge() }}">{{ $ent->statusLabel() }}</span></td>
                        <td style="font-size:12.5px;color:var(--text-muted);" data-label="Aktivasi">{{ $ent->activated_at ? $ent->activated_at->format('d M Y H:i') : 'Belum aktif' }}</td>
                        <td style="font-size:12.5px;color:var(--text-muted);" data-label="Kedaluwarsa">{{ $ent->expires_at ? $ent->expires_at->format('d M Y H:i') : 'Permanen' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:24px;">Belum ada alokasi paket memakai plan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
