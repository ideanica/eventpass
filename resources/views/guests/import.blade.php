@extends('layouts.app')

@section('title', __('app.guest.import_title'))
@section('page-title', __('app.guest.import_page_title'))

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.home') }}</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.index') }}">{{ __('app.nav.events') }}</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.show', $event) }}">{{ $event->name }}</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ __('app.guest.import_title') }}</span>
</nav>
@endsection

@section('content')

@php
    $impInv = $remaining['invitations'] ?? null;
    $impAtt = $remaining['attendees'] ?? null;
@endphp
<div class="card" style="margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-gauge-high" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.guest.import_remaining_title') }}</span>
    </div>
    @include('partials.usage-progress', ['rows' => array_intersect_key($remaining, array_flip(['invitations', 'attendees', 'qr_codes'])), 'compact' => true])
    <div class="locked-note" style="margin-top:14px;">
        <i class="fa-solid fa-circle-info" style="margin-right:6px;"></i>
        {!! __('app.guest.import_atomic_note') !!}
        {{ __('app.guest.import_remaining_label') }}
        @if($impInv)
            <strong>{{ number_format($impInv['remaining'] ?? 0) }}</strong> {{ __('app.guest.import_invitations_unit') }}{{ $impInv['limit'] !== null ? ' ' . __('app.guest.import_from_limit', ['limit' => number_format($impInv['limit'])]) : ' ' . __('app.guest.import_unlimited') }}
        @endif
        @if($impAtt)
            &middot; <strong>{{ number_format($impAtt['remaining'] ?? 0) }}</strong> {{ __('app.guest.import_attendees_unit') }}{{ $impAtt['limit'] !== null ? ' ' . __('app.guest.import_from_limit', ['limit' => number_format($impAtt['limit'])]) : ' ' . __('app.guest.import_unlimited') }}
        @endif
    </div>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(340px,100%),1fr));gap:20px;max-width:900px;">
    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-file-import" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.guest.import_upload_title') }}</span>
        </div>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:18px;">{{ __('app.guest.import_upload_desc') }}</p>

        <form action="{{ route('guests.import', $event) }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="form-label">{{ __('app.guest.import_csv_file') }}</label>
                <input type="file" name="csv" accept=".csv,.txt" class="form-control @error('csv') error @enderror" required>
                @error('csv')<div class="form-error">{{ $message }}</div>@enderror
            </div>
            <div style="display:flex;gap:10px;margin-top:16px;">
                <a href="{{ route('events.show', $event) }}" class="btn btn-secondary">{{ __('app.action.cancel') }}</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-upload"></i> {{ __('app.guest.import_now') }}
                </button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-header">
            <span class="card-title"><i class="fa-solid fa-circle-info" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.guest.import_format_title') }}</span>
        </div>
        <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px;">{{ __('app.guest.import_format_desc') }}</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('app.guest.import_col_column') }}</th>
                        <th>{{ __('app.guest.import_col_desc') }}</th>
                        <th>{{ __('app.guest.import_col_required') }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>1 - name</td><td>{{ __('app.guest.import_col_name') }}</td><td><span class="badge badge-red">{{ __('app.guest.import_required_yes') }}</span></td></tr>
                    <tr><td>2 - phone</td><td>{{ __('app.guest.import_col_phone') }}</td><td><span class="badge badge-gray">{{ __('app.guest.import_optional') }}</span></td></tr>
                    <tr><td>3 - email</td><td>{{ __('app.guest.import_col_email') }}</td><td><span class="badge badge-gray">{{ __('app.guest.import_optional') }}</span></td></tr>
                    <tr><td>4 - category</td><td>{{ __('app.guest.import_col_category') }}</td><td><span class="badge badge-gray">{{ __('app.guest.import_optional') }}</span></td></tr>
                    <tr><td>5 - quota</td><td>{{ __('app.guest.import_col_quota') }}{{ $event->allow_plus_one ? ', ' . __('app.guest.import_max') : ', <strong>' . __('app.guest.import_max_one') . '</strong> ' . __('app.guest.import_plus_one_off') }}</td><td><span class="badge badge-gray">{{ __('app.guest.import_optional') }}</span></td></tr>
                    <tr><td>6 - notes</td><td>{{ __('app.guest.import_col_notes') }}</td><td><span class="badge badge-gray">{{ __('app.guest.import_optional') }}</span></td></tr>
                </tbody>
            </table>
        </div>
        @unless($event->allow_plus_one)
        <div style="margin-top:10px;background:#fffbeb;border:1px solid #fcd34d;border-radius:8px;padding:10px 12px;font-size:12.5px;color:#92400e;">
            <i class="fa-solid fa-lock" style="margin-right:6px;"></i>
            {!! __('app.guest.import_no_plus_one') !!}
        </div>
        @endunless
        <div style="margin-top:14px;background:var(--page-bg);border-radius:8px;padding:12px;font-family:monospace;font-size:12px;color:var(--text-muted);">
            name,phone,email,category,quota,notes<br>
            Ahmad Fauzi,081234567890,ahmad@email.com,VIP,2,<br>
            Siti Aminah,089876543210,,Regular,1,
        </div>
        <a href="data:text/csv;charset=utf-8,name%2Cphone%2Cemail%2Ccategory%2Cquota%2Cnotes%0AAhmad%20Fauzi%2C081234567890%2Cahmad%40email.com%2CVIP%2C2%2C%0ASiti%20Aminah%2C089876543210%2C%2CRegular%2C1%2C"
            download="template-tamu.csv" class="btn btn-secondary btn-sm" style="margin-top:12px;">
            <i class="fa-solid fa-download"></i> {{ __('app.guest.import_download_template') }}
        </a>
    </div>
</div>
@endsection
