@extends('layouts.app')

@section('title', 'Kelola User')
@section('page-title', 'Kelola User')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Users</span>
</nav>
@endsection

@section('topbar-actions')
    <button type="button" onclick="openCreateModal()" class="btn btn-primary btn-sm" title="Tambah Akun">
        <i class="fa-solid fa-user-plus"></i> Tambah Akun
    </button>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-users-gear" style="color:var(--primary);margin-right:8px;"></i>Daftar Akun</span>
        <span class="form-hint">Akun admin adalah akun sistem — tidak dapat diubah atau dihapus dari halaman ini.</span>
    </div>

    <div class="table-wrap stack">
        <table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Plan default</th>
                    <th>Undangan (total lintas event)</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                    @php
                        $usedCount = $used[$user->id] ?? 0;
                        $refLimit = $user->isAdmin() ? null : $user->plan?->limit('max_invitations');
                    @endphp
                    <tr>
                        <td style="font-weight:600;color:var(--text);" data-label="Nama">{{ $user->name }}</td>
                        <td style="color:var(--text-muted);font-size:13px;" data-label="Email">{{ $user->email }}</td>
                        <td data-label="Role">
                            <span class="badge {{ $user->isAdmin() ? 'badge-blue' : 'badge-gray' }}">{{ $user->isAdmin() ? 'Admin' : 'User' }}</span>
                        </td>
                        <td data-label="Plan default">
                            @if($user->isAdmin())
                                —
                            @else
                                {{ $user->plan?->name ?? '—' }}
                                <div style="font-size:11px;color:var(--text-muted);">preferensi saat dibuat admin</div>
                            @endif
                        </td>
                        <td data-label="Undangan">
                            @if($user->isAdmin())
                                Akses penuh
                            @else
                                {{ number_format($usedCount) }}
                                @if($refLimit !== null)
                                    <div style="font-size:11px;color:var(--text-muted);">batas aktif per event (default {{ number_format($refLimit) }})</div>
                                @endif
                            @endif
                        </td>
                        <td style="text-align:right;white-space:nowrap;" data-label="Aksi">
                            @unless($user->isAdmin())
                                <button type="button" class="btn btn-secondary btn-xs" title="Ubah akun member"
                                    data-edit-id="{{ $user->id }}"
                                    data-edit-url="{{ route('admin.users.update', $user) }}"
                                    data-edit-name="{{ $user->name }}"
                                    data-edit-email="{{ $user->email }}"
                                    data-edit-plan="{{ $user->plan_id ?? '' }}"
                                    onclick="openEditModal(this)">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                @if($user->id !== auth()->id())
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST" style="display:inline;" data-confirm="Hapus akun {{ $user->name }}? Semua event &amp; tamunya ikut terhapus." data-confirm-title="Hapus Akun" data-confirm-cta="Hapus Permanen">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-xs" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                @endif
                            @else
                                <span class="badge badge-gray" title="Akun sistem"><i class="fa-solid fa-lock"></i> Dikunci</span>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- ===== MODAL: TAMBAH AKUN ===== --}}
<div class="modal-backdrop hidden" id="createUserModal">
    <div class="modal" style="max-width:560px;">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-user-plus" style="color:var(--primary);margin-right:8px;"></i>Tambah Akun</span>
            <button class="modal-close" onclick="closeModal('createUserModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('admin.users.store') }}" method="POST">
            @csrf
            <input type="hidden" name="_form" value="create">
            <div class="form-grid" style="padding:4px 20px 8px;">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap <span style="color:red">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') error @enderror" value="{{ old('name') }}" required>
                    @error('name')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Email <span style="color:red">*</span></label>
                    <input type="email" name="email" class="form-control @error('email') error @enderror" value="{{ old('email') }}" required>
                    @error('email')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Role <span style="color:red">*</span></label>
                        <select name="role" id="createRole" class="form-control">
                            <option value="user" {{ old('role', 'user') === 'user' ? 'selected' : '' }}>User biasa (member)</option>
                            <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                        </select>
                        <span class="form-hint">Hati-hati: akun admin yang baru dibuat juga terkunci dari perubahan.</span>
                    </div>
                    <div class="form-group" id="createPlanGroup">
                        <label class="form-label">Plan Default</label>
                        <select name="plan_id" id="createPlan" class="form-control">
                            <option value="">— Tanpa plan —</option>
                            @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" {{ (int) old('plan_id') === $plan->id ? 'selected' : '' }}>
                                {{ $plan->name }} ({{ $plan->max_invitations === null ? 'tanpa batas' : number_format($plan->max_invitations).' undangan' }})
                            </option>
                            @endforeach
                        </select>
                        <span class="form-hint">Preferensi batas saat admin membuat event — penegakan tetap per event.</span>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Password <span style="color:red">*</span></label>
                    <input type="password" name="password" class="form-control @error('password') error @enderror" placeholder="Min 8 karakter" required autocomplete="new-password">
                    @error('password')<div class="form-error">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('createUserModal')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Buat Akun</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== MODAL: UBAH AKUN MEMBER ===== --}}
<div class="modal-backdrop hidden" id="editUserModal">
    <div class="modal" style="max-width:560px;">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-user-pen" style="color:var(--primary);margin-right:8px;"></i>Ubah Akun Member</span>
            <button class="modal-close" onclick="closeModal('editUserModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editUserForm" action="" method="POST">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form" value="edit">
            <input type="hidden" name="edit_id" id="editId" value="{{ old('_form') === 'edit' ? old('edit_id') : '' }}">
            <div class="form-grid" style="padding:4px 20px 8px;">
                <div class="form-group">
                    <label class="form-label">Nama Lengkap <span style="color:red">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') error @enderror" value="{{ old('_form') === 'edit' ? old('name') : '' }}" required>
                    @error('name')<div class="form-error" id="editNameError">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Email <span style="color:red">*</span></label>
                    <input type="email" name="email" class="form-control @error('email') error @enderror" value="{{ old('_form') === 'edit' ? old('email') : '' }}" required>
                    @error('email')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">Password Baru</label>
                    <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak diubah" autocomplete="new-password">
                    @if(old('_form') === 'edit')
                        <span class="form-hint">@error('password'){{ $message }}@enderror</span>
                    @else
                        <span class="form-hint">Kosongkan jika tidak ingin mengganti password.</span>
                    @endif
                </div>
                <div class="form-group">
                    <label class="form-label">Plan Default</label>
                    <select name="plan_id" id="editPlan" class="form-control">
                        <option value="">— Tanpa plan —</option>
                        @foreach($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }} ({{ $plan->max_invitations === null ? 'tanpa batas' : number_format($plan->max_invitations).' undangan' }})</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editUserModal')">Batal</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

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
    backdrop.addEventListener('click', function (e) {
        if (e.target === this) closeModal(this.id);
    });
});

function openCreateModal() {
    openModal('createUserModal');
}

function openEditModal(btn) {
    const form = document.getElementById('editUserForm');
    form.action = btn.dataset.editUrl;
    document.getElementById('editId').value = btn.dataset.editId;
    form.querySelector('input[name="name"]').value = btn.dataset.editName;
    form.querySelector('input[name="email"]').value = btn.dataset.editEmail;
    form.querySelector('input[name="password"]').value = '';
    if (window.jQuery) {
        jQuery('#editPlan').val(btn.dataset.editPlan || '').trigger('change');
    } else {
        document.getElementById('editPlan').value = btn.dataset.editPlan || '';
    }
    openModal('editUserModal');
}

// Role admin tidak memakai plan — kunci pilihan plan.
function syncCreatePlanLock() {
    const role = document.getElementById('createRole').value;
    const plan = document.getElementById('createPlan');
    if (window.jQuery) {
        jQuery(plan).prop('disabled', role === 'admin').trigger('change');
    } else {
        plan.disabled = role === 'admin';
    }
    document.getElementById('createPlanGroup').style.opacity = role === 'admin' ? '.55' : '';
}
document.getElementById('createRole').addEventListener('change', syncCreatePlanLock);
syncCreatePlanLock();

// Buka kembali modal yang benar bila validasi gagal.
@if($errors->any())
    @if(old('_form') === 'edit')
        (function () {
            const id = document.getElementById('editId').value;
            if (id) {
                const form = document.getElementById('editUserForm');
                // Ambil URL dari tombol edit yang sesuai, atau bangun dari id
                const btn = document.querySelector('[data-edit-id="' + id + '"]');
                form.action = btn ? btn.dataset.editUrl : (form.dataset.baseUrl || '/admin/users/' + id);
                if (window.jQuery) {
                    jQuery('#editPlan').val('{{ old('plan_id') }}').trigger('change');
                }
                openModal('editUserModal');
            }
        })();
    @else
        openCreateModal();
        syncCreatePlanLock();
    @endif
@endif
</script>
@endpush
