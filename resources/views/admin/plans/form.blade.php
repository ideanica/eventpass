@extends('layouts.app')

@section('title', $mode === 'create' ? 'Tambah Plan' : 'Ubah Plan')
@section('page-title', $mode === 'create' ? 'Tambah Plan' : 'Ubah Plan: '.$plan->name)

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('admin.plans.index') }}">Plans</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ $mode === 'create' ? 'Tambah' : $plan->name }}</span>
</nav>
@endsection

@section('content')
<form method="POST" action="{{ $mode === 'create' ? route('admin.plans.store') : route('admin.plans.update', $plan) }}">
    @csrf
    @if($mode === 'edit') @method('PUT') @endif

    <div class="card" style="max-width:900px;">
        <div class="card-header"><span class="card-title"><i class="fa-solid fa-circle-info" style="color:var(--primary);margin-right:8px;"></i>Informasi Umum</span></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label for="name">Nama Plan <span class="req">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $plan->name) }}" required>
                    @error('name')<div class="error-msg">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="slug">Slug</label>
                    <input type="text" id="slug" name="slug" class="form-control" value="{{ old('slug', $plan->slug) }}" placeholder="kosongkan = otomatis dari nama">
                    @error('slug')<div class="error-msg">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="form-group">
                <label for="description">Deskripsi singkat</label>
                <input type="text" id="description" name="description" class="form-control" value="{{ old('description', $plan->description) }}">
                @error('description')<div class="error-msg">{{ $message }}</div>@enderror
            </div>
            <div class="form-group">
                <label for="long_description">Deskripsi lengkap</label>
                <textarea id="long_description" name="long_description" class="form-control" rows="2">{{ old('long_description', $plan->long_description) }}</textarea>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label for="price">Harga (per event) <span class="req">*</span></label>
                    <input type="number" id="price" name="price" class="form-control" min="0" step="1000" value="{{ old('price', $plan->price ?? 0) }}" required>
                    @error('price')<div class="error-msg">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="currency">Mata uang</label>
                    <select id="currency" name="currency" class="form-control">
                        @foreach(['IDR','USD'] as $c)
                            <option value="{{ $c }}" @selected(old('currency', $plan->currency ?: 'IDR') === $c)>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="billing_type">Tipe tagihan</label>
                    <select id="billing_type" name="billing_type" class="form-control">
                        @foreach(['per_event' => 'Per event', 'one_time' => 'Sekali bayar', 'recurring_monthly' => 'Bulanan (belum aktif)', 'credit' => 'Kredit (belum aktif)'] as $val => $lbl)
                            <option value="{{ $val }}" @selected(old('billing_type', $plan->billing_type ?: 'per_event') === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="status">Status plan</label>
                    <select id="status" name="status" class="form-control">
                        @foreach(['active' => 'Aktif (bisa dijual)', 'inactive' => 'Tidak aktif', 'archived' => 'Arsip'] as $val => $lbl)
                            <option value="{{ $val }}" @selected(old('status', $plan->status ?: 'active') === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="display_order">Urutan tampil</label>
                    <input type="number" id="display_order" name="display_order" class="form-control" min="0" value="{{ old('display_order', $plan->display_order ?? 0) }}">
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="max-width:900px;margin-top:20px;">
        <div class="card-header"><span class="card-title"><i class="fa-solid fa-gauge-high" style="color:var(--primary);margin-right:8px;"></i>Batas Penggunaan</span></div>
        <div class="card-body">
            <p style="font-size:12.5px;color:var(--text-muted);margin-bottom:14px;">Centang <b>Tanpa batas</b> untuk menghilangkan batas, atau isi angka. Batas ditegakkan per event (bukan per akun).</p>
            <div class="form-grid">
                @foreach(\App\Support\PlanLimits::KEYS as $key)
                    @php $val = old($key, $plan->{$key}); $unlimited = old($key.'_unlimited', $plan->{$key} === null && $plan->exists); @endphp
                    <div class="form-group">
                        <label>{{ \App\Support\PlanLimits::label($key) }}</label>
                        <div style="display:flex;gap:10px;align-items:center;">
                            <input type="number" name="{{ $key }}" class="form-control" min="0" style="flex:1;"
                                   value="{{ $unlimited ? '' : $val }}" data-limit-input="{{ $key }}" @if($unlimited) disabled @endif>
                            <label style="display:flex;align-items:center;gap:6px;font-weight:400;font-size:12.5px;white-space:nowrap;margin:0;">
                                <input type="checkbox" name="{{ $key }}_unlimited" value="1" data-limit-toggle="{{ $key }}" @checked($unlimited)> Tanpa batas
                            </label>
                        </div>
                        @error($key)<div class="error-msg">{{ $message }}</div>@enderror
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card" style="max-width:900px;margin-top:20px;">
        <div class="card-header"><span class="card-title"><i class="fa-solid fa-toggle-on" style="color:var(--primary);margin-right:8px;"></i>Ketersediaan Fitur</span></div>
        <div class="card-body">
            <div class="feature-grid">
                @foreach(\App\Support\PlanFeatures::KEYS as $key)
                    <label class="feature-check">
                        <input type="hidden" name="{{ $key }}" value="0">
                        <input type="checkbox" name="{{ $key }}" value="1" @checked(old($key, (bool) $plan->{$key}))>
                        <span>{{ \App\Support\PlanFeatures::label($key) }}</span>
                    </label>
                @endforeach
            </div>
        </div>
    </div>

    <div class="card" style="max-width:900px;margin-top:20px;">
        <div class="card-header"><span class="card-title"><i class="fa-solid fa-calendar-check" style="color:var(--primary);margin-right:8px;"></i>Masa Berlaku Akses</span></div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group">
                    <label for="validity_type">Tipe masa berlaku</label>
                    <select id="validity_type" name="validity_type" class="form-control">
                        @foreach([
                            'event_grace' => 'Hitung dari akhir event (+ pasca-event access)',
                            'fixed_days' => 'Jumlah hari tetap sejak aktivasi',
                            'perpetual' => 'Permanen (tidak kedaluwarsa)',
                        ] as $val => $lbl)
                            <option value="{{ $val }}" @selected(old('validity_type', $plan->validity_type ?: 'event_grace') === $val)>{{ $lbl }}</option>
                        @endforeach
                    </select>
                    @error('validity_type')<div class="error-msg">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="post_event_access_duration_days">Akses pasca-event (hari)</label>
                    <input type="number" id="post_event_access_duration_days" name="post_event_access_duration_days" class="form-control" min="0"
                           value="{{ old('post_event_access_duration_days', $plan->post_event_access_duration_days ?? 7) }}">
                    <span class="form-hint">expires_at = tanggal selesai event + nilai ini.</span>
                    @error('post_event_access_duration_days')<div class="error-msg">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="validity_duration_days">Durasi berlaku (hari, tipe fixed)</label>
                    <input type="number" id="validity_duration_days" name="validity_duration_days" class="form-control" min="1"
                           value="{{ old('validity_duration_days', $plan->validity_duration_days) }}">
                    @error('validity_duration_days')<div class="error-msg">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="grace_period_hours">Masa tenggang (jam)</label>
                    <input type="number" id="grace_period_hours" name="grace_period_hours" class="form-control" min="0"
                           value="{{ old('grace_period_hours', $plan->grace_period_hours ?? 0) }}">
                    <span class="form-hint">0 = langsung kedaluwarsa tanpa tenggang.</span>
                    @error('grace_period_hours')<div class="error-msg">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="feature-check" style="margin-top:24px;">
                        <input type="hidden" name="allow_extension" value="0">
                        <input type="checkbox" name="allow_extension" value="1" @checked(old('allow_extension', (bool) ($plan->allow_extension ?? true)))>
                        <span>Boleh perpanjangan akses (extend)</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div style="max-width:900px;display:flex;gap:10px;margin-top:20px;">
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan Plan</button>
        <a href="{{ route('admin.plans.index') }}" class="btn btn-secondary">Batal</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-limit-toggle]').forEach(function (cb) {
    cb.addEventListener('change', function () {
        var input = document.querySelector('[data-limit-input="'+this.dataset.limitToggle+'"]');
        if (input) { input.disabled = this.checked; if (this.checked) input.value = ''; }
    });
});
</script>
@endpush
