@php
    $showSubscriptionLink = $showSubscriptionLink ?? true;
@endphp
<div class="card" style="margin-bottom:20px;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <span class="card-title"><i class="fa-solid fa-cube" style="color:var(--primary);margin-right:8px;"></i>Paket Event Ini</span>
        <span style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span class="badge badge-blue">{{ $entitlement->plan_name ?: 'Tanpa paket' }}</span>
            @include('partials.entitlement-status-badge', ['entitlement' => $entitlement])
        </span>
    </div>
    @include('partials.usage-progress', ['rows' => $remaining])

    <div style="margin-top:16px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
        <span style="font-size:12px;color:var(--text-muted);">
            @if($entitlement->expires_at)
                Akses sampai {{ $entitlement->expires_at->translatedFormat('d F Y H.i') }} WIB
                @if($entitlement->grace_ends_at)
                    &middot; tenggang s.d. {{ $entitlement->grace_ends_at->translatedFormat('d F Y') }}
                @endif
            @else
                Akses permanen (tanpa tanggal kedaluwarsa)
            @endif
        </span>
        @if($showSubscriptionLink)
            <a href="{{ route('events.subscription', $event) }}" style="font-size:13px;font-weight:600;color:var(--primary);text-decoration:none;">
                Lihat detail paket event <i class="fa-solid fa-arrow-right" style="font-size:11px;"></i>
            </a>
        @endif
    </div>
</div>
