@extends('layouts.app')

@section('title', 'Kelola Plan')
@section('page-title', 'Kelola Plan')

@section('breadcrumb')
<nav class="page-crumb" aria-label="Breadcrumb">
    <a href="{{ route('dashboard') }}">Home</a><i class="fa-solid fa-angle-right"></i>
    <span class="current">Plans</span>
</nav>
@endsection

@section('topbar-actions')
    <a href="{{ route('admin.plans.create') }}" class="btn btn-primary btn-sm">
        <i class="fa-solid fa-plus"></i> Tambah Plan
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <span class="card-title"><i class="fa-solid fa-layer-group" style="color:var(--primary);margin-right:8px;"></i>Daftar Plan ({{ $plans->count() }})</span>
        <form method="GET" action="{{ route('admin.plans.index') }}" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <select name="status" onchange="this.form.submit()" data-select2-class="filter-sm" data-select2-width="160px">
                <option value="">Semua status</option>
                @foreach(['active','inactive','archived'] as $s)
                <option value="{{ $s }}" {{ request('status') === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            @if(request()->has('status'))
                <a href="{{ route('admin.plans.index') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-rotate-left"></i> Reset</a>
            @endif
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Plan</th>
                    <th>Harga</th>
                    <th>Status</th>
                    <th>Batas Utama</th>
                    <th>Masa Berlaku</th>
                    <th style="text-align:right;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($plans as $plan)
                    <tr>
                        <td><span class="badge badge-blue">{{ $plan->name }}</span></td>
                        <td>{{ $plan->priceLabel() }}</td>
                        <td>
                            @php $stBadge = ['active' => 'badge-green', 'inactive' => 'badge-orange', 'archived' => 'badge-gray'][$plan->status] ?? 'badge-gray'; @endphp
                            <span class="badge {{ $stBadge }}">{{ ucfirst($plan->status) }}</span>
                        </td>
                        <td style="font-size:12.5px;color:var(--text-muted);">
                            Undangan: {{ $plan->max_invitations === null ? '∞' : number_format($plan->max_invitations) }}<br>
                            Peserta: {{ $plan->max_attendees === null ? '∞' : number_format($plan->max_attendees) }} ·
                            Staf: {{ $plan->max_staff === null ? '∞' : number_format($plan->max_staff) }}
                        </td>
                        <td style="font-size:12.5px;color:var(--text-muted);">{{ $plan->validityLabel() }}</td>
                        <td style="text-align:right;white-space:nowrap;">
                            <a href="{{ route('admin.plans.show', $plan) }}" class="btn btn-secondary btn-xs" title="Detail"><i class="fa-solid fa-eye"></i></a>
                            <a href="{{ route('admin.plans.edit', $plan) }}" class="btn btn-secondary btn-xs" title="Ubah"><i class="fa-solid fa-pen"></i></a>
                            <form action="{{ route('admin.plans.archive', $plan) }}" method="POST" style="display:inline;">
                                @csrf
                                <button type="submit" class="btn btn-secondary btn-xs" title="{{ $plan->status === 'archived' ? 'Aktifkan kembali' : 'Arsipkan' }}">
                                    <i class="fa-solid fa-{{ $plan->status === 'archived' ? 'rotate' : 'box-archive' }}"></i>
                                </button>
                            </form>
                            <form action="{{ route('admin.plans.destroy', $plan) }}" method="POST" style="display:inline;"
                                  data-confirm="Hapus plan {{ $plan->name }}? Plan yang masih dipakai tidak akan terhapus — arsipkan saja bila perlu." data-confirm-title="Hapus Plan" data-confirm-cta="Hapus">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-xs" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">
                        @if(request()->hasAny(['q', 'status']))Tidak ada plan yang cocok dengan filter.@else Belum ada plan.@endif
                    </td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
