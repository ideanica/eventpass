@extends('layouts.app')

@section('title', 'Events')
@section('page-title', 'Daftar Event')

@section('topbar-actions')
    @can('create', App\Models\Event::class)
        <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-plus"></i> Buat Event
        </a>
    @endcan
@endsection

@section('content')
@if($events->isEmpty())
    <div class="card">
        <div class="empty-state">
            <i class="fa-solid fa-calendar-plus"></i>
            <h3>Belum ada event</h3>
            @can('create', App\Models\Event::class)
                <p>Mulai dengan membuat event pertama Anda</p>
                <a href="{{ route('admin.events.create') }}" class="btn btn-primary" style="margin-top:8px;">
                    <i class="fa-solid fa-plus"></i> Buat Event Pertama
                </a>
            @else
                <p>Pembuatan event dilakukan oleh admin. Hubungi admin untuk mengajukan event baru.</p>
            @endcan
        </div>
    </div>
@else
    <div class="events-grid" id="eventsGrid">
        @foreach($events as $event)
        <div class="event-card">
            <div class="event-card-banner">
                <i class="fa-solid fa-calendar-star"></i>
            </div>
            <div class="event-card-body">
                <div class="flex items-center justify-between mb-4" style="margin-bottom:8px;">
                    @php
                        $badgeClass = match($event->status) {
                            'upcoming' => 'badge-blue',
                            'ongoing'  => 'badge-green',
                            'completed'=> 'badge-gray',
                            'archived' => 'badge-gray',
                            default    => 'badge-orange',
                        };
                    @endphp
                    <span class="badge {{ $badgeClass }}">{{ ucfirst($event->status) }}</span>
                    <span class="badge badge-blue">{{ $event->category }}</span>
                </div>
                <div class="event-card-title">{{ $event->name }}</div>
                <div class="event-card-meta" style="gap:14px;">
                    <span style="display:inline-flex;align-items:center;gap:6px;">
                        <i class="fa-solid fa-calendar"></i>
                        {{ $event->starts_at->format('d M Y, H:i') }}
                    </span>
                    @if($event->venue_name)
                        <span style="display:inline-flex;align-items:center;gap:6px;">
                            <i class="fa-solid fa-location-dot"></i>
                            {{ $event->venue_name }}
                        </span>
                    @endif
                </div>

                @php $inv = $usageBatch['per_event'][$event->id]['invitations'] ?? null; @endphp
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin:4px 0 8px;">
                    <span class="badge badge-blue">{{ $event->entitlement?->plan_name ?? 'Tanpa paket' }}</span>
                    @include('partials.entitlement-status-badge', ['entitlement' => $event->entitlement, 'dense' => true])
                </div>
                @if($inv)
                <div style="margin-bottom:10px;">
                    <div class="progress-bar" style="height:6px;">
                        <div class="progress-fill {{ match($inv['level']) { 'full','crit' => 'red', 'warn' => 'amber', default => '' } }}" style="width:{{ $inv['limit'] === null ? 0 : $inv['percent'] }}%;"></div>
                    </div>
                    <small class="text-muted">
                        {{ number_format($inv['used']) }}
                        @if($inv['limit'] !== null) / {{ number_format($inv['limit']) }} undangan @else · undangan (tanpa batas) @endif
                    </small>
                </div>
                @endif

                <div class="event-card-stats">
                    <div class="event-card-stat">
                        <div class="val">{{ $event->guests_count }}</div>
                        <div class="lbl">Tamu</div>
                    </div>
                    <div class="event-card-stat">
                        <div class="val" style="color:#16a34a;">{{ $event->checked_in_count }}</div>
                        <div class="lbl">Check-in</div>
                    </div>
                    <div class="event-card-stat">
                        @php $pct = $event->guests_count > 0 ? round(($event->checked_in_count / $event->guests_count) * 100) : 0 @endphp
                        <div class="val" style="color:#3c50e0;">{{ $pct }}%</div>
                        <div class="lbl">Hadir</div>
                    </div>
                </div>

                <div class="event-card-actions">
                    <a href="{{ route('events.show', $event) }}" class="btn btn-primary btn-sm" style="flex:1;justify-content:center;">
                        <i class="fa-solid fa-users"></i> Kelola Tamu
                    </a>
                    @if($event->entitlement?->hasFeature('qr_scanner'))
                        <a href="{{ route('events.scanner', $event) }}" class="btn btn-success btn-sm">
                            <i class="fa-solid fa-qrcode"></i>
                        </a>
                    @else
                        <span class="btn btn-success btn-sm" style="opacity:.5;cursor:not-allowed;" title="Fitur Scanner QR tidak termasuk paket event ini.">
                            <i class="fa-solid fa-qrcode"></i>
                        </span>
                    @endif
                    <a href="{{ route('events.edit', $event) }}" class="btn btn-secondary btn-sm">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                </div>
            </div>
        </div>
        @endforeach
    </div>
@endif
@endsection
