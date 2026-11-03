@extends('layouts.app')

@section('title', 'Alokasi Paket')
@section('page-title', 'Alokasi Paket ke Event')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('admin.entitlements.index') }}">Pantau Paket & Akses</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Alokasi</span>
</nav>
@endsection

@section('content')

<form action="{{ route('admin.entitlements.assign') }}" method="POST">
    @csrf
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-cube" style="color:var(--primary);margin-right:8px;"></i>Alokasi paket ke event</span>
        </div>
        <div style="padding:16px;">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Event <span style="color:red">*</span></label>
                    <select name="event_id" class="form-control @error('event_id') error @enderror" required>
                        <option value="">— Pilih event —</option>
                        @foreach($events as $ev)
                        <option value="{{ $ev->id }}" {{ (old('event_id') ?: $preselectedEvent) == $ev->id ? 'selected' : '' }}>
                            {{ $ev->name }} — {{ $ev->organizer?->memberName() ?? 'tanpa member' }} ({{ ucfirst($ev->status) }})
                            @if($ev->entitlement) [paket aktif: {{ $ev->entitlement->plan_name }}] @endif
                        </option>
                        @endforeach
                    </select>
                    <span class="form-hint">Bila event sudah punya alokasi paket aktif, yang lama dipindahkan ke riwayat (status cancelled) — batas lama yang sudah terpakai akan divalidasi terhadap paket baru.</span>
                    @error('event_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-group">
                    <label class="form-label">Paket <span style="color:red">*</span></label>
                    <select name="plan_id" class="form-control @error('plan_id') error @enderror" required>
                        <option value="">— Pilih paket —</option>
                        @foreach($plans as $p)
                        <option value="{{ $p->id }}" {{ old('plan_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->name }} — {{ $p->priceLabel() }} ({{ $p->validityLabel() }})
                        </option>
                        @endforeach
                    </select>
                    @error('plan_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Tanggal Aktivasi</label>
                        <input type="datetime-local" name="activation_date" class="form-control" value="{{ old('activation_date') }}">
                        <span class="form-hint">Kosongkan: otomatis mengikuti status event (non-draft → aktif sekarang).</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Pembayaran <span style="color:red">*</span></label>
                        <select name="payment_status" class="form-control" required>
                            <option value="paid" {{ old('payment_status', 'paid') === 'paid' ? 'selected' : '' }}>Paid (simulasi lunas)</option>
                            <option value="unpaid" {{ old('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Akses Pasca-Event</label>
                        <select name="post_event_access_duration_days" class="form-control">
                            <option value="">Ikuti default paket</option>
                            @foreach([0, 1, 3, 5, 7, 14, 30] as $d)
                            <option value="{{ $d }}" {{ old('post_event_access_duration_days') !== null && (string) old('post_event_access_duration_days') === (string) $d ? 'selected' : '' }}>{{ $d }} hari</option>
                            @endforeach
                        </select>
                        <span class="form-hint">Akses baca/ekspor tetap terbuka N hari setelah event selesai.</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Masa Tenggang</label>
                        <select name="grace_period_hours" class="form-control">
                            <option value="">Ikuti default paket</option>
                            @foreach([0, 6, 12, 24, 48, 72, 168, 336] as $h)
                            <option value="{{ $h }}" {{ old('grace_period_hours') !== null && (string) old('grace_period_hours') === (string) $h ? 'selected' : '' }}>{{ $h }} jam</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <input type="text" name="notes" class="form-control" maxlength="500" value="{{ old('notes') }}" placeholder="mis. promo akhir tahun, pembayaran offline">
                </div>
            </div>
        </div>
    </div>

    <div style="display:flex;gap:10px;">
        <a href="{{ route('admin.entitlements.index') }}" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Alokasikan Paket</button>
    </div>
</form>
@endsection
