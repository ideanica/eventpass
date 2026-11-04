@extends('layouts.app')

@section('title', __('app.subscription.title'))
@section('page-title', __('app.subscription.title'))

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.home') }}</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.index') }}">{{ __('app.nav.events') }}</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.show', $event) }}">{{ $event->name }}</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ __('app.subscription.title') }}</span>
</nav>
@endsection

@section('content')

<div class="alert alert-warning" style="margin-bottom:20px;">
    <i class="fa-solid fa-circle-info"></i>
    <span>{!! __('app.subscription.intro', ['event' => $event->name, 'url' => route('plans.usage')]) !!}</span>
</div>

@include('partials.event-usage-panel', ['event' => $event, 'entitlement' => $entitlement, 'remaining' => $remaining, 'showSubscriptionLink' => false])

{{-- Detail entitlement --}}
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-file-lines" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.subscription.detail_title') }}</span>
        @include('partials.entitlement-status-badge', ['entitlement' => $entitlement])
    </div>
    <div class="card-body">
        <div class="detail-row"><span class="detail-label">{{ __('app.subscription.plan') }}</span><span>{{ $entitlement->plan_name ?: '—' }} <small class="text-muted">{{ __('app.subscription.plan_snapshot') }}</small></span></div>
        <div class="detail-row"><span class="detail-label">{{ __('app.subscription.status') }}</span><span>{{ $entitlement->statusLabel() }}</span></div>
        <div class="detail-row"><span class="detail-label">{{ __('app.subscription.activation') }}</span><span>{{ $entitlement->activated_at ? $entitlement->activated_at->translatedFormat('d F Y H.i') : __('app.subscription.not_activated') }}</span></div>
        <div class="detail-row"><span class="detail-label">{{ __('app.subscription.expiry') }}</span><span>{{ $entitlement->expires_at ? $entitlement->expires_at->translatedFormat('d F Y H.i') : __('app.subscription.permanent') }}</span></div>
        <div class="detail-row"><span class="detail-label">{{ __('app.subscription.grace') }}</span><span>{{ $entitlement->grace_ends_at ? $entitlement->grace_ends_at->translatedFormat('d F Y H.i').' ('.__('app.subscription.grace_hours', ['hours' => (int) $entitlement->grace_period_hours]).')' : '—' }}</span></div>
        <div class="detail-row"><span class="detail-label">{{ __('app.subscription.post_event') }}</span><span>{{ __('app.subscription.days_after', ['days' => (int) ($entitlement->post_event_access_duration_days ?? 7)]) }}</span></div>
        <div class="detail-row"><span class="detail-label">{{ __('app.subscription.extension') }}</span><span>{{ __('app.subscription.times', ['count' => (int) $entitlement->extended_count]) }} @if(! $entitlement->allow_extension) &middot; {{ __('app.subscription.no_extension') }} @endif</span></div>
        <div class="detail-row"><span class="detail-label">{{ __('app.subscription.payment_status') }}</span><span>{{ ucfirst($entitlement->payment_status ?? 'unknown') }} <small class="text-muted">{{ __('app.subscription.payment_admin') }}</small></span></div>
    </div>
</div>

{{-- Panitia & Staf --}}
@php $staffFeature = $entitlement->hasFeature('staff_management'); @endphp
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-people-group" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.subscription.staff_title') }}</span>
        @if($staffFeature)
            @if($staffOps['allowed'])
                <button class="btn btn-primary btn-sm" onclick="openModal('addStaffModal')">
                    <i class="fa-solid fa-user-plus"></i> {{ __('app.subscription.add_staff') }}
                </button>
            @else
                <button class="btn btn-primary btn-sm" disabled style="opacity:.5;cursor:not-allowed;" title="{{ $staffOps['message'] }}">
                    <i class="fa-solid fa-user-plus"></i> {{ __('app.subscription.add_staff') }}
                </button>
            @endif
        @endif
    </div>

    @if(! $staffFeature)
        <div class="locked-note" style="margin:16px;">
            <i class="fa-solid fa-lock" style="margin-right:6px;"></i>
            {{ __('app.subscription.staff_locked', ['plan' => $entitlement->plan_name ?: 'event']) }}
        </div>
    @elseif($staff->isEmpty())
        <div class="empty-state" style="padding:28px 0;">
            <i class="fa-solid fa-people-group"></i>
            <h3>{{ __('app.subscription.no_staff') }}</h3>
            <p>{{ __('app.subscription.no_staff_sub') }}</p>
        </div>
    @else
        <div class="table-wrap stack">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('app.staff.full_name') }}</th>
                        <th>{{ __('app.subscription.role') }}</th>
                        <th>{{ __('app.guest.email') }}</th>
                        <th>{{ __('app.guest.status') }}</th>
                        <th>{{ __('app.guest.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staff as $i => $member)
                    <tr>
                        <td class="text-muted" data-label="#">{{ $i + 1 }}</td>
                        <td data-label="{{ __('app.guest.name') }}"><strong>{{ $member->name }}</strong></td>
                        <td data-label="{{ __('app.subscription.role') }}"><span class="badge badge-blue">{{ $member->role ?: __('app.subscription.default_role') }}</span></td>
                        <td data-label="{{ __('app.guest.email') }}">{{ $member->email ?: '-' }}</td>
                        <td data-label="{{ __('app.guest.status') }}">
                            @if($member->status === \App\Models\Staff::STATUS_INVITED)
                                <span class="badge badge-orange">{{ __('app.subscription.staff_invited') }}</span>
                            @elseif($member->status === 'active')
                                <span class="badge badge-green">{{ __('app.subscription.staff_active') }}</span>
                            @else
                                <span class="badge badge-gray">{{ __('app.subscription.staff_inactive') }}</span>
                            @endif
                        </td>
                        <td data-label="{{ __('app.guest.actions') }}">
                            <div style="display:flex;gap:5px;align-items:center;justify-content:flex-end;">
                                @if($member->status === \App\Models\Staff::STATUS_INVITED && $member->invite_token)
                                    <button type="button" class="btn btn-secondary btn-xs" title="{{ __('app.subscription.copy_invite') }}"
                                        data-invite-url="{{ $member->invitationUrl() }}"
                                        onclick="copyInviteLink(this)">
                                        <i class="fa-solid fa-link"></i> {{ __('app.subscription.copy_invite') }}
                                    </button>
                                @endif
                                <button class="btn btn-secondary btn-xs"
                                    onclick='openEditStaffModal({{ json_encode(["id"=>$member->id,"name"=>$member->name,"email"=>$member->email,"role"=>$member->role,"status"=>$member->status]) }})'>
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form action="{{ route('staff.destroy', $member) }}" method="POST" style="display:inline"
                                    data-confirm="{{ __('app.subscription.delete_confirm', ['name' => $member->name]) }}" data-confirm-title="{{ __('app.subscription.delete_title') }}" data-confirm-cta="{{ __('app.guest.delete_cta') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-xs" title="{{ __('app.action.delete') }}">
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
            <span class="modal-title"><i class="fa-solid fa-user-plus" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.subscription.add_staff') }}</span>
            <button class="modal-close" onclick="closeModal('addStaffModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('staff.store', $event) }}" method="POST">
            @csrf
            <input type="hidden" name="_form" value="staff">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">{{ __('app.subscription.staff_name') }} <span style="color:red">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="{{ __('app.subscription.name_placeholder') }}" value="{{ old('name') }}" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.email') }} <span style="color:red">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="{{ __('app.subscription.email_placeholder') }}" value="{{ old('email') }}" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('app.subscription.role') }}</label>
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
                <button type="button" class="btn btn-secondary" onclick="closeModal('addStaffModal')">{{ __('app.action.cancel') }}</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> {{ __('app.subscription.add_staff') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- EDIT STAFF MODAL --}}
<div class="modal-backdrop hidden" id="editStaffModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-pen" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.subscription.edit_staff') }}</span>
            <button class="modal-close" onclick="closeModal('editStaffModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editStaffForm" method="POST">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">{{ __('app.subscription.staff_name') }} <span style="color:red">*</span></label>
                    <input type="text" name="name" id="editStaffName" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.email') }}</label>
                        <input type="email" name="email" id="editStaffEmail" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('app.subscription.role') }}</label>
                        <input type="text" name="role" id="editStaffRole" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">{{ __('app.guest.status') }}</label>
                    <select name="status" id="editStaffStatus" class="form-control">
                        <option value="invited">{{ __('app.subscription.staff_invited') }}</option>
                        <option value="active">{{ __('app.subscription.staff_active') }}</option>
                        <option value="inactive">{{ __('app.subscription.staff_inactive') }}</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editStaffModal')">{{ __('app.action.cancel') }}</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> {{ __('app.action.save') }}</button>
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
        btn.innerHTML = '<i class="fa-solid fa-check"></i> @json(__('app.subscription.copied'))';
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
