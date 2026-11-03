@extends('layouts.app')

@section('title', 'Detail Paket Event')
@section('page-title', 'Detail Paket Event')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.index') }}">Events</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.show', $event) }}">{{ $event->name }}</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Detail Paket Event</span>
</nav>
@endsection

@section('content')

<div class="alert alert-warning" style="margin-bottom:20px;">
    <i class="fa-solid fa-circle-info"></i>
    <span>Halaman ini khusus <strong>{{ $event->name }}</strong>: paket yang dialokasikan untuk event ini, batas &amp; sisa pemakaiannya, serta panitia/staf yang memakai kuota staf paket ini. <strong>Pergantian paket, perpanjangan akses, dan aktivasi paket dilakukan oleh admin.</strong> Daftar paket yang tersedia di sistem bisa dilihat di menu <a href="{{ route('plans.usage') }}" style="font-weight:700;">Paket &amp; Pemakaian</a>.</span>
</div>

@include('partials.event-usage-panel', ['event' => $event, 'entitlement' => $entitlement, 'remaining' => $remaining, 'showSubscriptionLink' => false])

{{-- Detail entitlement --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-file-lines" style="color:var(--primary);margin-right:8px;"></i>Detail Alokasi Paket</span>
        @include('partials.entitlement-status-badge', ['entitlement' => $entitlement])
    </div>
    <div class="card-body">
        <div class="detail-row"><span class="detail-label">Paket</span><span>{{ $entitlement->plan_name ?: '—' }} <small class="text-muted">(snapshot dari paket saat dialokasikan)</small></span></div>
        <div class="detail-row"><span class="detail-label">Status</span><span>{{ $entitlement->statusLabel() }}</span></div>
        <div class="detail-row"><span class="detail-label">Aktivasi</span><span>{{ $entitlement->activated_at ? $entitlement->activated_at->translatedFormat('d F Y H.i') : 'Belum diaktifkan (event draft)' }}</span></div>
        <div class="detail-row"><span class="detail-label">Kedaluwarsa</span><span>{{ $entitlement->expires_at ? $entitlement->expires_at->translatedFormat('d F Y H.i') : 'Permanen (tanpa tanggal)' }}</span></div>
        <div class="detail-row"><span class="detail-label">Masa tenggang</span><span>{{ $entitlement->grace_ends_at ? $entitlement->grace_ends_at->translatedFormat('d F Y H.i').' ('.(int) $entitlement->grace_period_hours.' jam setelah kedaluwarsa)' : '—' }}</span></div>
        <div class="detail-row"><span class="detail-label">Akses pasca-event</span><span>{{ (int) ($entitlement->post_event_access_duration_days ?? 7) }} hari setelah event berakhir</span></div>
        <div class="detail-row"><span class="detail-label">Perpanjangan</span><span>{{ (int) $entitlement->extended_count }} kali @if(! $entitlement->allow_extension) &middot; paket ini tidak mengizinkan perpanjangan @endif</span></div>
        <div class="detail-row"><span class="detail-label">Status pembayaran</span><span>{{ ucfirst($entitlement->payment_status ?? 'unknown') }} <small class="text-muted">(pengaturan oleh admin)</small></span></div>
    </div>
</div>

{{-- Panitia & Staf — memakai kuota staf paket ini --}}
@php $staffFeature = $entitlement->hasFeature('staff_management'); @endphp
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-people-group" style="color:var(--primary);margin-right:8px;"></i>Panitia &amp; Staf</span>
        @if($staffFeature)
            @if($staffOps['allowed'])
                <button class="btn btn-primary btn-sm" onclick="openModal('addStaffModal')">
                    <i class="fa-solid fa-user-plus"></i> Tambah Staf
                </button>
            @else
                <button class="btn btn-primary btn-sm" disabled style="opacity:.5;cursor:not-allowed;" title="{{ $staffOps['message'] }}">
                    <i class="fa-solid fa-user-plus"></i> Tambah Staf
                </button>
            @endif
        @endif
    </div>

    @if(! $staffFeature)
        <div class="locked-note" style="margin:16px;">
            <i class="fa-solid fa-lock" style="margin-right:6px;"></i>
            Fitur "Manajemen staf event" tidak termasuk paket {{ $entitlement->plan_name ?: 'event' }} ini. Hubungi admin bila membutuhkan paket dengan fitur staf.
        </div>
    @elseif($staff->isEmpty())
        <div class="empty-state" style="padding:28px 0;">
            <i class="fa-solid fa-people-group"></i>
            <h3>Belum ada staf</h3>
            <p>Tambahkan panitia yang boleh melakukan check-in pada event ini</p>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama</th>
                        <th>Peran</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staff as $i => $member)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td><strong>{{ $member->name }}</strong></td>
                        <td><span class="badge badge-blue">{{ $member->role ?: 'Panitia' }}</span></td>
                        <td>{{ $member->email ?: '-' }}</td>
                        <td>
                            @if($member->status === \App\Models\Staff::STATUS_INVITED)
                                <span class="badge badge-orange">Menunggu Undangan</span>
                            @elseif($member->status === 'active')
                                <span class="badge badge-green">Aktif</span>
                            @else
                                <span class="badge badge-gray">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div style="display:flex;gap:5px;align-items:center;">
                                @if($member->status === \App\Models\Staff::STATUS_INVITED && $member->invite_token)
                                    <button type="button" class="btn btn-secondary btn-xs" title="Salin tautan undangan"
                                        data-invite-url="{{ $member->invitationUrl() }}"
                                        onclick="copyInviteLink(this)">
                                        <i class="fa-solid fa-link"></i> Salin Undangan
                                    </button>
                                @endif
                                <button class="btn btn-secondary btn-xs"
                                    onclick='openEditStaffModal({{ json_encode(["id"=>$member->id,"name"=>$member->name,"email"=>$member->email,"role"=>$member->role,"status"=>$member->status]) }})'>
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form action="{{ route('staff.destroy', $member) }}" method="POST" style="display:inline"
                                    data-confirm="Hapus staf {{ $member->name }}?" data-confirm-title="Hapus Staf" data-confirm-cta="Hapus">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-xs" title="Hapus">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- ADD STAFF MODAL --}}
@if($staffFeature)
<div class="modal-backdrop hidden" id="addStaffModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-user-plus" style="color:var(--primary);margin-right:8px;"></i>Tambah Staf</span>
            <button class="modal-close" onclick="closeModal('addStaffModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('staff.store', $event) }}" method="POST">
            @csrf
            <input type="hidden" name="_form" value="staff">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nama Staf <span style="color:red">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Nama lengkap" value="{{ old('name') }}" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Email <span style="color:red">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="email@contoh.com" value="{{ old('email') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Peran</label>
                        <select name="role" class="form-control">
                            @foreach(['Panitia','Scanner','Koordinator','Dokumentasi','Lainnya'] as $role)
                            <option value="{{ $role }}" @selected(old('role') === $role)>{{ $role }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            @foreach(['name', 'email', 'role'] as $field)
                @error($field)<div style="font-size:12px;color:#dc2626;margin-top:6px;">{{ $message }}</div>@enderror
            @endforeach
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addStaffModal')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Tambah Staf</button>
            </div>
        </form>
    </div>
</div>

{{-- EDIT STAFF MODAL --}}
<div class="modal-backdrop hidden" id="editStaffModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-pen" style="color:var(--primary);margin-right:8px;"></i>Edit Staf</span>
            <button class="modal-close" onclick="closeModal('editStaffModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editStaffForm" method="POST">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nama Staf <span style="color:red">*</span></label>
                    <input type="text" name="name" id="editStaffName" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="editStaffEmail" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Peran</label>
                        <input type="text" name="role" id="editStaffRole" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select name="status" id="editStaffStatus" class="form-control">
                        <option value="invited">Menunggu Undangan</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editStaffModal')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan</button>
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

function openEditStaffModal(s) {
    document.getElementById('editStaffForm').action = '/staff/' + s.id;
    document.getElementById('editStaffName').value = s.name || '';
    document.getElementById('editStaffEmail').value = s.email || '';
    document.getElementById('editStaffRole').value = s.role || '';
    document.getElementById('editStaffStatus').value = s.status || 'active';
    if (window.jQuery) jQuery('#editStaffStatus').trigger('change');
    openModal('editStaffModal');
}

function copyInviteLink(btn) {
    const url = btn.dataset.inviteUrl;
    const done = () => {
        const orig = btn.innerHTML;
        btn.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
        setTimeout(() => { btn.innerHTML = orig; }, 1500);
    };
    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(url).then(done);
        return;
    }
    const ta = document.createElement('textarea');
    ta.value = url;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    document.execCommand('copy');
    ta.remove();
    done();
}

@if($errors->any() && old('_form') === 'staff')
    openModal('addStaffModal');
@endif
</script>
@endpush
@endsection
