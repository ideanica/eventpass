@extends('layouts.app')

@section('title', $event->name)
@section('page-title', $event->name)

@section('topbar-actions')
    @if($entitlement?->hasFeature('qr_scanner'))
        <a href="{{ route('events.scanner', $event) }}" class="btn btn-success btn-sm">
            <i class="fa-solid fa-qrcode"></i> Scanner
        </a>
    @else
        <span class="btn btn-success btn-sm" style="opacity:.5;cursor:not-allowed;" title="Fitur Scanner QR tidak termasuk paket event ini.">
            <i class="fa-solid fa-qrcode"></i> Scanner
        </span>
    @endif
    <a href="{{ route('events.edit', $event) }}" class="btn btn-secondary btn-sm">
        <i class="fa-solid fa-pen"></i> Edit
    </a>
@endsection

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.index') }}">Events</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ $event->name }}</span>
</nav>
@endsection


@section('content')
@php
    // Gerbang tampilan mengikuti keputusan terpusat (fitur paket + status entitlement),
    // jadi aksi yang tidak diizinkan tidak ditawarkan, bukan hanya ditolak setelah diklik.
    $canQr = (bool) ($ops['qr']['allowed'] ?? false);
    $canManualCheckin = (bool) ($ops['manual_checkin']['allowed'] ?? false);
@endphp
{{-- Panel paket & pemakaian (Phase 4) --}}
@if($entitlement)
    @include('partials.event-usage-panel', ['event' => $event, 'entitlement' => $entitlement, 'remaining' => $remaining])
@else
    <div class="card" style="margin-bottom:20px;">
        <div class="card-title">Paket Event Ini</div>
        <p style="font-size:13px;color:var(--text-muted);margin-top:8px;">Event ini belum memiliki alokasi paket. Hubungi admin untuk alokasi paket.</p>
    </div>
@endif

{{-- Main card --}}
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-users" style="color:var(--primary);margin-right:8px;"></i>Daftar Tamu</span>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <select id="filterStatus" onchange="filterGuests()" data-select2-width="180px" data-select2-class="filter-sm">
                <option value="">Semua Status Check-in</option>
                <option value="checked_in">Sudah Check-in</option>
                <option value="not_checked_in">Belum Check-in</option>
            </select>
            <select id="filterRsvp" onchange="filterGuests()" data-select2-width="180px" data-select2-class="filter-sm">
                <option value="">Semua Status RSVP</option>
                <option value="attending">Attending</option>
                <option value="pending">Pending</option>
                <option value="declined">Declined</option>
            </select>
            <div class="um-wrap" data-dropdown>
                <button type="button" class="btn btn-secondary btn-sm btn-filter" aria-haspopup="menu" aria-expanded="false">
                    <i class="fa-solid fa-list-check"></i> Aksi Tamu <i class="fa-solid fa-chevron-down" style="font-size:11px;margin-left:4px;"></i>
                </button>
                <div class="um-menu" role="menu" style="width:230px;">
                    @if($entitlement?->hasFeature('guest_export'))
                        <a href="{{ route('guests.export', $event) }}" role="menuitem" class="um-item">
                            <i class="fa-solid fa-file-csv"></i> Ekspor CSV
                        </a>
                    @endif
                    @if($entitlement?->hasFeature('attendance_reports'))
                        <a href="{{ route('events.reports', $event) }}" role="menuitem" class="um-item">
                            <i class="fa-solid fa-chart-column"></i> Laporan Kehadiran
                        </a>
                    @endif
                    @if($ops['import']['allowed'])
                        <a href="{{ route('guests.import.form', $event) }}" role="menuitem" class="um-item">
                            <i class="fa-solid fa-file-import"></i> Import CSV
                        </a>
                    @else
                        <span class="um-item" role="menuitem" style="opacity:.5;cursor:not-allowed;" title="{{ $ops['import']['message'] }}">
                            <i class="fa-solid fa-file-import"></i> Import CSV
                        </span>
                    @endif
                </div>
            </div>
            @if($ops['guest']['allowed'])
                <button class="btn btn-primary btn-sm btn-filter" onclick="openModal('addGuestModal')">
                    <i class="fa-solid fa-user-plus"></i> Tambah Tamu
                </button>
            @else
                <button class="btn btn-primary btn-sm btn-filter" disabled style="opacity:.5;cursor:not-allowed;" title="{{ $ops['guest']['message'] }}">
                    <i class="fa-solid fa-user-plus"></i> Tambah Tamu
                </button>
            @endif
        </div>
    </div>

    @if($guests->isEmpty())
        <div class="empty-state">
            <i class="fa-solid fa-user-plus"></i>
            <h3>Belum ada tamu</h3>
            <p>Tambahkan tamu undangan untuk event ini</p>
        </div>
    @else
        <div class="table-wrap">
            <table id="guestTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama Tamu</th>
                        <th>Kategori</th>
                        <th>RSVP</th>
                        <th>Quota</th>
                        <th>QR Code</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($guests as $i => $guest)
                    <tr class="guest-row"
                        data-status="{{ $guest->check_in_status }}"
                        data-rsvp="{{ $guest->rsvp_status }}">
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td>
                            <div class="guest-name-block">
                                <strong>{{ $guest->name }}</strong>
                                <small>{{ $guest->phone ?: ($guest->email ?: '-') }}</small>
                            </div>
                        </td>
                        <td><span class="badge badge-blue">{{ $guest->category }}</span></td>
                        <td>
                            @php
                                [$rsvpClass, $rsvpIcon, $rsvpLabel] = match ($guest->rsvp_status) {
                                    'attending' => ['badge-green', 'fa-circle-check', 'Attending'],
                                    'declined' => ['badge-red', 'fa-circle-xmark', 'Declined'],
                                    default => ['badge-orange', 'fa-clock', 'Pending'],
                                };
                            @endphp
                            <span class="badge {{ $rsvpClass }}"><i class="fa-solid {{ $rsvpIcon }}"></i> {{ $rsvpLabel }}</span>
                        </td>
                        <td>{{ $guest->quota }} orang</td>
                        <td>
                            @if($canQr)
                                <button class="btn btn-secondary btn-xs"
                                    onclick="showQr({{ $guest->id }}, '{{ addslashes($guest->name) }}', '{{ route('guests.qr', $guest) }}', '{{ route('guests.downloadQr', $guest) }}', '{{ route('guest.public', $guest->qr_token) }}')">
                                    <i class="fa-solid fa-qrcode"></i> Lihat QR
                                </button>
                            @else
                                <span class="btn btn-secondary btn-xs" style="opacity:.5;cursor:not-allowed;" title="{{ $ops['qr']['message'] ?: 'Fitur pembuatan QR tidak termasuk paket event ini.' }}">
                                    <i class="fa-solid fa-qrcode"></i> Lihat QR
                                </span>
                            @endif
                        </td>
                        <td>
                            @if($guest->check_in_status === 'checked_in')
                                <span class="badge badge-green"><i class="fa-solid fa-circle-check"></i> Check-in</span>
                            @else
                                <span class="badge badge-gray"><i class="fa-solid fa-clock"></i> Belum Hadir</span>
                            @endif
                        </td>
                        <td>
                            <div style="display:flex;gap:5px;flex-wrap:wrap;">
                                @if($guest->check_in_status !== 'checked_in')
                                    @if($canManualCheckin)
                                        <button type="button" class="btn btn-success btn-xs" title="Check-in Manual"
                                            onclick="openManualCheckIn({{ $guest->id }}, '{{ addslashes($guest->name) }}')">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                    @else
                                        <span class="btn btn-success btn-xs" style="opacity:.5;cursor:not-allowed;" title="{{ $ops['manual_checkin']['message'] ?: 'Fitur check-in manual tidak termasuk paket event ini.' }}">
                                            <i class="fa-solid fa-check"></i>
                                        </span>
                                    @endif
                                @endif
                                @if($canQr)
                                    <button class="btn btn-secondary btn-xs"
                                        onclick="openEditModal({{ $guest->id }}, '{{ addslashes($guest->name) }}', '{{ $guest->phone }}', '{{ $guest->email }}', '{{ $guest->category }}', {{ $guest->quota }}, '{{ $guest->rsvp_status }}', '{{ addslashes($guest->notes ?? '') }}')">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form action="{{ route('guests.destroy', $guest) }}" method="POST" style="display:inline"
                                        data-confirm="Hapus tamu {{ $guest->name }}?" data-confirm-title="Hapus Tamu" data-confirm-cta="Hapus">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-xs" title="Hapus">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

{{-- ADD GUEST MODAL --}}
<div class="modal-backdrop hidden" id="addGuestModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-user-plus" style="color:var(--primary);margin-right:8px;"></i>Tambah Tamu</span>
            <button class="modal-close" onclick="closeModal('addGuestModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('guests.store', $event) }}" method="POST">
            @csrf
            <input type="hidden" name="_form" value="guest">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nama Tamu <span style="color:red">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="Nama lengkap" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="phone" class="form-control" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" placeholder="email@contoh.com">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="category" class="form-control">
                            @foreach(['Regular','VIP','VVIP','Keluarga','Family','Friends','Rekan Kerja','Corporate','Lainnya'] as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Quota (orang)</label>
                        <input type="number" name="quota" class="form-control" value="1" min="1" max="99">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Status RSVP</label>
                        <select name="rsvp_status" class="form-control">
                            <option value="pending">Pending (menunggu konfirmasi tamu)</option>
                            <option value="attending">Attending (hadir)</option>
                            <option value="declined">Declined (tidak hadir)</option>
                        </select>
                        <span class="form-hint">Isi manual bila tamu konfirmasi lewat jalur lain; lewat link undangan terisi otomatis.</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Catatan</label>
                        <input type="text" name="notes" class="form-control" placeholder="Catatan tambahan...">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addGuestModal')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Tambah Tamu</button>
            </div>
        </form>
    </div>
</div>

{{-- MANUAL CHECK-IN MODAL (wajib alasan) --}}
<div class="modal-backdrop hidden" id="manualCheckInModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-hand" style="color:var(--primary);margin-right:8px;"></i>Check-in Manual</span>
            <button class="modal-close" onclick="closeModal('manualCheckInModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="manualCheckInForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_form" value="manual">
            <input type="hidden" name="guest_id" id="manualGuestId">
            <input type="hidden" name="guest_name" id="manualGuestName">
            <div class="form-grid">
                <p style="font-size:14px;margin:0;">
                    Anda akan melakukan check-in <strong>tanpa scan QR</strong> untuk
                    <strong id="manualGuestLabel" style="color:var(--primary);">tamu ini</strong>.
                </p>
                <div class="form-group">
                    <label class="form-label">Alasan Check-in Manual <span style="color:red">*</span></label>
                    <textarea name="reason" id="manualReason" class="form-control" rows="3" minlength="5" maxlength="500" required
                        placeholder="Contoh: HP tamu mati / QR tidak terbaca, identitas sudah diverifikasi manual di pintu masuk.">{{ old('reason') }}</textarea>
                    @error('reason')
                        <div style="font-size:12px;color:var(--danger);margin-top:6px;">{{ $message }}</div>
                    @enderror
                    <span class="form-hint">Minimal 5 karakter. Alasan tercatat permanen pada log check-in tamu ini.</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('manualCheckInModal')">Batal</button>
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-circle-check"></i> Konfirmasi Check-in</button>
            </div>
        </form>
    </div>
</div>

{{-- EDIT GUEST MODAL --}}
<div class="modal-backdrop hidden" id="editGuestModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-pen" style="color:var(--primary);margin-right:8px;"></i>Edit Tamu</span>
            <button class="modal-close" onclick="closeModal('editGuestModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editGuestForm" method="POST">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Nama Tamu <span style="color:red">*</span></label>
                    <input type="text" name="name" id="editName" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="phone" id="editPhone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" id="editEmail" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kategori</label>
                        <select name="category" id="editCategory" class="form-control">
                            @foreach(['Regular','VIP','VVIP','Keluarga','Family','Friends','Rekan Kerja','Corporate','Lainnya'] as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Quota (orang)</label>
                        <input type="number" name="quota" id="editQuota" class="form-control" min="1" max="99">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Status RSVP</label>
                    <select name="rsvp_status" id="editRsvpStatus" class="form-control">
                        <option value="pending">Pending — belum konfirmasi</option>
                        <option value="attending">Attending — akan hadir</option>
                        <option value="declined">Declined — tidak hadir</option>
                    </select>
                    <span class="form-hint">Status ini tampil di tabel tamu dan scanner.</span>
                </div>
                <div class="form-group">
                    <label class="form-label">Catatan</label>
                    <textarea name="notes" id="editNotes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editGuestModal')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- QR CODE MODAL --}}
<div class="modal-backdrop hidden" id="qrModal">
    <div class="modal" style="text-align:center;max-width:400px;">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-qrcode" style="color:var(--primary);margin-right:8px;"></i>QR Code Tamu</span>
            <button class="modal-close" onclick="closeModal('qrModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <p id="qrGuestName" style="font-size:16px;font-weight:700;margin-bottom:4px;color:var(--text);"></p>
        <p style="font-size:12px;color:var(--text-muted);margin-bottom:20px;">Scan QR ini untuk check-in</p>
        <div style="display:flex;justify-content:center;margin-bottom:16px;">
            <div class="qr-box">
                <img id="qrImage" src="" alt="QR Code" style="width:220px;height:220px;display:block;">
            </div>
        </div>
        <p id="qrLink" style="font-size:11px;color:var(--text-light);word-break:break-all;margin-bottom:16px;"></p>
        <div class="modal-footer" style="justify-content:center;">
            <a id="qrDownload" href="#" download class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-download"></i> Download
            </a>
            <a id="qrPrintLink" href="#" target="_blank" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-print"></i> Print Tiket
            </a>
        </div>
    </div>
</div>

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

// Close modal on backdrop click
document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
    backdrop.addEventListener('click', function(e) {
        if (e.target === this) closeModal(this.id);
    });
});

function openEditModal(id, name, phone, email, category, quota, rsvpStatus, notes) {
    document.getElementById('editGuestForm').action = '/guests/' + id;
    document.getElementById('editName').value = name;
    document.getElementById('editPhone').value = phone;
    document.getElementById('editEmail').value = email;
    document.getElementById('editQuota').value = quota;
    document.getElementById('editNotes').value = notes;

    const categorySelect = document.getElementById('editCategory');
    categorySelect.value = category;
    if (window.jQuery) jQuery(categorySelect).trigger('change');

    const rsvpSelect = document.getElementById('editRsvpStatus');
    rsvpSelect.value = rsvpStatus || 'pending';
    if (window.jQuery) jQuery(rsvpSelect).trigger('change');

    openModal('editGuestModal');
}

function showQr(guestId, guestName, qrUrl, downloadUrl, publicUrl) {
    document.getElementById('qrGuestName').textContent = guestName;
    document.getElementById('qrImage').src = qrUrl;
    document.getElementById('qrDownload').href = downloadUrl;
    document.getElementById('qrLink').textContent = publicUrl;
    document.getElementById('qrPrintLink').href = publicUrl;
    openModal('qrModal');
}

function openManualCheckIn(id, name) {
    document.getElementById('manualGuestId').value = id;
    document.getElementById('manualGuestName').value = name;
    document.getElementById('manualGuestLabel').textContent = name;
    document.getElementById('manualCheckInForm').action = '/guests/' + id + '/check-in';
    openModal('manualCheckInModal');
}

function filterGuests() {
    const status = document.getElementById('filterStatus').value;
    const rsvp = document.getElementById('filterRsvp').value;
    document.querySelectorAll('.guest-row').forEach(row => {
        const rowStatus = row.dataset.status;
        const rowRsvp = row.dataset.rsvp;
        const matchStatus = !status || rowStatus === status;
        const matchRsvp = !rsvp || rowRsvp === rsvp;
        row.style.display = matchStatus && matchRsvp ? '' : 'none';
    });
}

// Show add modal if validation error
@if($errors->any())
    @if(old('_form') === 'manual')
        openManualCheckIn(@js(old('guest_id')), @js(old('guest_name')));
    @else
        openModal('addGuestModal');
    @endif
@endif
</script>
@endpush
@endsection
