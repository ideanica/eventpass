@extends('layouts.app')

@section('title', __('app.nav.scanner'))
@section('page-title', __('app.nav.scanner'))

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-qrcode" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.staff.my_events') }}</span>
    </div>

    @if($staffRows->isEmpty())
        <div class="empty-state">
            <i class="fa-solid fa-people-group"></i>
            <h3>{{ __('app.staff.no_assignment') }}</h3>
            <p>{{ __('app.staff.no_assignment_sub') }}</p>
        </div>
    @else
        <div class="table-wrap stack">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('app.nav.events') }}</th>
                        <th>{{ __('app.staff.col_start') }}</th>
                        <th>{{ __('app.subscription.role') }}</th>
                        <th style="text-align:right;">{{ __('app.guest.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($staffRows as $i => $row)
                    <tr>
                        <td class="text-muted" data-label="#">{{ $i + 1 }}</td>
                        <td data-label="{{ __('app.nav.events') }}"><strong>{{ $row->event->name }}</strong></td>
                        <td style="font-size:13px;" data-label="{{ __('app.staff.col_start') }}">{{ $row->event->starts_at?->translatedFormat('d M Y H.i') ?? '—' }}</td>
                        <td data-label="{{ __('app.subscription.role') }}"><span class="badge badge-blue">{{ $row->role ?: __('app.subscription.default_role') }}</span></td>
                        <td style="text-align:right;" data-label="{{ __('app.guest.actions') }}">
                            @if($row->event->entitlement?->hasFeature('qr_scanner'))
                                <a href="{{ route('events.scanner', $row->event) }}" class="btn btn-primary btn-sm">
                                    <i class="fa-solid fa-qrcode"></i> {{ __('app.staff.open_scanner') }}
                                </a>
                            @else
                                <span class="btn btn-primary btn-sm" style="opacity:.5;cursor:not-allowed;" title="{{ __('app.guest.scanner_disabled') }}">
                                    <i class="fa-solid fa-qrcode"></i> {{ __('app.staff.scanner_locked') }}
                                </span>
                            @endif
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
