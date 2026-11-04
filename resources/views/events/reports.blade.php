@extends('layouts.app')

@section('title', __('app.report.title'))
@section('page-title', __('app.report.title') . ' — ' . $event->name)

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.home') }}</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.index') }}">{{ __('app.nav.events') }}</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.show', $event) }}">{{ $event->name }}</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ __('app.report.title') }}</span>
</nav>
@endsection

@section('content')

@php
    $totalGuests = max(1, $usage['invitations']);
    $pct = fn ($n) => round(($n / $totalGuests) * 100);
@endphp

<div class="stats-grid" style="margin-bottom:20px;">
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-paper-plane"></i></div>
        <div class="stat-value">{{ number_format($usage['invitations']) }}</div>
        <div class="stat-label">{{ __('app.report.invitations_sent') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-chair"></i></div>
        <div class="stat-value">{{ number_format($usage['attendees']) }}</div>
        <div class="stat-label">{{ __('app.report.seats_registered') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
        <div class="stat-value">{{ number_format($usage['checkin_attendees']) }}</div>
        <div class="stat-label">{{ __('app.report.checked_in_people') }}</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-percent"></i></div>
        <div class="stat-value">{{ $attendanceRate }}%</div>
        <div class="stat-label">{{ __('app.report.attendance_rate') }}</div>
    </div>
</div>

<div class="grid-2col" style="margin-bottom:20px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-envelope-open-text" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.report.rsvp_response') }}</span>
            <span style="font-size:12.5px;color:var(--text-muted);">{{ number_format($usage['invitations']) }} {{ __('app.report.guests') }}</span>
        </div>
        <div style="padding:16px;display:flex;flex-direction:column;gap:14px;">
            @foreach([
                ['label' => __('app.rsvp.attending'), 'count' => $rsvpBreakdown['attending'] ?? 0, 'level' => ''],
                ['label' => __('app.report.rsvp_no_response'), 'count' => $rsvpBreakdown['pending'] ?? 0, 'level' => 'amber'],
                ['label' => __('app.rsvp.declined'), 'count' => $rsvpBreakdown['declined'] ?? 0, 'level' => 'red'],
            ] as $row)
                <div class="usage-row">
                    <div class="usage-head">
                        <span class="usage-label">{{ $row['label'] }}</span>
                        <span class="usage-value">{{ number_format($row['count']) }} <span style="font-weight:500;color:var(--text-muted);">({{ $pct($row['count']) }}%)</span></span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill {{ $row['level'] }}" style="width:{{ min(100, $pct($row['count'])) }}%;"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-clipboard-check" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.report.checkin_status') }}</span>
            <span style="font-size:12.5px;color:var(--text-muted);">{{ number_format($usage['invitations']) }} {{ __('app.report.guests') }}</span>
        </div>
        <div style="padding:16px;display:flex;flex-direction:column;gap:14px;">
            @foreach([
                ['label' => __('app.dashboard.checked_in'), 'count' => $checkInBreakdown['checked_in'] ?? 0, 'level' => ''],
                ['label' => __('app.dashboard.not_checked_in'), 'count' => $checkInBreakdown['not_checked_in'] ?? 0, 'level' => 'amber'],
            ] as $row)
                <div class="usage-row">
                    <div class="usage-head">
                        <span class="usage-label">{{ $row['label'] }}</span>
                        <span class="usage-value">{{ number_format($row['count']) }} <span style="font-weight:500;color:var(--text-muted);">({{ $pct($row['count']) }}%)</span></span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill {{ $row['level'] }}" style="width:{{ min(100, $pct($row['count'])) }}%;"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-users-rectangle" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.report.by_category') }}</span>
    </div>
    @if($categoryStats->isEmpty())
        <div class="empty-state" style="padding:28px 0;">
            <i class="fa-solid fa-users"></i>
            <h3>{{ __('app.report.no_guest_data') }}</h3>
            <p>{{ __('app.report.no_guest_data_sub') }}</p>
        </div>
    @else
        <div class="table-wrap stack">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('app.guest.category') }}</th>
                        <th style="text-align:right;">{{ __('app.report.invitations_col') }}</th>
                        <th style="text-align:right;">{{ __('app.report.seats_col') }}</th>
                        <th style="text-align:right;">{{ __('app.report.checkin_guests_col') }}</th>
                        <th style="text-align:right;">%</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categoryStats as $row)
                    <tr>
                        <td data-label="{{ __('app.guest.category') }}"><span class="badge badge-blue">{{ $row->category ?: 'Regular' }}</span></td>
                        <td data-label="{{ __('app.report.invitations_col') }}" style="text-align:right;">{{ number_format($row->invitations) }}</td>
                        <td data-label="{{ __('app.report.seats_col') }}" style="text-align:right;">{{ number_format($row->attendees) }}</td>
                        <td data-label="{{ __('app.report.checkin_guests_col') }}" style="text-align:right;">{{ number_format($row->checked_in) }}</td>
                        <td data-label="{{ '%' }}" style="text-align:right;color:var(--text-muted);">{{ $pct($row->checked_in) }}%</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-clock-rotate-left" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.report.recent_checkins') }}</span>
    </div>
    @if($recentCheckIns->isEmpty())
        <div class="empty-state" style="padding:28px 0;">
            <i class="fa-solid fa-qrcode"></i>
            <h3>{{ __('app.report.no_checkin') }}</h3>
            <p>{{ __('app.report.no_checkin_sub') }}</p>
        </div>
    @else
        <div class="table-wrap stack">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('app.report.guest_col') }}</th>
                        <th style="text-align:center;">{{ __('app.report.people_count') }}</th>
                        <th>{{ __('app.report.checkin_time') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentCheckIns as $ci)
                    <tr>
                        <td data-label="#">{{ $loop->iteration }}</td>
                        <td data-label="{{ __('app.report.guest_col') }}"><strong>{{ $ci->guest_name }}</strong></td>
                        <td data-label="{{ __('app.report.people_count') }}" style="text-align:center;">{{ $ci->attendees }}</td>
                        <td data-label="{{ __('app.report.checkin_time') }}" style="font-size:13px;">{{ $ci->checked_in_at ? \Illuminate\Support\Carbon::parse($ci->checked_in_at)->translatedFormat('d M Y H.i') : '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div style="margin-top:16px;display:flex;gap:10px;align-items:center;">
    @if($entitlement->hasFeature('guest_export'))
        <a href="{{ route('guests.export', $event) }}" class="btn btn-primary"><i class="fa-solid fa-file-csv"></i> {{ __('app.report.export_csv') }}</a>
    @endif
</div>

@endsection
