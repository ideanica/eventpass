@extends('layouts.app')

@section('title', $event->name)
@section('page-title', $event->name)

@section('topbar-actions')
    @if($entitlement?->hasFeature('qr_scanner'))
        <a href="{{ route('events.scanner', $event) }}" class="btn btn-success btn-sm" title="{{ __('app.event.scanner') }}">
            <i class="fa-solid fa-qrcode"></i> {{ __('app.event.scanner') }}
        </a>
    @else
        <span class="btn btn-success btn-sm" style="opacity:.5;cursor:not-allowed;" title="{{ __('app.guest.scanner_disabled') }}">
            <i class="fa-solid fa-qrcode"></i> {{ __('app.event.scanner') }}
        </span>
    @endif
    <a href="{{ route('events.edit', $event) }}" class="btn btn-secondary btn-sm" title="{{ __('app.action.edit') }}">
        <i class="fa-solid fa-pen"></i> {{ __('app.action.edit') }}
    </a>
@endsection

@push('styles')
<style>
/* ===== GUEST TABLE TOOLBAR ===== */
.guest-toolbar {
    display: flex; align-items: center; gap: 6px;
    padding: 10px 16px 10px;
    border-bottom: 1px solid var(--border);
    background: var(--page-bg);
    flex-wrap: wrap;
}
/* Semua elemen toolbar: tinggi 32px seragam */
.guest-toolbar .form-control,
.guest-toolbar .btn,
.guest-toolbar .select2-container--default .select2-selection--single {
    height: 32px !important;
}
.guest-toolbar .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 30px !important;
    font-size: 13px !important;
}
.guest-toolbar .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 30px !important;
}
.guest-toolbar .btn { padding: 0 10px; font-size: 13px; }
.guest-toolbar .tb-divider { width: 1px; height: 20px; background: var(--border); flex-shrink: 0; }
.guest-toolbar .tb-select { min-width: 140px; max-width: 180px; }

/* Mobile: sembunyikan toolbar, tampilkan 1 tombol */
.tb-mobile-toggle { display: none; }
@media (max-width: 768px) {
    .guest-toolbar-desktop { display: none !important; }
    .tb-mobile-toggle { display: inline-flex; }
}

/* Mobile filter panel */
.guest-filter-panel {
    display: none;
    padding: 12px 16px 4px;
    border-bottom: 1px solid var(--border);
    background: var(--page-bg);
}
.guest-filter-panel.open { display: block; }
.gfp-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px; }
#guestTable { min-width: 720px; }
@media (max-width: 768px) { #guestTable { min-width: 0; } }
.gfp-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: var(--text-muted); margin-bottom: 5px; }

/* ===== GUEST LIST: kartu lipat di mobile/tablet ===== */
.guest-toggle-icon { display: none; }
@media (max-width: 1024px) {
    #guestTable { min-width: 0; }
    .guest-list.table-wrap { overflow: visible; }
    .guest-list table { display: block; }
    .guest-list thead { display: none; }
    .guest-list tbody { display: block; }
    .guest-list tr.guest-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        grid-template-areas: "name qr";
        align-items: center;
        column-gap: 10px;
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: 12px;
        margin-bottom: 10px;
        padding: 2px 14px;
        box-shadow: var(--shadow);
    }
    .guest-list tr.guest-row:hover td { background: transparent; }
    .guest-list tr.guest-row td { display: none; padding: 0; border: none; }
    .guest-list tr.guest-row td.guest-cell-name {
        grid-area: name;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 0;
        text-align: left;
        cursor: pointer;
        outline: none;
        -webkit-tap-highlight-color: transparent;
    }
    .guest-list tr.guest-row td.guest-cell-name:focus-visible {
        box-shadow: inset 0 0 0 2px var(--primary);
        border-radius: 8px;
    }
    .guest-list tr.guest-row td.guest-cell-name::before { display: none; }
    .guest-list tr.guest-row .guest-name-block { flex: 1; min-width: 0; text-align: left; }
    .guest-list tr.guest-row .guest-name-block strong { display: block; overflow-wrap: anywhere; }
    .guest-list tr.guest-row .guest-name-block small { display: none; }
    .guest-list .guest-toggle-icon {
        display: inline-block;
        margin-left: auto;
        font-size: 12px;
        color: var(--text-muted);
        transition: transform .2s ease;
    }
    .guest-list tr.guest-row.expanded .guest-toggle-icon { transform: rotate(180deg); }
    .guest-list tr.guest-row.expanded .guest-name-block small {
        display: block;
        margin-top: 3px;
        font-size: 12px;
        color: var(--text-muted);
        overflow-wrap: anywhere;
    }
    .guest-list tr.guest-row td.guest-cell-qr {
        grid-area: qr;
        display: flex;
        align-items: center;
        justify-content: flex-end;
    }
    .guest-list tr.guest-row td.guest-cell-qr::before { display: none; }
    .guest-list tr.guest-row td.guest-cell-qr .qr-btn-text { display: none; }
    .guest-list tr.guest-row td.guest-cell-detail { display: none; }
    .guest-list tr.guest-row.expanded td.guest-cell-detail {
        grid-column: 1 / -1;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 14px;
        padding: 10px 0;
        border-top: 1px solid #f2f4f6;
        font-size: 13px;
        text-align: right;
    }
    .guest-list tr.guest-row.expanded td.guest-cell-detail::before {
        content: attr(data-label);
        font-size: 10.5px;
        font-weight: 700;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: .4px;
        flex: 0 0 auto;
        text-align: left;
    }
    .guest-list tr.guest-row.expanded td.guest-cell-actions { border-top: none; padding-top: 4px; }
    html.dark .guest-list tr.guest-row.expanded td.guest-cell-detail { border-top-color: #232f43; }
}
</style>
@endpush

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.home') }}</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.index') }}">{{ __('app.nav.events') }}</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ $event->name }}</span>
</nav>
@endsection


@section('content')
@php
    // Gerbang tampilan mengikuti keputusan terpusat (fitur paket + status entitlement),
    // jadi aksi yang tidak diizinkan tidak ditawarkan, bukan hanya ditolak setelah diklik.
    $canQr = (bool) ($ops['qr']['allowed'] ?? false);
    $canManualCheckin = (bool) ($ops['manual_checkin']['allowed'] ?? false);
    $allowPlusOne = (bool) ($event->allow_plus_one ?? false);
    $maxQuota = $allowPlusOne ? 99 : 1;
@endphp
{{-- Panel paket & pemakaian (Phase 4) --}}
@if($entitlement)
    @include('partials.event-usage-panel', ['event' => $event, 'entitlement' => $entitlement, 'remaining' => $remaining])
@else
    <div class="card" style="margin-bottom:20px;">
        <div class="card-title">{{ __('app.event.no_package_title') }}</div>
        <p style="font-size:13px;color:var(--text-muted);margin-top:8px;">{{ __('app.event.no_package_desc') }}</p>
    </div>
@endif

{{-- Main card --}}
<div class="card">
    {{-- ===== CARD HEADER: title + Tambah Tamu ===== --}}
    <div class="card-header">
        <span class="card-title">
            <i class="fa-solid fa-users" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.guest.list') }}
            @if(!$guests->isEmpty())
                <span style="font-size:13px;font-weight:400;color:var(--text-muted);margin-left:6px;">({{ $guests->count() }})</span>
            @endif
        </span>
        <div style="display:flex;align-items:center;gap:6px;">
            {{-- Mobile: satu tombol untuk semua --}}
            <button type="button" class="btn btn-secondary btn-sm tb-mobile-toggle" id="tbMobileToggle" onclick="toggleGuestFilterPanel()">
                <i class="fa-solid fa-sliders" id="tbMobileIcon"></i> {{ __('app.action.filter') }}
                <span id="tbActiveDot" class="badge badge-blue" style="display:none;font-size:10px;padding:2px 6px;margin-left:2px;">•</span>
            </button>
            {{-- Tambah Tamu — selalu terlihat --}}
            @if($ops['guest']['allowed'])
                <button class="btn btn-primary btn-sm" onclick="openModal('addGuestModal')">
                    <i class="fa-solid fa-user-plus"></i> {{ __('app.guest.add') }}
                </button>
            @else
                <button class="btn btn-primary btn-sm" disabled style="opacity:.5;cursor:not-allowed;" title="{{ $ops['guest']['message'] }}">
                    <i class="fa-solid fa-user-plus"></i> {{ __('app.guest.add') }}
                </button>
            @endif
        </div>
    </div>

    {{-- ===== SUB-TOOLBAR: filter + lainnya (desktop) ===== --}}
    <div class="guest-toolbar guest-toolbar-desktop">
        {{-- Filter: check-in status --}}
        <select id="filterStatus" onchange="filterGuests()" class="form-control tb-select" data-select2="off"
            style="height:32px;border:1px solid var(--border);border-radius:8px;font-size:13px;padding:0 10px;background:var(--white);color:var(--text);">
            <option value="">{{ __('app.guest.filter_all_checkin') }} ({{ __('app.guest.filter_checkin') }})</option>
            <option value="checked_in">{{ __('app.checkin.done') }}</option>
            <option value="not_checked_in">{{ __('app.checkin.not_yet') }}</option>
        </select>

        {{-- Filter: RSVP status --}}
        <select id="filterRsvp" onchange="filterGuests()" class="form-control tb-select" data-select2="off"
            style="height:32px;border:1px solid var(--border);border-radius:8px;font-size:13px;padding:0 10px;background:var(--white);color:var(--text);">
            <option value="">{{ __('app.guest.filter_all_rsvp') }} (RSVP)</option>
            <option value="attending">{{ __('app.rsvp.attending') }}</option>
            <option value="pending">{{ __('app.rsvp.pending') }}</option>
            <option value="declined">{{ __('app.rsvp.declined') }}</option>
        </select>

        <button type="button" class="btn btn-secondary btn-sm" onclick="resetFilters()" id="resetFilterBtn" style="display:none;">
            <i class="fa-solid fa-rotate-left"></i>
        </button>

        <div class="tb-divider"></div>

        {{-- "Lainnya" dropdown --}}
        <div class="um-wrap" data-dropdown>
            <button type="button" class="btn btn-secondary btn-sm" aria-haspopup="menu" aria-expanded="false">
                <i class="fa-solid fa-ellipsis-vertical"></i> {{ __('app.guest.more') }}
            </button>
            <div class="um-menu" role="menu" style="width:220px;right:0;left:auto;">
                @if($entitlement?->hasFeature('guest_export'))
                    <a href="{{ route('guests.export', $event) }}" role="menuitem" class="um-item">
                        <i class="fa-solid fa-file-csv"></i> {{ __('app.action.export') }}
                    </a>
                @endif
                @if($entitlement?->hasFeature('attendance_reports'))
                    <a href="{{ route('events.reports', $event) }}" role="menuitem" class="um-item">
                        <i class="fa-solid fa-chart-column"></i> {{ __('app.guest.report') }}
                    </a>
                @endif
                @if($ops['import']['allowed'])
                    <a href="{{ route('guests.import.form', $event) }}" role="menuitem" class="um-item">
                        <i class="fa-solid fa-file-import"></i> {{ __('app.action.import') }}
                    </a>
                @else
                    <span class="um-item" role="menuitem" style="opacity:.5;cursor:not-allowed;" title="{{ $ops['import']['message'] }}">
                        <i class="fa-solid fa-file-import"></i> {{ __('app.action.import') }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- ===== MOBILE FILTER PANEL ===== --}}
    <div class="guest-filter-panel" id="guestFilterPanel">
        <div class="gfp-grid">
            <div>
                <div class="gfp-label">{{ __('app.guest.filter_checkin') }}</div>
                <select id="filterStatusMobile" onchange="syncAndFilter('filterStatus', this.value)"
                    class="form-control" style="height:36px;font-size:13px;">
                    <option value="">{{ __('app.guest.filter_all_checkin') }}</option>
                    <option value="checked_in">{{ __('app.checkin.done') }}</option>
                    <option value="not_checked_in">{{ __('app.checkin.not_yet') }}</option>
                </select>
            </div>
            <div>
                <div class="gfp-label">RSVP</div>
                <select id="filterRsvpMobile" onchange="syncAndFilter('filterRsvp', this.value)"
                    class="form-control" style="height:36px;font-size:13px;">
                    <option value="">{{ __('app.guest.filter_all_rsvp') }}</option>
                    <option value="attending">{{ __('app.rsvp.attending') }}</option>
                    <option value="pending">{{ __('app.rsvp.pending') }}</option>
                    <option value="declined">{{ __('app.rsvp.declined') }}</option>
                </select>
            </div>
        </div>

        {{-- Menu item gaya "lainnya" di mobile --}}
        <div style="display:flex;gap:6px;flex-wrap:wrap;padding-bottom:10px;">
            @if($entitlement?->hasFeature('guest_export'))
                <a href="{{ route('guests.export', $event) }}" class="btn btn-secondary btn-xs">
                    <i class="fa-solid fa-file-csv"></i> {{ __('app.action.export') }}
                </a>
            @endif
            @if($entitlement?->hasFeature('attendance_reports'))
                <a href="{{ route('events.reports', $event) }}" class="btn btn-secondary btn-xs">
                    <i class="fa-solid fa-chart-column"></i> {{ __('app.guest.report') }}
                </a>
            @endif
            @if($ops['import']['allowed'])
                <a href="{{ route('guests.import.form', $event) }}" class="btn btn-secondary btn-xs">
                    <i class="fa-solid fa-file-import"></i> {{ __('app.action.import') }}
                </a>
            @endif
            <button type="button" class="btn btn-secondary btn-xs" onclick="resetFilters()">
                <i class="fa-solid fa-rotate-left"></i> {{ __('app.action.reset') }}
            </button>
        </div>
    </div>

    @if($guests->isEmpty())
        <div class="empty-state">
            <i class="fa-solid fa-user-plus"></i>
            <h3>{{ __('app.guest.empty') }}</h3>
            <p>{{ __('app.guest.empty_sub') }}</p>
        </div>
    @else
        <div class="table-wrap stack guest-list">
            <table id="guestTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('app.guest.name') }}</th>
                        <th>{{ __('app.guest.category') }}</th>
                        <th>{{ __('app.guest.rsvp') }}</th>
                        <th>{{ __('app.guest.quota') }}</th>
                        <th>{{ __('app.guest.qr') }}</th>
                        <th>{{ __('app.guest.status') }}</th>
                        <th>{{ __('app.guest.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($guests as $i => $guest)
                    <tr class="guest-row"
                        data-status="{{ $guest->check_in_status }}"
                        data-rsvp="{{ $guest->rsvp_status }}">
                        <td class="text-muted" data-label="#">{{ $i + 1 }}</td>
                        <td class="guest-cell-name" data-label="{{ __('app.guest.name') }}">
                            <div class="guest-name-block">
                                <strong>{{ $guest->name }}</strong>
                                <small>{{ $guest->phone ?: ($guest->email ?: '-') }}</small>
                            </div>
                            <i class="fa-solid fa-chevron-down guest-toggle-icon" aria-hidden="true"></i>
                        </td>
                        <td class="guest-cell-detail" data-label="{{ __('app.guest.category') }}"><span class="badge badge-blue">{{ $guest->category }}</span></td>
                        <td class="guest-cell-detail" data-label="{{ __('app.guest.rsvp') }}">
                            @php
                                [$rsvpClass, $rsvpIcon, $rsvpKey] = match ($guest->rsvp_status) {
                                    'attending' => ['badge-green', 'fa-circle-check', 'rsvp.attending'],
                                    'declined' => ['badge-red', 'fa-circle-xmark', 'rsvp.declined'],
                                    default => ['badge-orange', 'fa-clock', 'rsvp.pending'],
                                };
                            @endphp
                            <span class="badge {{ $rsvpClass }}"><i class="fa-solid {{ $rsvpIcon }}"></i> {{ __('app.'.$rsvpKey) }}</span>
                        </td>
                        <td class="guest-cell-detail" data-label="{{ __('app.guest.quota') }}">{{ $guest->quota }} {{ __('app.guest.quota_unit') }}</td>
                        <td class="guest-cell-qr" data-label="{{ __('app.guest.qr') }}">
                            @if($canQr)
                                <button class="btn btn-secondary btn-xs"
                                    title="{{ __('app.guest.view_qr') }}" aria-label="{{ __('app.guest.view_qr') }}"
                                    onclick="showQr({{ $guest->id }}, '{{ addslashes($guest->name) }}', '{{ route('guests.qr', $guest) }}', '{{ route('guests.downloadQr', $guest) }}', '{{ route('guest.public', $guest->qr_token) }}')">
                                    <i class="fa-solid fa-qrcode"></i> <span class="qr-btn-text">{{ __('app.guest.view_qr') }}</span>
                                </button>
                            @else
                                <span class="btn btn-secondary btn-xs" style="opacity:.5;cursor:not-allowed;" title="{{ $ops['qr']['message'] ?: __('app.guest.qr_disabled') }}">
                                    <i class="fa-solid fa-qrcode"></i> <span class="qr-btn-text">{{ __('app.guest.view_qr') }}</span>
                                </span>
                            @endif
                        </td>
                        <td class="guest-cell-detail" data-label="{{ __('app.guest.status') }}">
                            @if($guest->check_in_status === 'checked_in')
                                <span class="badge badge-green"><i class="fa-solid fa-circle-check"></i> {{ __('app.checkin.done') }}</span>
                            @else
                                <span class="badge badge-gray"><i class="fa-solid fa-clock"></i> {{ __('app.checkin.not_yet') }}</span>
                            @endif
                        </td>
                        <td class="guest-cell-detail guest-cell-actions" data-label="{{ __('app.guest.actions') }}">
                            <div style="display:flex;gap:5px;flex-wrap:wrap;justify-content:flex-end;">
                                @if($guest->check_in_status !== 'checked_in')
                                    @if($canManualCheckin)
                                        <button type="button" class="btn btn-success btn-xs" title="{{ __('app.guest.checkin_manual') }}"
                                            onclick="openManualCheckIn({{ $guest->id }}, '{{ addslashes($guest->name) }}')">
                                            <i class="fa-solid fa-check"></i>
                                        </button>
                                    @else
                                        <span class="btn btn-success btn-xs" style="opacity:.5;cursor:not-allowed;" title="{{ $ops['manual_checkin']['message'] ?: __('app.guest.manual_disabled') }}">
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
                                        data-confirm="{{ __('app.guest.delete_confirm', ['name' => $guest->name]) }}" data-confirm-title="{{ __('app.guest.delete_title') }}" data-confirm-cta="{{ __('app.guest.delete_cta') }}">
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
            <span class="modal-title"><i class="fa-solid fa-user-plus" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.guest.add_title') }}</span>
            <button class="modal-close" onclick="closeModal('addGuestModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form action="{{ route('guests.store', $event) }}" method="POST">
            @csrf
            <input type="hidden" name="_form" value="guest">
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">{{ __('app.guest.name') }} <span style="color:red">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="{{ __('app.guest.name_placeholder') }}" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.phone') }}</label>
                        <input type="text" name="phone" class="form-control" placeholder="{{ __('app.guest.phone_placeholder') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.email') }}</label>
                        <input type="email" name="email" class="form-control" placeholder="{{ __('app.guest.email_placeholder') }}">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.category') }}</label>
                        <select name="category" class="form-control">
                            @foreach(['Regular','VIP','VVIP','Keluarga','Family','Friends','Rekan Kerja','Corporate','Lainnya'] as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.quota_label') }}</label>
                        @if($allowPlusOne)
                            <input type="number" name="quota" class="form-control" value="1" min="1" max="99">
                            <span class="form-hint">{{ __('app.guest.quota_plus_one') }}</span>
                        @else
                            <input type="number" name="quota" class="form-control" value="1" min="1" max="1" readonly style="background:var(--page-bg);cursor:not-allowed;">
                            <span class="form-hint"><i class="fa-solid fa-lock" style="font-size:10px;margin-right:3px;"></i>{{ __('app.guest.quota_locked') }}</span>
                        @endif
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.rsvp_label') }}</label>
                        <select name="rsvp_status" class="form-control">
                            <option value="pending">{{ __('app.guest.rsvp_pending_desc') }}</option>
                            <option value="attending">{{ __('app.guest.rsvp_attending_desc') }}</option>
                            <option value="declined">{{ __('app.guest.rsvp_declined_desc') }}</option>
                        </select>
                        <span class="form-hint">{{ __('app.guest.rsvp_hint') }}</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.notes') }}</label>
                        <input type="text" name="notes" class="form-control" placeholder="{{ __('app.guest.notes_placeholder') }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addGuestModal')">{{ __('app.action.cancel') }}</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> {{ __('app.guest.add') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- MANUAL CHECK-IN MODAL (wajib alasan) --}}
<div class="modal-backdrop hidden" id="manualCheckInModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-hand" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.guest.checkin_manual') }}</span>
            <button class="modal-close" onclick="closeModal('manualCheckInModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="manualCheckInForm" method="POST" action="">
            @csrf
            <input type="hidden" name="_form" value="manual">
            <input type="hidden" name="guest_id" id="manualGuestId">
            <input type="hidden" name="guest_name" id="manualGuestName">
            <div class="form-grid">
                <p style="font-size:14px;margin:0;">
                    {{ __('app.guest.manual_desc') }}
                    <strong id="manualGuestLabel" style="color:var(--primary);">{{ __('app.guest.manual_guest_label') }}</strong>.
                </p>
                <div class="form-group">
                    <label class="form-label">{{ __('app.guest.manual_reason') }} <span style="color:red">*</span></label>
                    <textarea name="reason" id="manualReason" class="form-control" rows="3" minlength="5" maxlength="500" required
                        placeholder="{{ __('app.guest.manual_reason_placeholder') }}">{{ old('reason') }}</textarea>
                    @error('reason')
                        <div style="font-size:12px;color:var(--danger);margin-top:6px;">{{ $message }}</div>
                    @enderror
                    <span class="form-hint">{{ __('app.guest.manual_reason_hint') }}</span>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('manualCheckInModal')">{{ __('app.action.cancel') }}</button>
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-circle-check"></i> {{ __('app.guest.manual_confirm') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- EDIT GUEST MODAL --}}
<div class="modal-backdrop hidden" id="editGuestModal">
    <div class="modal">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-pen" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.guest.edit') }}</span>
            <button class="modal-close" onclick="closeModal('editGuestModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <form id="editGuestForm" method="POST">
            @csrf
            @method('PUT')
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">{{ __('app.guest.name') }} <span style="color:red">*</span></label>
                    <input type="text" name="name" id="editName" class="form-control" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.phone') }}</label>
                        <input type="text" name="phone" id="editPhone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.email') }}</label>
                        <input type="email" name="email" id="editEmail" class="form-control">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.category') }}</label>
                        <select name="category" id="editCategory" class="form-control">
                            @foreach(['Regular','VIP','VVIP','Keluarga','Family','Friends','Rekan Kerja','Corporate','Lainnya'] as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('app.guest.quota_label') }}</label>
                        @if($allowPlusOne)
                            <input type="number" name="quota" id="editQuota" class="form-control" min="1" max="99">
                            <span class="form-hint">{{ __('app.guest.quota_plus_one') }}</span>
                        @else
                            <input type="number" name="quota" id="editQuota" class="form-control" min="1" max="1" readonly style="background:var(--page-bg);cursor:not-allowed;">
                            <span class="form-hint"><i class="fa-solid fa-lock" style="font-size:10px;margin-right:3px;"></i>{{ __('app.guest.quota_locked') }}</span>
                        @endif
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">{{ __('app.guest.rsvp_label') }}</label>
                    <select name="rsvp_status" id="editRsvpStatus" class="form-control">
                        <option value="pending">{{ __('app.guest.rsvp_pending_opt') }}</option>
                        <option value="attending">{{ __('app.guest.rsvp_attending_opt') }}</option>
                        <option value="declined">{{ __('app.guest.rsvp_declined_opt') }}</option>
                    </select>
                    <span class="form-hint">{{ __('app.guest.rsvp_status_hint') }}</span>
                </div>
                <div class="form-group">
                    <label class="form-label">{{ __('app.guest.notes') }}</label>
                    <textarea name="notes" id="editNotes" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editGuestModal')">{{ __('app.action.cancel') }}</button>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> {{ __('app.action.save') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- QR CODE MODAL --}}
<div class="modal-backdrop hidden" id="qrModal">
    <div class="modal" style="text-align:center;max-width:400px;">
        <div class="modal-header">
            <span class="modal-title"><i class="fa-solid fa-qrcode" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.guest.qr_title') }}</span>
            <button class="modal-close" onclick="closeModal('qrModal')"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <p id="qrGuestName" style="font-size:16px;font-weight:700;margin-bottom:4px;color:var(--text);"></p>
        <p style="font-size:12px;color:var(--text-muted);margin-bottom:20px;">{{ __('app.guest.qr_subtitle') }}</p>
        <div style="display:flex;justify-content:center;margin-bottom:16px;">
            <div class="qr-box">
                <img id="qrImage" src="" alt="QR Code" style="width:220px;height:220px;display:block;">
            </div>
        </div>
        <p id="qrLink" style="font-size:11px;color:var(--text-light);word-break:break-all;margin-bottom:16px;"></p>
        <div class="modal-footer" style="justify-content:center;">
            <a id="qrDownload" href="#" download class="btn btn-secondary btn-sm">
                <i class="fa-solid fa-download"></i> {{ __('app.guest.qr_download') }}
            </a>
            <a id="qrPrintLink" href="#" target="_blank" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-print"></i> {{ __('app.guest.qr_print') }}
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
    // Jika quota dikunci (allow_plus_one = false), paksa ke 1
    const quotaInput = document.getElementById('editQuota');
    quotaInput.value = quotaInput.hasAttribute('readonly') ? 1 : quota;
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

// Mobile/tablet: klik nama tamu untuk buka/tutup detail.
const guestMobileQuery = window.matchMedia('(max-width: 1024px)');
const guestNameCells = document.querySelectorAll('#guestTable .guest-cell-name');

guestNameCells.forEach(cell => {
    const toggle = () => {
        if (!guestMobileQuery.matches) return;
        const row = cell.closest('tr');
        const expanded = row.classList.toggle('expanded');
        cell.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    };
    cell.addEventListener('click', toggle);
    cell.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            toggle();
        }
    });
});

// Atribut aksesibilitas hanya relevan saat kartu lipat aktif (mobile/tablet).
function syncGuestNameA11y() {
    guestNameCells.forEach(cell => {
        const row = cell.closest('tr');
        if (guestMobileQuery.matches) {
            cell.setAttribute('role', 'button');
            cell.setAttribute('tabindex', '0');
        } else {
            cell.removeAttribute('role');
            cell.removeAttribute('tabindex');
            cell.removeAttribute('aria-expanded');
            row.classList.remove('expanded');
        }
    });
}
syncGuestNameA11y();
if (guestMobileQuery.addEventListener) guestMobileQuery.addEventListener('change', syncGuestNameA11y);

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
    // Update active badge indicator + reset button visibility
    const hasFilter = status || rsvp;
    const badge = document.getElementById('tbActiveDot');
    if (badge) badge.style.display = hasFilter ? '' : 'none';
    const resetBtn = document.getElementById('resetFilterBtn');
    if (resetBtn) resetBtn.style.display = hasFilter ? '' : 'none';
}

function toggleGuestFilterPanel() {
    const panel = document.getElementById('guestFilterPanel');
    const btn   = document.getElementById('tbMobileToggle');
    const open  = panel.classList.toggle('open');
    const icon  = btn.querySelector('#tbMobileIcon');
    if (icon) icon.className = open ? 'fa-solid fa-xmark' : 'fa-solid fa-sliders';
}

function syncAndFilter(targetId, value) {
    const target = document.getElementById(targetId);
    if (target) {
        target.value = value;
        if (window.jQuery && jQuery(target).hasClass('select2-hidden-accessible')) {
            jQuery(target).val(value).trigger('change');
        }
    }
    filterGuests();
}

function resetFilters() {
    ['filterStatus','filterRsvp','filterStatusMobile','filterRsvpMobile'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.value = '';
        if (window.jQuery && jQuery(el).hasClass('select2-hidden-accessible')) {
            jQuery(el).val('').trigger('change');
        }
    });
    filterGuests();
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
