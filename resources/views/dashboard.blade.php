@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-calendar-days"></i></div>
        <div class="stat-value">{{ $stats['total_events'] }}</div>
        <div class="stat-label">Total Event</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
        <div class="stat-value">{{ $stats['total_guests'] }}</div>
        <div class="stat-label">Total Tamu</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
        <div class="stat-value">{{ $stats['checked_in'] }}</div>
        <div class="stat-label">Sudah Check-in</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-clock"></i></div>
        <div class="stat-value">{{ $stats['not_checked_in'] }}</div>
        <div class="stat-label">Belum Check-in</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-calendar-days" style="color:var(--primary);margin-right:8px;"></i>Event Terbaru</span>
        <a href="{{ route('events.index') }}" class="btn btn-secondary btn-sm">Lihat Semua</a>
    </div>

    @if($recentEvents->isEmpty())
        <div class="empty-state">
            <i class="fa-solid fa-calendar-plus"></i>
            <h3>Belum ada event</h3>
            @can('create', App\Models\Event::class)
                <p>Mulai dengan membuat event pertama Anda</p>
                <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm" style="margin-top:8px;">
                    <i class="fa-solid fa-plus"></i> Buat Event
                </a>
            @else
                <p>Pembuatan event dilakukan oleh admin. Hubungi admin untuk mengajukan event baru.</p>
            @endcan
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Nama Event</th>
                        <th>Tanggal</th>
                        <th>Total Tamu</th>
                        <th>Check-in</th>
                        <th>Progress</th>
                        <th>Paket &amp; Akses</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentEvents as $event)
                    <tr>
                        <td>
                            <strong>{{ $event->name }}</strong>
                            <br><small class="text-muted">{{ $event->category }}</small>
                        </td>
                        <td>
                            <small>{{ $event->starts_at->format('d M Y') }}</small>
                        </td>
                        <td><strong>{{ $event->guests_count }}</strong></td>
                        <td>
                            <span class="badge badge-green">{{ $event->checked_in_count }}</span>
                            /
                            <span class="text-muted">{{ $event->guests_count }}</span>
                        </td>
                        <td style="min-width:100px;">
                            @php $pct = $event->guests_count > 0 ? round(($event->checked_in_count / $event->guests_count) * 100) : 0 @endphp
                            <div class="progress-bar">
                                <div class="progress-fill green" style="width:{{ $pct }}%"></div>
                            </div>
                            <small class="text-muted">{{ $pct }}%</small>
                        </td>
                        <td style="min-width:150px;">
                            @php $inv = $usageBatch['per_event'][$event->id]['invitations'] ?? null; @endphp
                            <span class="badge badge-blue">{{ $event->entitlement?->plan_name ?? 'Tanpa paket' }}</span>
                            @include('partials.entitlement-status-badge', ['entitlement' => $event->entitlement, 'dense' => true])
                            @if($inv)
                                <small class="text-muted" style="display:block;margin-top:4px;">
                                    {{ number_format($inv['used']) }}{{ $inv['limit'] !== null ? ' / ' . number_format($inv['limit']) : '' }} undangan
                                </small>
                            @endif
                        </td>
                        <td>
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
                        </td>
                        <td>
                            <a href="{{ route('events.show', $event) }}" class="btn btn-secondary btn-xs">
                                <i class="fa-solid fa-eye"></i> Detail
                            </a>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
