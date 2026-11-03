@php
    $notifUser = Auth::user();
    $notifOrganizer = \App\Models\Organizer::firstOrCreate(
        ['user_id' => $notifUser->id],
        ['name' => $notifUser->name . ' Events', 'email' => $notifUser->email, 'plan' => 'free']
    );
    $notifGuestIds = \App\Models\Guest::whereHas('event', fn ($q) => $q->where('organizer_id', $notifOrganizer->id))->pluck('id');

    $notifItems = collect();
    if ($notifGuestIds->isNotEmpty()) {
        foreach (\App\Models\CheckIn::with('guest.event')->whereIn('guest_id', $notifGuestIds)->orderByDesc('checked_in_at')->limit(5)->get() as $ci) {
            $notifItems->push([
                'icon' => 'fa-right-to-bracket',
                'tone' => 'success',
                'html' => '<b>' . e($ci->guest->name) . '</b> check-in di <b>' . e($ci->guest->event->name) . '</b> (' . $ci->attendees . ' orang)',
                'time' => $ci->checked_in_at,
                'url' => route('events.show', $ci->guest->event),
            ]);
        }
        foreach (\App\Models\Rsvp::with('guest.event')->whereIn('guest_id', $notifGuestIds)->orderByDesc('responded_at')->limit(5)->get() as $rs) {
            [$tone, $label] = match ($rs->status) {
                'attending' => ['info', 'mengonfirmasi kehadiran'],
                'declined'  => ['danger', 'tidak dapat hadir'],
                default     => ['info', 'memperbarui RSVP'],
            };
            $notifItems->push([
                'icon' => 'fa-envelope-circle-check',
                'tone' => $tone,
                'html' => '<b>' . e($rs->guest->name) . '</b> ' . $label . ' di <b>' . e($rs->guest->event->name) . '</b>',
                'time' => $rs->responded_at,
                'url' => route('events.show', $rs->guest->event),
            ]);
        }
    }
    foreach (\App\Models\Event::with('entitlement')->where('organizer_id', $notifOrganizer->id)->get() as $ne) {
        $neEnt = $ne->entitlement;
        if (! $neEnt || $neEnt->isPerpetual() || $neEnt->expires_at === null) {
            continue;
        }
        $neStatus = $neEnt->effectiveStatus();
        if (in_array($neStatus, ['expired', 'grace', 'suspended'], true)) {
            $notifItems->push([
                'icon' => 'fa-clock',
                'tone' => 'danger',
                'html' => 'Akses paket event <b>' . e($ne->name) . '</b> ' . ($neStatus === 'grace' ? 'berada di masa tenggang' : lcfirst($neEnt->statusLabel())) . ' — baca &amp; export tetap tersedia.',
                'time' => $neEnt->expires_at,
                'url' => route('events.subscription', $ne),
            ]);
        } elseif ($neEnt->daysRemaining() !== null && $neEnt->daysRemaining() <= 7) {
            $notifItems->push([
                'icon' => 'fa-hourglass-half',
                'tone' => 'info',
                'html' => 'Alokasi paket event <b>' . e($ne->name) . '</b> akan berakhir ' . $neEnt->daysRemaining() . ' hari lagi.',
                'time' => $neEnt->expires_at,
                'url' => route('events.subscription', $ne),
            ]);
        }
    }
    $notifItems = $notifItems->sortByDesc('time')->take(6)->values();
    $notifUnread = $notifItems->filter(fn ($n) => $n['time'] && $n['time']->gte(now()->subDay()))->count();
@endphp
<div class="notif-wrap" id="notifWrap">
    <button type="button" class="btn-icon" id="notifBtn" aria-label="Notifikasi" aria-haspopup="true">
        <i class="fa-regular fa-bell"></i>
        @if ($notifUnread > 0)
            <span class="notif-count">{{ $notifUnread }}</span>
        @endif
    </button>
    <div class="notif-dropdown" id="notifDropdown" role="menu">
        <div class="notif-head">
            <span class="notif-title">Notifikasi</span>
            <button type="button" class="notif-close" id="notifClose" aria-label="Tutup notifikasi"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="notif-divider"></div>
        <div class="notif-list">
            @forelse ($notifItems as $n)
                <a href="{{ $n['url'] }}" class="notif-item">
                    <span class="notif-ico {{ $n['tone'] }}"><i class="fa-solid {{ $n['icon'] }}"></i></span>
                    <span class="notif-body">
                        <span class="notif-text">{!! $n['html'] !!}</span>
                        <span class="notif-time">{{ $n['time'] ? $n['time']->diffForHumans() : '' }}</span>
                    </span>
                </a>
            @empty
                <div class="notif-empty">
                    <i class="fa-regular fa-bell-slash"></i>
                    Belum ada notifikasi.
                </div>
            @endforelse
        </div>
    </div>
</div>
