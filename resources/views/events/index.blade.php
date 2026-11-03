@extends('layouts.app')

@section('title', __('app.event.list'))
@section('page-title', __('app.event.list'))

@section('topbar-actions')
    @can('create', App\Models\Event::class)
        <a href="{{ route('admin.events.create') }}" class="btn btn-primary btn-sm" title="{{ __('app.event.add') }}">
            <i class="fa-solid fa-plus"></i> {{ __('app.event.add') }}
        </a>
    @endcan
@endsection

@push('styles')
<style>
/* ===== EVENT CARD — redesigned ===== */
.event-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    overflow: hidden;
    box-shadow: var(--shadow);
    transition: box-shadow .2s, transform .15s;
    display: flex;
    flex-direction: column;
}
.event-card:hover { box-shadow: var(--shadow-md); transform: translateY(-1px); }

/* Accent strip — warna sesuai status */
.event-card-strip { height: 4px; }
.event-card-strip.strip-upcoming  { background: var(--primary); }
.event-card-strip.strip-ongoing   { background: var(--success); }
.event-card-strip.strip-completed { background: var(--text-light); }
.event-card-strip.strip-archived  { background: var(--text-light); }
.event-card-strip.strip-draft     { background: var(--warning); }

.event-card-body { padding: 16px; flex: 1; display: flex; flex-direction: column; gap: 12px; }

/* Top row: status badge + category badge */
.event-card-tags { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }

/* Title */
.event-card-title { font-size: 15px; font-weight: 700; color: var(--text); line-height: 1.35; }

/* Meta row: date + venue — compact, same line */
.event-card-meta {
    display: flex; flex-direction: column; align-items: flex-start; gap: 4px;
    font-size: 12.5px; color: var(--text-muted);
}
.event-meta-row { display: flex; align-items: center; gap: 6px; }
.event-meta-row i { width: 14px; text-align: center; color: var(--text-light); font-size: 12px; flex-shrink: 0; }

/* Plan row */
.event-card-plan {
    display: flex; align-items: center; gap: 6px; flex-wrap: wrap;
    padding: 8px 10px;
    background: var(--page-bg);
    border-radius: 8px;
    border: 1px solid var(--border);
}
.event-plan-bar { margin-top: 5px; }

/* Stats row */
.event-card-stats {
    display: grid; grid-template-columns: repeat(3, 1fr);
    border: 1px solid var(--border); border-radius: 8px;
    overflow: hidden;
}
.event-card-stat {
    text-align: center; padding: 8px 4px;
    border-right: 1px solid var(--border);
}
.event-card-stat:last-child { border-right: none; }
.event-card-stat .val { font-size: 16px; font-weight: 700; color: var(--text); line-height: 1; }
.event-card-stat .lbl { font-size: 10px; color: var(--text-muted); text-transform: uppercase; letter-spacing: .4px; margin-top: 3px; }

/* Actions */
.event-card-actions { display: flex; gap: 6px; margin-top: auto; padding-top: 4px; }
.event-card-actions .btn { flex: 1; justify-content: center; }
.event-card-actions .btn-icon-only { flex: 0 0 auto; }

html.dark .event-card-plan { background: rgba(255,255,255,.04); border-color: var(--border); }
html.dark .event-card-stats { border-color: var(--border); }
html.dark .event-card-stat { border-color: var(--border); }
</style>
@endpush

@section('content')
@if($events->isEmpty())
    <div class="card">
        <div class="empty-state">
            <i class="fa-solid fa-calendar-plus"></i>
            <h3>{{ __('app.event.empty') }}</h3>
            @can('create', App\Models\Event::class)
                <p>{{ __('app.event.empty_start') }}</p>
                <a href="{{ route('admin.events.create') }}" class="btn btn-primary" style="margin-top:8px;">
                    <i class="fa-solid fa-plus"></i> {{ __('app.event.create_first') }}
                </a>
            @else
                <p>{{ __('app.event.create_by_admin') }}</p>
            @endcan
        </div>
    </div>
@else
    <div class="events-grid" id="eventsGrid">
        @foreach($events as $event)
        @php
            $stripClass = match($event->status) {
                'upcoming'  => 'strip-upcoming',
                'ongoing'   => 'strip-ongoing',
                'completed' => 'strip-completed',
                'archived'  => 'strip-archived',
                default     => 'strip-draft',
            };
            $inv = $usageBatch['per_event'][$event->id]['invitations'] ?? null;
            $pct = $event->guests_count > 0 ? round(($event->checked_in_count / $event->guests_count) * 100) : 0;
        @endphp
        <div class="event-card">
            {{-- Accent strip --}}
            <div class="event-card-strip {{ $stripClass }}"></div>

            <div class="event-card-body">

                {{-- Tags: status + category --}}
                <div class="event-card-tags">
                    @include('partials.event-status-badge', ['status' => $event->status])
                    <span class="badge badge-gray">{{ $event->category }}</span>
                </div>

                {{-- Title --}}
                <div class="event-card-title">{{ $event->name }}</div>

                {{-- Meta: date + venue --}}
                <div class="event-card-meta">
                    <div class="event-meta-row">
                        <i class="fa-regular fa-calendar"></i>
                        <span>{{ $event->starts_at->translatedFormat('d M Y, H:i') }}</span>
                    </div>
                    @if($event->venue_name)
                    <div class="event-meta-row">
                        <i class="fa-solid fa-location-dot"></i>
                        <span>{{ $event->venue_name }}</span>
                    </div>
                    @endif
                </div>

                {{-- Plan & entitlement --}}
                <div class="event-card-plan">
                    <i class="fa-solid fa-box" style="font-size:11px;color:var(--text-muted);"></i>
                    <span class="badge badge-blue" style="font-size:11px;">{{ $event->entitlement?->plan_name ?? __('app.event.no_plan') }}</span>
                    @include('partials.entitlement-status-badge', ['entitlement' => $event->entitlement, 'dense' => true])
                    @if($inv)
                    <div class="event-plan-bar" style="width:100%;">
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:4px;">
                            <span style="font-size:11px;color:var(--text-muted);">
                                @if($inv['limit'] !== null)
                                    {{ __('app.event.invitations', ['used' => number_format($inv['used']), 'limit' => number_format($inv['limit'])]) }}
                                @else
                                    {{ __('app.event.invitations_unlimited', ['used' => number_format($inv['used'])]) }}
                                @endif
                            </span>
                        </div>
                        @if($inv['limit'] !== null)
                        <div class="progress-bar" style="height:4px;">
                            <div class="progress-fill {{ match($inv['level']) { 'full','crit' => 'red', 'warn' => 'amber', default => '' } }}"
                                style="width:{{ $inv['percent'] }}%;"></div>
                        </div>
                        @endif
                    </div>
                    @endif
                </div>

                {{-- Stats --}}
                <div class="event-card-stats">
                    <div class="event-card-stat">
                        <div class="val">{{ $event->guests_count }}</div>
                        <div class="lbl">{{ __('app.event.guests_count') }}</div>
                    </div>
                    <div class="event-card-stat">
                        <div class="val" style="color:var(--success);">{{ $event->checked_in_count }}</div>
                        <div class="lbl">{{ __('app.event.checkin_count') }}</div>
                    </div>
                    <div class="event-card-stat">
                        <div class="val" style="color:var(--primary);">{{ $pct }}%</div>
                        <div class="lbl">{{ __('app.event.attendance') }}</div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="event-card-actions">
                    <a href="{{ route('events.show', $event) }}" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-users"></i> {{ __('app.event.guests') }}
                    </a>
                    @if($event->entitlement?->hasFeature('qr_scanner'))
                        <a href="{{ route('events.scanner', $event) }}" class="btn btn-success btn-sm btn-icon-only" title="{{ __('app.event.scanner') }}">
                            <i class="fa-solid fa-qrcode"></i>
                        </a>
                    @else
                        <span class="btn btn-success btn-sm btn-icon-only" style="opacity:.4;cursor:not-allowed;" title="{{ __('app.guest.scanner_disabled') }}">
                            <i class="fa-solid fa-qrcode"></i>
                        </span>
                    @endif
                    <a href="{{ route('events.edit', $event) }}" class="btn btn-secondary btn-sm btn-icon-only" title="{{ __('app.action.edit') }}">
                        <i class="fa-solid fa-pen"></i>
                    </a>
                </div>

            </div>
        </div>
        @endforeach
    </div>
@endif
@endsection
