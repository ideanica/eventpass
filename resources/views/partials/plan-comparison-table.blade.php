@php
    $currentId = $currentPlanId ?? null;
@endphp
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Perbandingan paket</th>
                @foreach($plans as $p)
                    <th style="{{ $p->id === $currentId ? 'background:var(--primary-light);' : '' }}">
                        {{ $p->name }}
                        @if($p->id === $currentId)<span class="badge badge-blue">aktif</span>@endif
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Harga</td>
                @foreach($plans as $p)
                    <td style="{{ $p->id === $currentId ? 'background:var(--primary-light);' : '' }}">{{ $p->priceLabel() }}</td>
                @endforeach
            </tr>
            @foreach(\App\Support\PlanLimits::KEYS as $lk)
                <tr>
                    <td>{{ \App\Support\PlanLimits::label($lk) }}</td>
                    @foreach($plans as $p)
                        @php $v = $p->limit($lk); @endphp
                        <td style="{{ $p->id === $currentId ? 'background:var(--primary-light);' : '' }}">
                            {{ $v === null ? 'Tanpa batas' : \Illuminate\Support\Number::format($v) }}
                        </td>
                    @endforeach
                </tr>
            @endforeach
            @foreach(\App\Support\PlanFeatures::KEYS as $fk)
                <tr>
                    <td>{{ \App\Support\PlanFeatures::label($fk) }}</td>
                    @foreach($plans as $p)
                        <td style="{{ $p->id === $currentId ? 'background:var(--primary-light);' : '' }}">
                            @if($p->hasFeature($fk))
                                <i class="fa-solid fa-check" style="color:var(--success);"></i>
                            @else
                                <i class="fa-solid fa-minus" style="color:var(--text-light);"></i>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            <tr>
                <td>Masa berlaku akses</td>
                @foreach($plans as $p)
                    <td style="{{ $p->id === $currentId ? 'background:var(--primary-light);' : '' }};font-size:12px;">{{ $p->validityLabel() }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>
</div>
