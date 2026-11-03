@if(! ($decision['allowed'] ?? true))
<div style="background:var(--warning-bg);border:1px solid var(--warning);border-radius:10px;padding:12px 14px;font-size:13px;color:var(--text-dark);margin-bottom:16px;display:flex;gap:10px;align-items:flex-start;">
    <i class="fa-solid fa-circle-exclamation" style="color:var(--warning);margin-top:2px;"></i>
    <div style="flex:1;">
        {{ $decision['message'] }}
        @isset($decision['state'])
            <span style="font-size:11px;color:var(--text-muted);display:block;margin-top:2px;">kode: {{ $decision['state'] }}</span>
        @endisset
    </div>
    @if(isset($event))
        <a href="{{ route('events.subscription', $event) }}" style="font-size:12.5px;font-weight:700;color:var(--primary);text-decoration:none;white-space:nowrap;">Lihat detail paket event</a>
    @endif
</div>
@endif
