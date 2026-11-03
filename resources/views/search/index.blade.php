@extends('layouts.app')

@section('title', 'Pencarian')
@section('page-title', $q !== '' ? 'Hasil pencarian: "' . $q . '"' : 'Pencarian')

@section('content')
    @if($q === '')
        <div class="card">
            <div class="empty-state">
                <i class="fa-solid fa-magnifying-glass"></i>
                <h3>Cari event atau tamu</h3>
                <p>Ketik kata kunci di kolom pencarian atas, atau tekan <b>Ctrl+K</b>.<br>Hasil mencakup nama/category/venue event serta nama/email/telepon/category tamu.</p>
            </div>
        </div>
    @else
        <div class="card mb-6">
            <div class="card-header">
                <span class="card-title"><i class="fa-solid fa-calendar-days" style="color:var(--primary);margin-right:8px;"></i>Event ({{ $events->count() }})</span>
            </div>
            @if($events->isEmpty())
                <p class="text-muted text-sm">Tidak ada event yang cocok.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Nama Event</th><th>Kategori</th><th>Tanggal</th><th>Venue</th><th>Paket &amp; Akses</th><th style="text-align:right;">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach($events as $event)
                                <tr>
                                    <td><strong>{{ $event->name }}</strong></td>
                                    <td><span class="badge badge-blue">{{ $event->category }}</span></td>
                                    <td>{{ $event->starts_at->format('d M Y') }}</td>
                                    <td>{{ $event->venue_name ?? '-' }}</td>
                                    <td>
                                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                            @if($event->entitlement)
                                                <span class="badge badge-blue">{{ $event->entitlement->plan_name }}</span>
                                                @include('partials.entitlement-status-badge', ['entitlement' => $event->entitlement, 'dense' => true])
                                            @else
                                                <span class="badge badge-gray">Tanpa paket</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td style="text-align:right;"><a href="{{ route('events.show', $event) }}" class="btn btn-secondary btn-xs"><i class="fa-solid fa-eye"></i> Lihat</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-header">
                <span class="card-title"><i class="fa-solid fa-users" style="color:var(--primary);margin-right:8px;"></i>Tamu ({{ $guests->count() }})</span>
            </div>
            @if($guests->isEmpty())
                <p class="text-muted text-sm">Tidak ada tamu yang cocok.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Nama Tamu</th><th>Event</th><th>Kategori</th><th>Kontak</th><th style="text-align:right;">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach($guests as $guest)
                                <tr>
                                    <td><strong>{{ $guest->name }}</strong></td>
                                    <td>{{ $guest->event->name }}</td>
                                    <td><span class="badge badge-gray">{{ $guest->category }}</span></td>
                                    <td class="text-muted text-sm">{{ $guest->email ?? $guest->phone ?? '-' }}</td>
                                    <td style="text-align:right;"><a href="{{ route('events.show', $guest->event) }}" class="btn btn-secondary btn-xs"><i class="fa-solid fa-eye"></i> Lihat Event</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection
