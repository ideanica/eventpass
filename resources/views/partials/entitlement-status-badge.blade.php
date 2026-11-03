@php
    $ent = $entitlement ?? null;
    $dense = $dense ?? false;
    $suffix = '';
    if ($ent) {
        if ($ent->isPerpetual()) {
            $suffix = 'Akses permanen';
        } elseif ($ent->expires_at === null) {
            $suffix = '';
        } elseif ($ent->expires_at->isPast()) {
            $suffix = 'Kedaluwarsa ' . $ent->expires_at->translatedFormat('d M Y');
        } else {
            $suffix = $ent->daysRemaining() . ' hari lagi';
        }
    }
@endphp
@if($ent)
    <span class="badge {{ $ent->statusBadge() }}">{{ $ent->statusLabel() }}</span>
    @if($suffix && ! $dense)
        <span style="font-size:11.5px;color:var(--text-muted);margin-left:6px;">&middot; {{ $suffix }}</span>
    @endif
@else
    <span class="badge badge-gray">Tanpa paket</span>
@endif
