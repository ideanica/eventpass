@extends('layouts.app')

@section('title', __('app.nav.dashboard'))
@section('page-title', __('app.nav.dashboard'))

@section('content')
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-calendar-days"></i></div>
        <div class="stat-value">{{ $stats['total_events'] }}</div>
        <div class="stat-label">{{ __('app.dashboard.total_events') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-users"></i></div>
        <div class="stat-value">{{ $stats['total_guests'] }}</div>
        <div class="stat-label">{{ __('app.dashboard.total_guests') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
        <div class="stat-value">{{ $stats['checked_in'] }}</div>
        <div class="stat-label">{{ __('app.dashboard.checked_in') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-clock"></i></div>
        <div class="stat-value">{{ $stats['not_checked_in'] }}</div>
        <div class="stat-label">{{ __('app.dashboard.not_checked_in') }}</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-calendar-days" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.dashboard.recent_events') }}</span>
        <a href="{{ route('events.index') }}" class="btn btn-secondary btn-sm">{{ __('app.dashboard.see_all') }}</a>
    </div>

    @if($recentEvents->isEmpty())
        <div class="empty-state">
            <i class="fa-solid fa-calendar-plus"></i>
            <h3>{{ __('app.event.empty') }}</h3>
            @can('create', App\Models\Event::class)
                <p>{{ __('app.event.empty_start') }}</p>
                <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm" style="margin-top:8px;">
                    <i class="fa-solid fa-plus"></i> {{ __('app.dashboard.create_event') }}
                </a>
            @else
                <p>{{ __('app.dashboard.contact_admin') }}</p>
            @endcan
        </div>
    @else
        <div class="table-wrap stack">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('app.dashboard.event_name') }}</th>
                        <th>{{ __('app.dashboard.date') }}</th>
                        <th>{{ __('app.dashboard.total_guests') }}</th>
                        <th>{{ __('app.dashboard.checked_in') }}</th>
                        <th>{{ __('app.dashboard.progress') }}</th>
                        <th>{{ __('app.dashboard.plan_access') }}</th>
                        <th>{{ __('app.guest.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentEvents as $event)
                    <tr>
                        <td data-label="{{ __('app.dashboard.event_name') }}">
                            <strong>{{ $event->name }}</strong>
                            <br><small class="text-muted">{{ $event->category }}</small>
                        </td>
                        <td data-label="{{ __('app.dashboard.date') }}">
                            <small>{{ $event->starts_at->translatedFormat('d M Y') }}</small>
                        </td>
                        <td data-label="{{ __('app.dashboard.total_guests') }}"><strong>{{ $event->guests_count }}</strong></td>
                        <td data-label="{{ __('app.dashboard.checked_in') }}">
                            <span class="badge badge-green">{{ $event->checked_in_count }}</span>
                            /
                            <span class="text-muted">{{ $event->guests_count }}</span>
                        </td>
                        <td style="min-width:100px;" data-label="{{ __('app.dashboard.progress') }}">
                            @php $pct = $event->guests_count > 0 ? round(($event->checked_in_count / $event->guests_count) * 100) : 0 @endphp
                            <div class="progress-bar">
                                <div class="progress-fill green" style="width:{{ $pct }}%"></div>
                            </div>
                            <small class="text-muted">{{ $pct }}%</small>
                        </td>
                        <td style="min-width:150px;" data-label="{{ __('app.dashboard.plan_access') }}">
                            @php $inv = $usageBatch['per_event'][$event->id]['invitations'] ?? null; @endphp
                            <span class="badge badge-blue">{{ $event->entitlement?->plan_name ?? __('app.event.no_plan') }}</span>
                            @include('partials.entitlement-status-badge', ['entitlement' => $event->entitlement, 'dense' => true])
                            @if($inv)
                                <small class="text-muted" style="display:block;margin-top:4px;">
                                    {{ number_format($inv['used']) }}{{ $inv['limit'] !== null ? ' / ' . number_format($inv['limit']) : '' }} {{ __('app.dashboard.invitations') }}
                                </small>
                            @endif
                        </td>
                        <td data-label="{{ __('app.guest.status') }}">
                            @include('partials.event-status-badge', ['status' => $event->status])
                        </td>
                        <td data-label="{{ __('app.dashboard.detail') }}">
                            <a href="{{ route('events.show', $event) }}" class="btn btn-secondary btn-xs">
                                <i class="fa-solid fa-eye"></i> {{ __('app.dashboard.detail') }}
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
