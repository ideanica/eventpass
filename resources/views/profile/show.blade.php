@extends('layouts.app')

@section('title', __('app.profile.title'))
@section('page-title', __('app.profile.title'))

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">{{ __('app.nav.dashboard') }}</a>
    <i class="fa-solid fa-angle-right"></i>
    <span class="current">{{ __('app.profile.title') }}</span>
</nav>
@endsection

@push('styles')
<style>
.profile-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
@media (max-width: 768px) { .profile-grid { grid-template-columns: 1fr; } }
.section-label {
    font-size: 11px; font-weight: 700; text-transform: uppercase;
    letter-spacing: .6px; color: var(--text-muted);
    padding: 0 0 10px; margin-bottom: 16px;
    border-bottom: 1px solid var(--border);
}
.lang-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.lang-option { display: flex; align-items: center; gap: 10px; padding: 12px 14px;
    border: 2px solid var(--border); border-radius: 10px; cursor: pointer;
    transition: border-color .15s, background .15s; }
.lang-option:has(input:checked) { border-color: var(--primary); background: var(--primary-light); }
.lang-option input { accent-color: var(--primary); width: 16px; height: 16px; flex-shrink: 0; }
.lang-flag { font-size: 22px; }
.lang-name { font-size: 13.5px; font-weight: 600; color: var(--text); }
.lang-sub  { font-size: 11.5px; color: var(--text-muted); margin-top: 1px; }
html.dark .lang-option { border-color: var(--border); }
html.dark .lang-option:has(input:checked) { border-color: #7d9aff; background: rgba(70,95,255,.15); }
</style>
@endpush

@section('content')
<form action="{{ route('profile.update') }}" method="POST" id="profileForm">
@csrf @method('PUT')

<div class="profile-grid">

    {{-- ===== IDENTITAS ===== --}}
    <div class="card">
        <div class="section-label"><i class="fa-solid fa-user" style="margin-right:6px;"></i>{{ __('app.profile.section_identity') }}</div>
        <div class="form-group">
            <label class="form-label">{{ __('app.profile.name') }} <span class="req">*</span></label>
            <input type="text" name="name" class="form-control @error('name') error @enderror"
                value="{{ old('name', $user->name) }}" required autocomplete="name">
            @error('name')<div class="form-error">{{ $message }}</div>@enderror
        </div>
        <div class="form-group" style="margin-bottom:0;">
            <label class="form-label">{{ __('app.profile.email') }} <span class="req">*</span></label>
            <input type="email" name="email" class="form-control @error('email') error @enderror"
                value="{{ old('email', $user->email) }}" required autocomplete="email">
            @error('email')<div class="form-error">{{ $message }}</div>@enderror
        </div>
    </div>

    {{-- ===== PREFERENSI BAHASA ===== --}}
    <div class="card">
        <div class="section-label"><i class="fa-solid fa-globe" style="margin-right:6px;"></i>{{ __('app.profile.section_prefs') }}</div>
        <div class="form-group" style="margin-bottom:0;">
            <label class="form-label" style="margin-bottom:10px;">{{ __('app.profile.language') }}</label>
            @php $currentLang = session('locale', config('app.locale', 'id')); @endphp
            <div class="lang-grid">
                <label class="lang-option">
                    <input type="radio" name="language" value="id" {{ $currentLang === 'id' ? 'checked' : '' }}>
                    <span class="lang-flag">🇮🇩</span>
                    <div>
                        <div class="lang-name">{{ __('app.profile.lang_id') }}</div>
                        <div class="lang-sub">Bahasa Indonesia</div>
                    </div>
                </label>
                <label class="lang-option">
                    <input type="radio" name="language" value="en" {{ $currentLang === 'en' ? 'checked' : '' }}>
                    <span class="lang-flag">🇬🇧</span>
                    <div>
                        <div class="lang-name">{{ __('app.profile.lang_en') }}</div>
                        <div class="lang-sub">English</div>
                    </div>
                </label>
            </div>
        </div>
    </div>

    {{-- ===== KEAMANAN ===== --}}
    <div class="card" style="grid-column: 1 / -1;">
        <div class="section-label"><i class="fa-solid fa-lock" style="margin-right:6px;"></i>{{ __('app.profile.section_security') }}</div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;">
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">{{ __('app.profile.current_password') }}</label>
                <input type="password" name="current_password" class="form-control @error('current_password') error @enderror"
                    autocomplete="current-password" placeholder="{{ app()->getLocale() === 'id' ? 'Password saat ini' : 'Current password' }}">
                @error('current_password')<div class="form-error">{{ $message }}</div>@enderror
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">{{ __('app.profile.password') }}</label>
                <input type="password" name="password" id="newPassword"
                    class="form-control @error('password') error @enderror"
                    autocomplete="new-password" placeholder="{{ app()->getLocale() === 'id' ? 'Min. 8 karakter' : 'Min. 8 characters' }}">
                @error('password')<div class="form-error">{{ $message }}</div>@enderror
            </div>
            <div class="form-group" style="margin-bottom:0;">
                <label class="form-label">{{ __('app.profile.password_confirm') }}</label>
                <input type="password" name="password_confirmation" id="confirmPassword"
                    class="form-control" autocomplete="new-password"
                    placeholder="{{ app()->getLocale() === 'id' ? 'Ulangi password baru' : 'Repeat new password' }}">
            </div>
        </div>
        <p class="form-hint" style="margin-top:10px;">{{ __('app.profile.password_hint') }}</p>
    </div>

</div>

<div style="display:flex;justify-content:flex-end;margin-top:20px;">
    <button type="submit" class="btn btn-primary">
        <i class="fa-solid fa-check"></i> {{ __('app.action.save') }}
    </button>
</div>

</form>

@push('styles')
<style>
@media (max-width: 640px) {
    .card [style*="grid-template-columns:1fr 1fr 1fr"] {
        grid-template-columns: 1fr !important;
    }
}
</style>
@endpush

@endsection
