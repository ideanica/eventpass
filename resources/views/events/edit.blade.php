@extends('layouts.app')

@section('title', __('app.action.edit') . ' — ' . $event->name)
@section('page-title', __('app.action.edit') . ' — ' . $event->name)

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.home') }}</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.index') }}">{{ __('app.nav.events') }}</a><i class="fa-solid fa-angle-right"></i>
    <a href="{{ route('events.show', $event) }}">{{ $event->name }}</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ __('app.action.edit') }}</span>
</nav>
@endsection

@section('content')

{{-- Panel akses entitlement (read-only) + peringatan recalc --}}
<div class="card" style="max-width:700px;margin-bottom:20px;">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-cube" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.event.access_readonly') }}</span>
        <span style="display:flex;align-items:center;gap:8px;">
            <span class="badge badge-blue">{{ $entitlement?->plan_name ?? __('app.event.no_plan') }}</span>
            @include('partials.entitlement-status-badge', ['entitlement' => $entitlement])
        </span>
    </div>
    <div class="detail-row">
        <div>
            <div class="detail-label">{{ __('app.event.access_until') }}</div>
            <div>{{ $entitlement?->expires_at ? $entitlement->expires_at->translatedFormat('d F Y H.i') : __('app.event.permanent') }}</div>
        </div>
        <div>
            <div class="detail-label">{{ __('app.event.grace_period') }}</div>
            <div>{{ $entitlement?->grace_ends_at ? $entitlement->grace_ends_at->translatedFormat('d F Y H.i') : '-' }}</div>
        </div>
    </div>
    <div class="locked-note" style="margin-top:12px;">
        <i class="fa-solid fa-circle-exclamation" style="margin-right:6px;color:var(--warning);"></i>
        {!! __('app.event.recalc_warning', ['days' => $entitlement?->post_event_access_duration_days ?? 7]) !!}
    </div>
</div>

<div class="card" style="max-width:700px;">
    <div class="card-header">
        <span class="card-title">{{ __('app.event.edit_info') }}</span>
    </div>

    <form action="{{ route('events.update', $event) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">{{ __('app.event.name') }} <span style="color:red">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') error @enderror"
                        value="{{ old('name', $event->name) }}" required>
                    @error('name')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label class="form-label">{{ __('app.guest.category') }} <span style="color:red">*</span></label>
                    <select name="category" class="form-control" required>
                        @foreach(['Pernikahan','Ulang Tahun','Seminar','Konferensi','Pesta','Reuni','Wisuda','Corporate','Lainnya'] as $cat)
                        <option value="{{ $cat }}" {{ old('category', $event->category) == $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">{{ __('app.event.description') }}</label>
                <textarea name="description" class="form-control" rows="3">{{ old('description', $event->description) }}</textarea>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">{{ __('app.event.start_datetime') }} <span style="color:red">*</span></label>
                    <input type="datetime-local" name="starts_at" class="form-control"
                        value="{{ old('starts_at', $event->starts_at->format('Y-m-d\TH:i')) }}" required>
                </div>
                <div class="form-group">
                    <label class="form-label">{{ __('app.event.end_datetime') }}</label>
                    <input type="datetime-local" name="ends_at" class="form-control"
                        value="{{ old('ends_at', $event->ends_at?->format('Y-m-d\TH:i')) }}">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">{{ __('app.event.venue_name') }}</label>
                    <input type="text" name="venue_name" class="form-control"
                        value="{{ old('venue_name', $event->venue_name) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">{{ __('app.guest.status') }}</label>
                    @if(auth()->user()->isAdmin())
                        <select name="status" class="form-control">
                            @foreach(['draft','upcoming','ongoing','completed','archived'] as $s)
                            <option value="{{ $s }}" {{ old('status', $event->status) == $s ? 'selected' : '' }}>{{ __('app.status.' . $s) }}</option>
                            @endforeach
                        </select>
                        <span class="form-hint">{{ __('app.event.status_admin_hint') }}</span>
                    @else
                        <input type="hidden" name="status" value="{{ $event->status }}">
                        <div style="display:flex;align-items:center;gap:8px;">
                            @include('partials.event-status-badge', ['status' => $event->status])
                        </div>
                        <span class="form-hint"><i class="fa-solid fa-circle-info" style="color:var(--primary);margin-right:4px;"></i>{{ __('app.event.status_auto_hint') }}</span>
                    @endif
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">{{ __('app.event.venue_address') }}</label>
                <textarea name="venue_address" class="form-control" rows="2">{{ old('venue_address', $event->venue_address) }}</textarea>
            </div>

            @php $brandingAllowed = (bool) $entitlement?->hasFeature('custom_branding'); @endphp
            <div style="border-top:1px solid var(--border);margin:4px 0 14px;padding-top:14px;">
                <div class="card-title" style="margin-bottom:10px;">
                    <i class="fa-solid fa-palette" style="color:var(--primary);margin-right:8px;"></i>{{ __('app.event.branding') }}
                    @unless($brandingAllowed)
                        <span class="badge badge-gray" style="margin-left:6px;"><i class="fa-solid fa-lock"></i> {{ __('app.event.branding_locked') }}</span>
                    @endunless
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">{{ __('app.event.brand_color') }}</label>
                        <input type="color" name="brand_color" class="form-control" style="height:42px;padding:4px;"
                            value="{{ old('brand_color', $event->brandColor() ?? '#3c50e0') }}"
                            @disabled(! $brandingAllowed)>
                        <span class="form-hint">{{ __('app.event.brand_color_hint') }}</span>
                    </div>
                    <div class="form-group">
                        <label class="form-label">{{ __('app.event.brand_logo_url') }}</label>
                        <input type="url" name="brand_logo_url" class="form-control"
                            value="{{ old('brand_logo_url', $event->brand_logo_url) }}"
                            placeholder="{{ __('app.event.brand_logo_placeholder') }}" @disabled(! $brandingAllowed)>
                        <span class="form-hint">{{ __('app.event.brand_logo_hint') }}</span>
                    </div>
                </div>
                @unless($brandingAllowed)
                    <div class="locked-note">
                        <i class="fa-solid fa-circle-exclamation" style="margin-right:6px;color:var(--warning);"></i>
                        {{ __('app.event.branding_upgrade', ['plan' => $entitlement?->plan_name ? __('app.event.branding_upgrade_fallback') === 'Business' ? 'di atas ' . $entitlement->plan_name : $entitlement->plan_name : __('app.event.branding_upgrade_fallback')]) }}
                    </div>
                @endunless
            </div>

            <div class="form-group" style="max-width:420px;">
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;color:var(--text);cursor:pointer;">
                    <input type="hidden" name="allow_plus_one" value="0">
                    <input type="checkbox" name="allow_plus_one" value="1" @checked((bool) old('allow_plus_one', $event->allow_plus_one))>
                    {{ __('app.event.allow_plus_one') }}
                </label>
            </div>

            <div style="display:flex;justify-content:flex-end;align-items:center;gap:10px;padding-top:8px;">
                <a href="{{ route('events.show', $event) }}" class="btn btn-secondary">{{ __('app.action.cancel') }}</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-check"></i> {{ __('app.event.save_changes') }}
                </button>
            </div>
        </div>
    </form>

    @can('delete', $event)
    <div style="border-top:1px solid var(--border);margin-top:16px;padding-top:16px;">
        <form action="{{ route('events.destroy', $event) }}" method="POST" data-confirm="{{ __('app.event.delete_confirm') }}" data-confirm-title="{{ __('app.event.delete_confirm_title') }}" data-confirm-cta="{{ __('app.event.delete_confirm_cta') }}">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">
                <i class="fa-solid fa-trash"></i> {{ __('app.event.delete_btn') }}
            </button>
        </form>
    </div>
    @endcan
</div>
@endsection
