@php
    $isCurrent = $current ?? false;
    $limitRows = [];
    foreach (\App\Support\PlanLimits::KEYS as $lk) {
        $v = $plan->limit($lk);
        $limitRows[$lk] = $v === null ? 'Tanpa batas' : \Illuminate\Support\Number::format($v);
    }
@endphp
<div class="card plan-option-card {{ $isCurrent ? 'plan-option-current' : '' }}" style="display:flex;flex-direction:column;">
    <div class="card-header">
        <span class="card-title">
            {{ $plan->name }}
            @if($isCurrent)
                <span class="badge badge-blue" style="margin-left:6px;">Paket saat ini</span>
            @endif
        </span>
    </div>
    <div class="card-body" style="flex:1;">
        <div style="font-size:22px;font-weight:800;color:var(--primary);margin-bottom:2px;">
            {{ $plan->priceLabel() }}
            @if((int) $plan->price > 0)
                <span style="font-size:12px;font-weight:500;color:var(--text-muted);">/ {{ $plan->billing_type === 'per_event' ? 'event' : $plan->billing_type }}</span>
            @endif
        </div>
        @if($plan->description)
            <p style="font-size:12.5px;color:var(--text-muted);margin:6px 0 10px;">{{ $plan->description }}</p>
        @endif
        <div class="detail-row"><span class="detail-label">Masa berlaku</span><span>{{ $plan->validityLabel() }}</span></div>
        @foreach($limitRows as $lk => $lv)
            <div class="detail-row">
                <span class="detail-label">{{ \App\Support\PlanLimits::label($lk) }}</span>
                <span>{{ $lv }}</span>
            </div>
        @endforeach
        <div class="feature-grid" style="margin-top:10px;">
            @foreach(\App\Support\PlanFeatures::KEYS as $fk)
                @if($plan->hasFeature($fk))
                    <span class="feature-check"><i class="fa-solid fa-check"></i> {{ \App\Support\PlanFeatures::label($fk) }}</span>
                @endif
            @endforeach
        </div>
    </div>
    @isset($action)
        <div style="padding:0 16px 16px;">
            {{ $action }}
        </div>
    @endisset
</div>
