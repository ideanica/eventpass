@extends('layouts.app')

@section('title', 'Laporan Kehadiran')
@section('page-title', 'Laporan Kehadiran — ' . $event->name)

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.index') }}">Events</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.show', $event) }}">{{ $event->name }}</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Laporan</span>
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
        <div class="stat-label">Undangan Terkirim</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon blue"><i class="fa-solid fa-chair"></i></div>
        <div class="stat-value">{{ number_format($usage['attendees']) }}</div>
        <div class="stat-label">Kursi Terdaftar</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
        <div class="stat-value">{{ number_format($usage['checkin_attendees']) }}</div>
        <div class="stat-label">Hadir Check-in (orang)</div>
    </div>
    <div class="stat-card">
        <div class="stat-icon orange"><i class="fa-solid fa-percent"></i></div>
        <div class="stat-value">{{ $attendanceRate }}%</div>
        <div class="stat-label">Tingkat Kehadiran</div>
    </div>
</div>

<div class="grid-2col" style="margin-bottom:20px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-envelope-open-text" style="color:var(--primary);margin-right:8px;"></i>Respons RSVP</span>
            <span style="font-size:12.5px;color:var(--text-muted);">{{ number_format($usage['invitations']) }} tamu</span>
        </div>
        <div style="padding:16px;display:flex;flex-direction:column;gap:14px;">
            @foreach([
                ['label' => 'Hadir', 'count' => $rsvpBreakdown['attending'] ?? 0, 'level' => ''],
                ['label' => 'Belum merespons', 'count' => $rsvpBreakdown['pending'] ?? 0, 'level' => 'amber'],
                ['label' => 'Berhalangan', 'count' => $rsvpBreakdown['declined'] ?? 0, 'level' => 'red'],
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
            <span class="card-title"><i class="fa-solid fa-clipboard-check" style="color:var(--primary);margin-right:8px;"></i>Status Check-in</span>
            <span style="font-size:12.5px;color:var(--text-muted);">{{ number_format($usage['invitations']) }} tamu</span>
        </div>
        <div style="padding:16px;display:flex;flex-direction:column;gap:14px;">
            @foreach([
                ['label' => 'Sudah check-in', 'count' => $checkInBreakdown['checked_in'] ?? 0, 'level' => ''],
                ['label' => 'Belum check-in', 'count' => $checkInBreakdown['not_checked_in'] ?? 0, 'level' => 'amber'],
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
        <span class="card-title"><i class="fa-solid fa-users-rectangle" style="color:var(--primary);margin-right:8px;"></i>Per Kategori Tamu</span>
    </div>
    @if($categoryStats->isEmpty())
        <div class="empty-state" style="padding:28px 0;">
            <i class="fa-solid fa-users"></i>
            <h3>Belum ada data tamu</h3>
            <p>Laporan akan terisi otomatis setelah tamu undangan ditambahkan.</p>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th style="text-align:right;">Undangan</th>
                        <th style="text-align:right;">Kursi</th>
                        <th style="text-align:right;">Check-in (tamu)</th>
                        <th style="text-align:right;">%</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categoryStats as $row)
                    <tr>
                        <td><span class="badge badge-blue">{{ $row->category ?: 'Regular' }}</span></td>
                        <td style="text-align:right;">{{ number_format($row->invitations) }}</td>
                        <td style="text-align:right;">{{ number_format($row->attendees) }}</td>
                        <td style="text-align:right;">{{ number_format($row->checked_in) }}</td>
                        <td style="text-align:right;color:var(--text-muted);">{{ $pct($row->checked_in) }}%</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-clock-rotate-left" style="color:var(--primary);margin-right:8px;"></i>Check-in Terbaru (maks. 20)</span>
    </div>
    @if($recentCheckIns->isEmpty())
        <div class="empty-state" style="padding:28px 0;">
            <i class="fa-solid fa-qrcode"></i>
            <h3>Belum ada aktivitas check-in</h3>
            <p>Check-in pertama akan muncul di sini setelah pemindaian QR lewat scanner.</p>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Tamu</th>
                        <th style="text-align:center;">Jumlah Orang</th>
                        <th>Waktu Check-in</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentCheckIns as $ci)
                    <tr>
                        <td class="text-muted">{{ $loop->iteration }}</td>
                        <td><strong>{{ $ci->guest_name }}</strong></td>
                        <td style="text-align:center;">{{ $ci->attendees }}</td>
                        <td style="font-size:13px;">{{ $ci->checked_in_at ? \Illuminate\Support\Carbon::parse($ci->checked_in_at)->translatedFormat('d M Y H.i') : '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div style="margin-top:16px;display:flex;gap:10px;align-items:center;">
    <a href="{{ route('events.show', $event) }}" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Kembali ke Event</a>
    @if($entitlement->hasFeature('guest_export'))
        <a href="{{ route('guests.export', $event) }}" class="btn btn-primary"><i class="fa-solid fa-file-csv"></i> Ekspor CSV</a>
    @endif
</div>

@endsection
