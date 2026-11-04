@extends('layouts.app')

@section('title', 'Detail Alokasi Paket — '.$entitlement->plan_name)
@section('page-title', 'Detail Alokasi Paket')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('admin.entitlements.index') }}">Pantau Paket & Akses</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ $entitlement->plan_name }} — {{ $event?->name ?? 'event dihapus' }}</span>
</nav>
@endsection

@section('content')

<div class="card" style="margin-bottom:20px;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <span class="card-title"><i class="fa-solid fa-clipboard-list" style="color:var(--primary);margin-right:8px;"></i>Detail Alokasi Paket #{{ $entitlement->id }}</span>
        <span style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span class="badge badge-blue">{{ $entitlement->plan_name }}</span>
            @include('partials.entitlement-status-badge', ['entitlement' => $entitlement])
        </span>
    </div>
    <div class="card-body">
        <div class="detail-row"><span class="detail-label">Event</span><span>
            @if($event)
                <a href="{{ route('admin.events.edit', $event) }}" style="color:var(--primary);font-weight:600;">{{ $event->name }}</a>
                ({{ ucfirst($event->status) }})
            @else
                — (event sudah dihapus)
            @endif
        </span></div>
        <div class="detail-row"><span class="detail-label">Organizer</span><span>{{ $entitlement->organizer?->memberName() ?? '—' }}</span></div>
        <div class="detail-row"><span class="detail-label">Sumber alokasi</span><span>{{ $entitlement->allocation_source ?? '—' }} · diaktifkan oleh: {{ $entitlement->assignedBy?->name ?? 'sistem' }}</span></div>
        <div class="detail-row"><span class="detail-label">Aktivasi</span><span>{{ $entitlement->activated_at ? $entitlement->activated_at->translatedFormat('d F Y H.i') : 'Belum aktif' }}</span></div>
        <div class="detail-row"><span class="detail-label">Kedaluwarsa</span><span>{{ $entitlement->expires_at ? $entitlement->expires_at->translatedFormat('d F Y H.i') : 'Permanen' }}</span></div>
        <div class="detail-row"><span class="detail-label">Tenggang</span><span>{{ $entitlement->grace_ends_at ? $entitlement->grace_ends_at->translatedFormat('d F Y H.i').' ('.(int) $entitlement->grace_period_hours.' jam)' : '—' }}</span></div>
        <div class="detail-row"><span class="detail-label">Akses pasca-event</span><span>{{ (int) ($entitlement->post_event_access_duration_days ?? 7) }} hari</span></div>
        <div class="detail-row"><span class="detail-label">Perpanjangan</span><span>{{ (int) $entitlement->extended_count }} kali · allow_extension: {{ $entitlement->allow_extension ? 'ya' : 'tidak (admin bisa memaksa)' }}</span></div>
        <div class="detail-row"><span class="detail-label">Pembayaran</span><span>{{ ucfirst($entitlement->payment_status ?? 'unknown') }} (simulasi)</span></div>
        @if($entitlement->suspended_reason)
            <div class="detail-row"><span class="detail-label">Alasan suspend</span><span style="color:var(--danger);">{{ $entitlement->suspended_reason }}</span></div>
        @endif
        @if($entitlement->notes)
            <div class="detail-row"><span class="detail-label">Catatan</span><span>{{ $entitlement->notes }}</span></div>
        @endif
    </div>
</div>

@if($event && !empty($remaining))
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-chart-simple" style="color:var(--primary);margin-right:8px;"></i>Pemakaian saat ini</span>
    </div>
    @include('partials.usage-progress', ['rows' => $remaining])
</div>
@endif

{{-- Aksi admin --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-sliders" style="color:var(--primary);margin-right:8px;"></i>Tindakan admin</span>
    </div>
    <div style="padding:16px;display:flex;gap:10px;flex-wrap:wrap;">
        @if($event)
            <button type="button" class="btn btn-primary btn-sm" onclick="openModal('extendModal')">
                <i class="fa-solid fa-clock-rotate-left"></i> Perpanjang Akses
            </button>
            <button type="button" class="btn btn-secondary btn-sm" onclick="openModal('changePlanModal')">
                <i class="fa-solid fa-arrows-rotate"></i> Ganti Paket
            </button>
        @endif
        @if($entitlement->status === \App\Support\EntitlementStatus::SUSPENDED)
            <form action="{{ route('admin.entitlements.reactivate', $entitlement) }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-success btn-sm"><i class="fa-solid fa-play"></i> Reaktivasi</button>
            </form>
        @else
            <button type="button" class="btn btn-danger btn-sm" onclick="openModal('suspendModal')">
                <i class="fa-solid fa-pause"></i> Suspensi
            </button>
        @endif
        @if($event)
            <a href="{{ route('events.subscription', $event) }}" class="btn btn-secondary btn-sm" title="Pratinjau halaman yang dilihat organizer">
                <i class="fa-solid fa-eye"></i> Lihat seperti organizer
            </a>
        @endif
    </div>
</div>

{{-- Riwayat --}}
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-history" style="color:var(--primary);margin-right:8px;"></i>Riwayat Alokasi Paket Event Ini</span>
    </div>
    <div class="table-wrap stack">
        <table>
            <thead>
                <tr><th>#</th><th>Paket</th><th>Status</th><th>Aktivasi</th><th>Kedaluwarsa</th><th>Sumber</th><th>Catatan</th></tr>
            </thead>
            <tbody>
                @foreach($history as $h)
                <tr style="{{ $h->id === $entitlement->id ? 'background:var(--primary-light);' : '' }}">
                    <td data-label="#">{{ $h->id }}</td>
                    <td data-label="Paket"><span class="badge badge-blue">{{ $h->plan_name }}</span></td>
                    <td data-label="Status"><span class="badge {{ $h->statusBadge() }}">{{ $h->statusLabel() }}</span></td>
                    <td style="font-size:12px;" data-label="Aktivasi">{{ $h->activated_at ? $h->activated_at->translatedFormat('d M Y') : '—' }}</td>
                    <td style="font-size:12px;" data-label="Kedaluwarsa">{{ $h->expires_at ? $h->expires_at->translatedFormat('d M Y') : 'Permanen' }}</td>
                    <td style="font-size:12px;" data-label="Sumber">{{ $h->allocation_source ?? '—' }}</td>
                    <td style="font-size:12px;color:var(--text-muted);" data-label="Catatan">{{ $h->notes ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- MODAL: suspend --}}
<div class="modal-backdrop hidden" id="suspendModal">
    <div class="modal" style="max-width:460px;">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-pause" style="color:var(--danger);margin-right:8px;"></i>Suspensi Alokasi Paket</span>
            <button class="modal-close" onclick="closeModal('suspendModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('admin.entitlements.suspend', $entitlement) }}" method="POST">
            @csrf
            <input type="hidden" name="_form" value="suspend">
            <div class="form-grid" style="padding:0 20px;">
                <div class="form-group">
                    <label class="form-label">Alasan suspensi <span style="color:red">*</span></label>
                    <input type="text" name="reason" class="form-control @error('reason') error @enderror"
                        value="{{ old('reason') }}" placeholder="mis. menunggul pembayaran" required>
                    @error('reason')<div class="form-error">{{ $message }}</div>@enderror
                    <span class="form-hint">Operasional tulis (tamu/import/staff/QR) langsung tertutup; organizer tetap bisa melihat &amp; ekspor.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('suspendModal')">Batal</button>
                <button type="submit" class="btn btn-danger"><i class="fa-solid fa-pause"></i> Suspensi</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: extend --}}
@if($event)
<div class="modal-backdrop hidden" id="extendModal">
    <div class="modal" style="max-width:460px;">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-clock-rotate-left" style="color:var(--primary);margin-right:8px;"></i>Perpanjang Akses</span>
            <button class="modal-close" onclick="closeModal('extendModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('admin.entitlements.extend', $entitlement) }}" method="POST">
            @csrf
            <input type="hidden" name="_form" value="extend">
            <div class="form-grid" style="padding:0 20px;">
                <div class="form-group">
                    <label class="form-label">Durasi (hari) <span style="color:red">*</span></label>
                    <input type="number" name="days" class="form-control @error('days') error @enderror" min="1" max="365" value="{{ old('days', 7) }}" required>
                    <span class="form-hint">Bergeser dari tanggal kedaluwarsa/tenggang saat ini. Admin dapat memaksa meski paket tidak mengizinkan perpanjangan.</span>
                    @error('days')<div class="form-error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('extendModal')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Perpanjang</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL: change plan --}}
<div class="modal-backdrop hidden" id="changePlanModal">
    <div class="modal" style="max-width:480px;">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-arrows-rotate" style="color:var(--primary);margin-right:8px;"></i>Ganti Paket Event</span>
            <button class="modal-close" onclick="closeModal('changePlanModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('admin.entitlements.change-plan', $entitlement) }}" method="POST">
            @csrf
            <input type="hidden" name="_form" value="changePlan">
            <div class="form-grid" style="padding:0 20px;">
                <div class="form-group">
                    <label class="form-label">Paket baru <span style="color:red">*</span></label>
                    <select name="plan_id" class="form-control @error('plan_id') error @enderror" required>
                        <option value="">— Pilih paket —</option>
                        @foreach($plans as $p)
                        <option value="{{ $p->id }}" {{ old('plan_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->name }} — {{ $p->priceLabel() }}
                        </option>
                        @endforeach
                    </select>
                    <span class="form-hint">Alokasi lama dipindah ke riwayat (cancelled); pemakaian saat ini divalidasi terhadap batas paket baru.</span>
                    @error('plan_id')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Status pembayaran <span style="color:red">*</span></label>
                    <select name="payment_status" class="form-control" required>
                        <option value="paid" {{ old('payment_status', 'paid') === 'paid' ? 'selected' : '' }}>Paid (simulasi)</option>
                        <option value="unpaid" {{ old('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('changePlanModal')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Ganti Paket</button>
            </div>
        </form>
    </div>
</div>
@endif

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

@if($errors->any())
    @if(old('_form') === 'suspend') openModal('suspendModal'); @endif
    @if(old('_form') === 'extend') openModal('extendModal'); @endif
    @if(old('_form') === 'changePlan') openModal('changePlanModal'); @endif
@endif
</script>
@endpush
@endsection
