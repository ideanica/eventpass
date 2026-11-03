@extends('layouts.app')

@section('title', 'Scanner Saya')
@section('page-title', 'Scanner Saya')

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-qrcode" style="color:var(--primary);margin-right:8px;"></i>Event Tugas Saya</span>
    </div>

    @if($staffRows->isEmpty())
        <div class="empty-state">
            <i class="fa-solid fa-people-group"></i>
            <h3>Belum ada penugasan aktif</h3>
            <p>Anda akan muncul di sini setelah panitia menerima undangan staf Anda. Hubungi penyelenggara event bila menunggu lama.</p>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Event</th>
                        <th>Mulai</th>
                        <th>Peran</th>
                        <th style="text-align:right;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staffRows as $i => $row)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td><strong>{{ $row->event->name }}</strong></td>
                        <td style="font-size:13px;">{{ $row->event->starts_at?->translatedFormat('d M Y H.i') ?? '—' }}</td>
                        <td><span class="badge badge-blue">{{ $row->role ?: 'Panitia' }}</span></td>
                        <td style="text-align:right;">
                            @if($row->event->entitlement?->hasFeature('qr_scanner'))
                                <a href="{{ route('events.scanner', $row->event) }}" class="btn btn-primary btn-sm">
                                    <i class="fa-solid fa-qrcode"></i> Buka Scanner
                                </a>
                            @else
                                <span class="btn btn-primary btn-sm" style="opacity:.5;cursor:not-allowed;" title="Fitur Scanner QR tidak termasuk paket event ini.">
                                    <i class="fa-solid fa-qrcode"></i> Scanner Terkunci
                                </span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
