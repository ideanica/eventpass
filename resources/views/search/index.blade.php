@extends('layouts.app')

@section('title', __('app.search.title'))
@section('page-title', $q !== '' ? __('app.search.results_for', ['q' => $q]) : __('app.search.title'))

@section('content')
    @if($q === '')
        <div class="card">
            <div class="empty-state">
                <i class="fa-solid fa-magnifying-glass"></i>
                <h3>{{ __('app.search.empty_title') }}</h3>
                <p>{!! __('app.search.empty_desc') !!}</p>
            </div>
        </div>
    @else
        <div class="card mb-6">
            <div class="card-header">
                <span class="card-title"><i class="fa-solid fa-calendar-days" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.search.events') }} ({{ $events->count() }})</span>
            </div>
            @if($events->isEmpty())
                <p class="text-muted text-sm">{{ __('app.search.no_events') }}</p>
            @else
                <div class="table-wrap stack">
                    <table>
                        <thead>
                            <tr><th>{{ __('app.dashboard.event_name') }}</th><th>{{ __('app.guest.category') }}</th><th>{{ __('app.dashboard.date') }}</th><th>{{ __('app.search.venue') }}</th><th>{{ __('app.dashboard.plan_access') }}</th><th style="text-align:right;">{{ __('app.guest.actions') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach($events as $event)
                                <tr>
                                    <td data-label="{{ __('app.dashboard.event_name') }}"><strong>{{ $event->name }}</strong></td>
                                    <td data-label="{{ __('app.guest.category') }}"><span class="badge badge-blue">{{ $event->category }}</span></td>
                                    <td data-label="{{ __('app.dashboard.date') }}">{{ $event->starts_at->translatedFormat('d M Y') }}</td>
                                    <td data-label="{{ __('app.search.venue') }}">{{ $event->venue_name ?? __('app.event.no_venue') }}</td>
                                    <td data-label="{{ __('app.dashboard.plan_access') }}">
                                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                            @if($event->entitlement)
                                                <span class="badge badge-blue">{{ $event->entitlement->plan_name }}</span>
                                                @include('partials.entitlement-status-badge', ['entitlement' => $event->entitlement, 'dense' => true])
                                            @else
                                                <span class="badge badge-gray">{{ __('app.event.no_plan') }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td style="text-align:right;" data-label="{{ __('app.guest.actions') }}"><a href="{{ route('events.show', $event) }}" class="btn btn-secondary btn-xs"><i class="fa-solid fa-eye"></i> {{ __('app.search.view') }}</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-header">
                <span class="card-title"><i class="fa-solid fa-users" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.search.guests') }} ({{ $guests->count() }})</span>
            </div>
            @if($guests->isEmpty())
                <p class="text-muted text-sm">{{ __('app.search.no_guests') }}</p>
            @else
                <div class="table-wrap stack">
                    <table>
                        <thead>
                            <tr><th>{{ __('app.guest.name') }}</th><th>{{ __('app.nav.events') }}</th><th>{{ __('app.guest.category') }}</th><th>{{ __('app.search.contact') }}</th><th style="text-align:right;">{{ __('app.guest.actions') }}</th></tr>
                        </thead>
                        <tbody>
                            @foreach($guests as $guest)
                                <tr>
                                    <td data-label="{{ __('app.guest.name') }}"><strong>{{ $guest->name }}</strong></td>
                                    <td data-label="{{ __('app.nav.events') }}">{{ $guest->event->name }}</td>
                                    <td data-label="{{ __('app.guest.category') }}"><span class="badge badge-gray">{{ $guest->category }}</span></td>
                                    <td class="text-muted text-sm" data-label="{{ __('app.search.contact') }}">{{ $guest->email ?? $guest->phone ?? '-' }}</td>
                                    <td style="text-align:right;" data-label="{{ __('app.guest.actions') }}"><a href="{{ route('events.show', $guest->event) }}" class="btn btn-secondary btn-xs"><i class="fa-solid fa-eye"></i> {{ __('app.search.view_event') }}</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif
@endsection
