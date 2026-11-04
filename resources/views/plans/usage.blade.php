@extends('layouts.app')

@section('title', __('app.nav.plans'))
@section('page-title', __('app.nav.plans'))

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.home') }}</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ __('app.nav.plans') }}</span>
</nav>
@endsection

@section('content')
{{-- Ringkasan total --}}
@if($events->isNotEmpty())
@php
    $unallocated = $summary['events'] - $allocated;
    $tileIcons = [
        'invitations' => 'fa-envelope-open-text',
        'attendees' => 'fa-users',
        'staff' => 'fa-user-shield',
    ];
    $tileLabels = ['invitations' => __('app.plans.invitations'), 'attendees' => __('app.plans.attendees'), 'staff' => __('app.plans.staff')];
    $levelFlags = ['warn' => __('app.plans.level_warn'), 'crit' => __('app.plans.level_crit'), 'full' => __('app.plans.level_full')];
@endphp
<div class="card" style="margin-bottom:20px;">
    <div class="summary-head">
        <div>
            <span class="card-title"><i class="fa-solid fa-chart-pie" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.plans.summary_title') }}</span>
            <p class="summary-sub">{{ __('app.plans.summary_sub') }}</p>
        </div>
        <span class="badge badge-blue">{{ $summary['events'] }} event</span>
    </div>

    <div class="summary-tiles">
        <div class="summary-tile">
            <div class="summary-tile-top">
                <span class="summary-tile-label">{{ __('app.dashboard.total_events') }}</span>
                <span class="summary-tile-icon"><i class="fa-solid fa-calendar-days"></i></span>
            </div>
            <div class="summary-tile-value">{{ $summary['events'] }}</div>
            <div class="summary-tile-meta">
                {{ $allocated }} {{ __('app.plans.allocated') }}
                @if($unallocated > 0)
                    &middot; {{ $unallocated }} {{ __('app.plans.unallocated') }}
                @endif
            </div>
        </div>

        @foreach(['invitations', 'attendees', 'staff'] as $key)
            @php
                $t = $totals[$key];
                $hasLimit = ! $t['unlimited'] && (int) $t['limit'] > 0;
            @endphp
            <div class="summary-tile">
                <div class="summary-tile-top">
                    <span class="summary-tile-label">{{ $tileLabels[$key] ?? $t['label'] }}</span>
                    <span class="summary-tile-icon"><i class="fa-solid {{ $tileIcons[$key] }}"></i></span>
                </div>
                <div class="summary-tile-value">
                    {{ number_format($t['used']) }}<small>
                        @if($t['unlimited'])
                            {{ __('app.plans.unlimited') }}
                        @elseif($hasLimit)
                            / {{ number_format($t['limit']) }}
                        @endif
                    </small>
                </div>
                @if($hasLimit)
                    <div class="progress-bar">
                        <div class="progress-fill {{ ['ok' => '', 'warn' => 'amber', 'crit' => 'red', 'full' => 'red'][$t['level']] ?? '' }}" style="width:{{ $t['percent'] }}%;"></div>
                    </div>
                @endif
                <div class="summary-tile-meta">
                    @if(isset($levelFlags[$t['level']]))
                        <span class="summary-tile-flag {{ $t['level'] }}">{{ $levelFlags[$t['level']] }}</span>
                    @elseif($t['unlimited'])
                        {{ __('app.plans.some_unlimited') }}
                    @elseif($hasLimit)
                        {{ __('app.plans.remaining', ['n' => number_format($t['remaining'])]) }}
                    @else
                        {{ __('app.plans.no_quota') }}
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if($unallocated > 0)
        <div class="summary-note">
            <i class="fa-solid fa-circle-info"></i>
            <span>{{ __('app.plans.unallocated_note', ['n' => $unallocated]) }}</span>
        </div>
    @endif
</div>
@endif

{{-- Paket saat ini per event --}}
@if($events->isEmpty())
    <div class="card" style="margin-bottom:20px;">
        <div class="empty-state">
            <i class="fa-solid fa-calendar-plus"></i>
            <h3>{{ __('app.event.empty') }}</h3>
            <p>{{ __('app.plans.no_events_sub') }}</p>
        </div>
    </div>
@else
    @foreach($events as $event)
        @php
            $rows = $perEvent[$event->id] ?? [];
            $ent = $event->entitlement;
        @endphp
        <div class="card" style="margin-bottom:16px;">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                <span class="card-title">
                    <i class="fa-solid fa-calendar-days" style="color:var(--primary);margin-right:8px;"></i>{{ $event->name }}
                </span>
                <span style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    @if($ent)
                        <span class="badge badge-blue">{{ $ent->plan_name ?: __('app.event.no_plan') }}</span>
                        @include('partials.entitlement-status-badge', ['entitlement' => $ent, 'dense' => true])
                    @else
                        <span class="badge badge-gray">{{ __('app.plans.no_allocation') }}</span>
                    @endif
                </span>
            </div>
            <div style="padding:16px;">
                @if($ent)
                    @include('partials.usage-progress', ['rows' => $rows])
                    <div style="margin-top:14px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
                        <span style="font-size:12px;color:var(--text-muted);">
                            @if($ent->expires_at)
                                {{ __('app.plans.access_until', ['date' => $ent->expires_at->translatedFormat('d F Y H.i')]) }}
                            @else
                                {{ __('app.plans.access_permanent') }}
                            @endif
                        </span>
                        <span style="display:flex;gap:14px;">
                            <a href="{{ route('events.show', $event) }}" style="font-size:13px;font-weight:600;color:var(--primary);text-decoration:none;">
                                {{ __('app.plans.manage_event') }} <i class="fa-solid fa-arrow-right" style="font-size:11px;"></i>
                            </a>
                            <a href="{{ route('events.subscription', $event) }}" style="font-size:13px;font-weight:600;color:var(--primary);text-decoration:none;">
                                {{ __('app.plans.detail_package') }} <i class="fa-solid fa-arrow-right" style="font-size:11px;"></i>
                            </a>
                        </span>
                    </div>
                @else
                    <p style="font-size:13px;color:var(--text-muted);margin:0;">
                        {{ __('app.plans.no_package_desc') }}
                        <a href="{{ route('events.show', $event) }}" style="color:var(--primary);font-weight:600;">{{ __('app.plans.open_event') }}</a>
                    </p>
                @endif
            </div>
        </div>
    @endforeach
@endif

{{-- Riwayat paket per event --}}
<div class="card" style="margin-top:8px;margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-clock-rotate-left" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.plans.history_title') }}</span>
    </div>
    @if($history->isEmpty())
        <p style="padding:16px;font-size:13px;color:var(--text-muted);margin:0;">
            {{ __('app.plans.no_history') }}
        </p>
    @else
        <div class="table-wrap stack">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('app.nav.events') }}</th>
                        <th>{{ __('app.subscription.plan') }}</th>
                        <th>{{ __('app.guest.status') }}</th>
                        <th>{{ __('app.plans.col_activation') }}</th>
                        <th>{{ __('app.plans.col_expiry') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($history as $row)
                        <tr>
                            <td data-label="{{ __('app.nav.events') }}"><strong>{{ $events->firstWhere('id', $row->event_id)?->name ?? '—' }}</strong></td>
                            <td data-label="{{ __('app.subscription.plan') }}">{{ $row->plan_name ?: '—' }}</td>
                            <td data-label="{{ __('app.guest.status') }}"><span class="badge {{ $row->statusBadge() }}">{{ $row->statusLabel() }}</span></td>
                            <td style="font-size:12.5px;color:var(--text-muted);" data-label="{{ __('app.plans.col_activation') }}">{{ $row->activated_at ? $row->activated_at->translatedFormat('d M Y') : '—' }}</td>
                            <td style="font-size:12.5px;color:var(--text-muted);" data-label="{{ __('app.plans.col_expiry') }}">{{ $row->expires_at ? $row->expires_at->translatedFormat('d M Y') : __('app.plans.permanent') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p style="padding:12px 16px;font-size:12px;color:var(--text-muted);margin:0;">
            {{ __('app.plans.history_note') }}
        </p>
    @endif
</div>

{{-- Katalog paket sistem --}}
<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <span class="card-title"><i class="fa-solid fa-layer-group" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.plans.available_title') }}</span>
        @if($plans->isNotEmpty())
            <button type="button" class="btn btn-secondary btn-sm" onclick="openModal('planCompareModal')">
                <i class="fa-solid fa-table-columns"></i> {{ __('app.plans.compare') }}
            </button>
        @endif
    </div>
    <div style="padding:16px;">
        <div class="locked-note" style="margin-bottom:14px;">
            <i class="fa-solid fa-lock" style="margin-right:6px;"></i>
            {{ __('app.plans.available_note') }}
        </div>
        @if($plans->isEmpty())
            <p style="font-size:13px;color:var(--text-muted);margin:0;">{{ __('app.plans.no_plans') }}</p>
        @else
            <div class="plan-row">
                @foreach($plans as $p)
                    @include('partials.plan-card', [
                        'plan' => $p,
                        'current' => $usedPlanIds->contains($p->id),
                    ])
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- Modal perbandingan paket --}}
<div class="modal-backdrop hidden" id="planCompareModal">
    <div class="modal modal-wide">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-table-columns" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.plans.compare_title') }}</span>
            <button class="modal-close" onclick="closeModal('planCompareModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        @include('partials.plan-comparison-table', ['plans' => $plans])
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('planCompareModal')">{{ __('app.action.close') }}</button>
        </div>
    </div>
</div>

@push('styles')
<style>
    /* ===== RINGKASAN SELURUH EVENT ===== */
    .summary-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; flex-wrap: wrap; margin-bottom: 18px; }
    .summary-sub { font-size: 12.5px; color: var(--text-muted); margin-top: 4px; }
    .summary-tiles { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    .summary-tile { display: flex; flex-direction: column; gap: 10px; padding: 14px; border: 1px solid var(--border); border-radius: 10px; background: var(--page-bg); }
    .summary-tile-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .summary-tile-label { font-size: 11px; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; color: var(--text-muted); }
    .summary-tile-icon { flex: 0 0 auto; width: 28px; height: 28px; border-radius: 8px; display: grid; place-items: center; background: var(--primary-light); color: var(--primary); font-size: 12px; }
    .summary-tile-value { font-size: 22px; font-weight: 700; line-height: 1.1; letter-spacing: -.4px; color: var(--text); }
    .summary-tile-value small { font-size: 12.5px; font-weight: 500; letter-spacing: 0; color: var(--text-muted); }
    .summary-tile .progress-bar { height: 6px; }
    .summary-tile-meta { font-size: 11.5px; line-height: 1.4; color: var(--text-muted); }
    .summary-tile-flag { font-weight: 600; }
    .summary-tile-flag.warn { color: var(--warning); }
    .summary-tile-flag.crit, .summary-tile-flag.full { color: var(--danger); }
    .summary-note { display: flex; align-items: flex-start; gap: 8px; margin-top: 16px; padding-top: 14px; border-top: 1px dashed var(--border); font-size: 12.5px; color: var(--text-muted); }
    .summary-note i { color: var(--primary); margin-top: 3px; }
    @media (max-width: 1024px) { .summary-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 480px) { .summary-tiles { grid-template-columns: 1fr; } }
</style>
@endpush

@push('scripts')
<script>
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
</script>
@endpush
@endsection
