@extends('layouts.app')

@section('title', 'Edit Event')
@section('page-title', 'Edit Event')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.index') }}">Events</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.show', $event) }}">{{ $event->name }}</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Edit</span>
</nav>
@endsection

@section('content')

{{-- Panel akses entitlement (read-only) + peringatan recalc --}}
<div class="card" style="max-width:700px;margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-cube" style="color:var(--primary);margin-right:8px;"></i>Akses Paket (baca-saja)</span>
        <span style="display:flex;align-items:center;gap:8px;">
            <span class="badge badge-blue">{{ $entitlement?->plan_name ?? 'Tanpa paket' }}</span>
            @include('partials.entitlement-status-badge', ['entitlement' => $entitlement])
        </span>
    </div>
    <div class="detail-row">
        <div>
            <div class="detail-label">Masa akses sampai</div>
            <div>{{ $entitlement?->expires_at ? $entitlement->expires_at->translatedFormat('d F Y H.i') : 'Permanen / tidak berbatas' }}</div>
        </div>
        <div>
            <div class="detail-label">Tenggang berakhir</div>
            <div>{{ $entitlement?->grace_ends_at ? $entitlement->grace_ends_at->translatedFormat('d F Y H.i') : '-' }}</div>
        </div>
    </div>
    <div class="locked-note" style="margin-top:12px;">
        <i class="fa-solid fa-circle-exclamation" style="margin-right:6px;color:var(--warning);"></i>
        Mengubah tanggal selesai akan menghitung ulang masa akses otomatis
        (<code style="font-size:11px;">expires_at = tanggal selesai + {{ $entitlement?->post_event_access_duration_days ?? 7 }} hari</code>).
        Aktivasi paket dilakukan admin — status event tidak dapat diubah organizer.
    </div>
</div>

<div class="card" style="max-width:700px;">
    <div class="card-header">
        <span class="card-title">Edit Informasi Event</span>
    </div>

    <form action="{{ route('events.update', $event) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nama Event <span style="color:red">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') error @enderror"
                        value="{{ old('name', $event->name) }}" required>
                    @error('name')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Kategori <span style="color:red">*</span></label>
                    <select name="category" class="form-control" required>
                        @foreach(['Pernikahan','Ulang Tahun','Seminar','Konferensi','Pesta','Reuni','Wisuda','Corporate','Lainnya'] as $cat)
                        <option value="{{ $cat }}" {{ old('category', $event->category) == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Deskripsi</label>
                <textarea name="description" class="form-control" rows="3">{{ old('description', $event->description) }}</textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Tanggal & Waktu Mulai <span style="color:red">*</span></label>
                    <input type="datetime-local" name="starts_at" class="form-control"
                        value="{{ old('starts_at', $event->starts_at->format('Y-m-d\TH:i')) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal & Waktu Selesai</label>
                    <input type="datetime-local" name="ends_at" class="form-control"
                        value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nama Venue</label>
                    <input type="text" name="venue_name" class="form-control"
                        value="{{ old('venue_name', $event->venue_name) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    @if(auth()->user()->isAdmin())
                        <select name="status" class="form-control">
                            @foreach(['draft','upcoming','ongoing','completed','archived'] as $s)
                            <option value="{{ $s }}" {{ old('status', $event->status) == $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                    @else
                        <select class="form-control" disabled>
                            @foreach(['draft','upcoming','ongoing','completed','archived'] as $s)
                            <option value="{{ $s }}" {{ $event->status == $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                            @endforeach
                        </select>
                        <input type="hidden" name="status" value="{{ $event->status }}">
                        <span class="form-hint">Penerbitan/perubahan status event dilakukan admin.</span>
                    @endif
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Alamat Venue</label>
                <textarea name="venue_address" class="form-control" rows="2">{{ old('venue_address', $event->venue_address) }}</textarea>
            </div>

            @php $brandingAllowed = (bool) $entitlement?->hasFeature('custom_branding'); @endphp
            <div style="border-top:1px solid var(--border);margin:4px 0 14px;padding-top:14px;">
                <div class="card-title" style="margin-bottom:10px;">
                    <i class="fa-solid fa-palette" style="color:var(--primary);margin-right:8px;"></i>Custom Branding
                    @unless($brandingAllowed)
                        <span class="badge badge-gray" style="margin-left:6px;"><i class="fa-solid fa-lock"></i> Terkunci</span>
                    @endunless
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Warna Aksen</label>
                        <input type="color" name="brand_color" class="form-control" style="height:42px;padding:4px;"
                            value="{{ old('brand_color', $event->brandColor() ?? '#3c50e0') }}"
                            @disabled(! $brandingAllowed)>
                        <span class="form-hint">Dipakai pada header tiket digital dan tombol di halaman tamu.</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">URL Logo</label>
                        <input type="url" name="brand_logo_url" class="form-control"
                            value="{{ old('brand_logo_url', $event->brand_logo_url) }}"
                            placeholder="https://contoh.com/logo.png" @disabled(! $brandingAllowed)>
                        <span class="form-hint">Opsional. Tampil di halaman tiket digital tamu.</span>
                    </div>
                </div>
                @unless($brandingAllowed)
                    <div class="locked-note">
                        <i class="fa-solid fa-circle-exclamation" style="margin-right:6px;color:var(--warning);"></i>
                        Custom branding hanya tersedia pada paket {{ $entitlement?->plan_name ? 'di atas '.$entitlement->plan_name : 'Business' }}.
                        Ajukan upgrade paket lewat admin untuk membuka fitur ini.
                    </div>
                @endunless
            </div>

            <div class="form-group" style="max-width:420px;">
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:var(--text);cursor:pointer;">
                    <input type="hidden" name="allow_plus_one" value="0">
                    <input type="checkbox" name="allow_plus_one" value="1" @checked((bool) old('allow_plus_one', $event->allow_plus_one))>
                    Izinkan +1 pendamping
                </label>
            </div>

            <div style="display:flex;justify-content:flex-end;align-items:center;gap:10px;padding-top:8px;">
                <a href="{{ route('events.show', $event) }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check"></i> Simpan Perubahan
                </button>
            </div>
        </div>
    </form>

    @can('delete', $event)
    <div style="border-top:1px solid var(--border);margin-top:16px;padding-top:16px;">
        <form action="{{ route('events.destroy', $event) }}" method="POST" data-confirm="Hapus event ini? Semua data tamu akan ikut terhapus." data-confirm-title="Hapus Event" data-confirm-cta="Hapus Permanen">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">
                <i class="fa-solid fa-trash"></i> Hapus Event
            </button>
        </form>
    </div>
    @endcan
</div>
@endsection
