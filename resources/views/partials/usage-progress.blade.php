@php
    $only = $only ?? null;
    $compact = $compact ?? false;
    $fillMap = ['ok' => '', 'warn' => 'amber', 'crit' => 'red', 'full' => 'red'];
    $captionMap = ['ok' => null, 'warn' => 'Mendekati batas paket', 'crit' => 'Hampir habis — hubungi admin untuk penyesuaian paket', 'full' => 'Batas paket tercapai'];
@endphp
<div class="{{ $compact ? '' : 'usage-grid' }}" style="{{ $compact ? 'display:flex;flex-direction:column;gap:8px;' : '' }}">
    @foreach($rows as $key => $row)
        @if(! $only || in_array($key, $only, true))
        <div class="usage-row">
            <div class="usage-head">
                <span class="usage-label">{{ $row['label'] }}</span>
                <span class="usage-value">
                    {{ number_format($row['used']) }}
                    @if($row['limit'] === null)
                        <span style="font-weight:500;color:var(--text-muted);">/ tanpa batas</span>
                    @else
                        / {{ number_format($row['limit']) }}
                    @endif
                </span>
            </div>
            <div class="progress-bar">
                <div class="progress-fill {{ $fillMap[$row['level']] ?? '' }}" style="width:{{ $row['limit'] === null ? 0 : $row['percent'] }}%;"></div>
            </div>
            @if(! $compact && ($cap = $captionMap[$row['level']] ?? null))
                <div class="usage-caption {{ in_array($row['level'], ['crit', 'full'], true) ? 'crit' : 'warn' }}">{{ $cap }}</div>
            @endif
        </div>
        @endif
    @endforeach
</div>
