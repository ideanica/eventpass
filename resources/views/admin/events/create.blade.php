@extends('layouts.app')

@section('title', 'Buat Event Baru')
@section('page-title', 'Buat Event Baru')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('admin.events.index') }}">Kelola Event</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Buat</span>
</nav>
@endsection

@section('content')

<form action="{{ route('admin.events.store') }}" method="POST">
    @csrf

    {{-- Penugasan & paket --}}
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-user-shield" style="color:var(--primary);margin-right:8px;"></i>Penugasan &amp; Paket</span>
        </div>
        <div style="padding:16px;">
            <div class="form-grid">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Pemilik Event (Akun Member) <span style="color:red">*</span></label>
                        <select name="organizer_id" class="form-control @error('organizer_id') error @enderror" required>
                            <option value="">— Pilih member —</option>
                            @foreach($organizers as $o)
                            <option value="{{ $o->id }}" {{ old('organizer_id') == $o->id ? 'selected' : '' }}>{{ $o->memberName() }} ({{ $o->email }})</option>
                            @endforeach
                        </select>
                        <span class="form-hint">Event akan muncul di dashboard member tersebut.</span>
                        @error('organizer_id')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label class="form-label">Paket Langganan <span style="color:red">*</span></label>
                        <select name="plan_id" class="form-control @error('plan_id') error @enderror" required>
                            <option value="">— Pilih paket —</option>
                            @foreach($plans as $p)
                            <option value="{{ $p->id }}" {{ old('plan_id') == $p->id ? 'selected' : '' }}>
                                {{ $p->name }} — {{ $p->priceLabel() }} ({{ $p->validityLabel() }})
                            </option>
                            @endforeach
                        </select>
                        <span class="form-hint">Batas &amp; fitur paket di-snapshot ke alokasi paket event.</span>
                        @error('plan_id')<div class="form-error">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Aktivasi Paket (tanggal/waktu)</label>
                        <input type="datetime-local" name="activated_at" class="form-control"
                            value="{{ old('activated_at') }}">
                        <span class="form-hint">Kosongkan untuk aktivasi otomatis saat event non-draft; isi untuk jadwal aktivasi manual.</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status Pembayaran <span style="color:red">*</span></label>
                        <select name="payment_status" class="form-control" required>
                            <option value="unpaid" {{ old('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid (menagih di belakang)</option>
                            <option value="paid" {{ old('payment_status', 'paid') === 'paid' ? 'selected' : '' }}>Paid (simulasi lunas)</option>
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
                        <span class="form-hint">Akses baca/ekspor tetap terbuka N hari setelah event selesai (expires_at = tanggal selesai + N).</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Masa Tenggang</label>
                        <select name="grace_period_hours" class="form-control">
                            <option value="">Ikuti default paket</option>
                            @foreach([0, 6, 12, 24, 48, 72, 168, 336] as $h)
                            <option value="{{ $h }}" {{ old('grace_period_hours') !== null && (string) old('grace_period_hours') === (string) $h ? 'selected' : '' }}>{{ $h }} jam</option>
                            @endforeach
                        </select>
                        <span class="form-hint">Check-in masih boleh beberapa jam setelah akses kedaluwarsa.</span>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan (internal admin)</label>
                    <input type="text" name="notes" class="form-control" maxlength="500" value="{{ old('notes') }}"
                        placeholder="mis. acord pembayaran offline 03/11">
                </div>
            </div>
        </div>
    </div>

    {{-- Informasi event --}}
    <div class="card" style="margin-bottom:20px;">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-calendar-days" style="color:var(--primary);margin-right:8px;"></i>Informasi Event</span>
        </div>
        <div style="padding:16px;">
            @include('admin.events._fields')
        </div>
    </div>

    <div style="display:flex;gap:10px;">
        <a href="{{ route('admin.events.index') }}" class="btn btn-secondary">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Buat Event</button>
    </div>
</form>
@endsection
