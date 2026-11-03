@extends('layouts.app')

@section('title', 'Import Tamu')
@section('page-title', 'Import Tamu dari CSV')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.index') }}">Events</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.show', $event) }}">{{ $event->name }}</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Import CSV</span>
</nav>
@endsection

@section('content')

@php
    $impInv = $remaining['invitations'] ?? null;
    $impAtt = $remaining['attendees'] ?? null;
@endphp
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-gauge-high" style="color:var(--primary);margin-right:8px;"></i>Sisa Kapasitas Paket Event Ini</span>
    </div>
    @include('partials.usage-progress', ['rows' => array_intersect_key($remaining, array_flip(['invitations', 'attendees', 'qr_codes'])), 'compact' => true])
    <div class="locked-note" style="margin-top:14px;">
        <i class="fa-solid fa-circle-info" style="margin-right:6px;"></i>
        Import bersifat <strong>atomic</strong>: bila salah satu baris melebihi sisa kuota, <strong>seluruh baris ditolak</strong> (tidak ada import sebagian).
        Sisa:
        @if($impInv)
            <strong>{{ number_format($impInv['remaining'] ?? 0) }}</strong> undangan{{ $impInv['limit'] !== null ? ' (dari ' . number_format($impInv['limit']) . ')' : ' (tanpa batas)' }}
        @endif
        @if($impAtt)
            &middot; <strong>{{ number_format($impAtt['remaining'] ?? 0) }}</strong> kursi peserta{{ $impAtt['limit'] !== null ? ' (dari ' . number_format($impAtt['limit']) . ')' : ' (tanpa batas)' }}
        @endif
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;max-width:900px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-file-import" style="color:var(--primary);margin-right:8px;"></i>Upload File CSV</span>
        </div>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:18px;">Upload file CSV dengan format yang sesuai untuk menambahkan banyak tamu sekaligus.</p>

        <form action="{{ route('guests.import', $event) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="form-label">File CSV</label>
                <input type="file" name="csv" accept=".csv,.txt" class="form-control @error('csv') error @enderror" required>
                @error('csv')<div class="form-error">{{ $message }}</div>@enderror
            </div>
            <div style="display:flex;gap:10px;margin-top:16px;">
                <a href="{{ route('events.show', $event) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-upload"></i> Import Sekarang
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-circle-info" style="color:var(--primary);margin-right:8px;"></i>Format CSV</span>
        </div>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px;">Baris pertama harus berupa header. Kolom yang tersedia:</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kolom</th>
                        <th>Keterangan</th>
                        <th>Wajib?</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>1 - name</td><td>Nama tamu</td><td><span class="badge badge-red">Ya</span></td></tr>
                    <tr><td>2 - phone</td><td>No. HP</td><td><span class="badge badge-gray">Opsional</span></td></tr>
                    <tr><td>3 - email</td><td>Email</td><td><span class="badge badge-gray">Opsional</span></td></tr>
                    <tr><td>4 - category</td><td>Kategori (Regular, VIP, dll)</td><td><span class="badge badge-gray">Opsional</span></td></tr>
                    <tr><td>5 - quota</td><td>Jumlah orang (default: 1)</td><td><span class="badge badge-gray">Opsional</span></td></tr>
                    <tr><td>6 - notes</td><td>Catatan</td><td><span class="badge badge-gray">Opsional</span></td></tr>
                </tbody>
            </table>
        </div>
        <div style="margin-top:14px;background:var(--page-bg);border-radius:8px;padding:12px;font-family:monospace;font-size:12px;color:var(--text-muted);">
            name,phone,email,category,quota,notes<br>
            Ahmad Fauzi,081234567890,ahmad@email.com,VIP,2,<br>
            Siti Aminah,089876543210,,Regular,1,
        </div>
        <a href="data:text/csv;charset=utf-8,name%2Cphone%2Cemail%2Ccategory%2Cquota%2Cnotes%0AAhmad%20Fauzi%2C081234567890%2Cahmad%40email.com%2CVIP%2C2%2C%0ASiti%20Aminah%2C089876543210%2C%2CRegular%2C1%2C"
            download="template-tamu.csv" class="btn btn-secondary btn-sm" style="margin-top:12px;">
            <i class="fa-solid fa-download"></i> Download Template
        </a>
    </div>
</div>
@endsection
