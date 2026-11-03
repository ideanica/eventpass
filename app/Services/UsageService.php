<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Guest;
use App\Services\Exceptions\BulkCapacityException;
use App\Services\Exceptions\LimitExceededException;
use App\Support\PlanLimits;
use Illuminate\Support\Facades\DB;

/**
 * Usage selalu diturunkan dari data nyata (guests/rsvps/check_ins/staff) — nol counter independen.
 */
class UsageService
{
    /** @return array{invitations:int,attendees:int,staff:int,qr_codes:int,rsvps:int,checkin_attendees:int} */
    public function usage(Event|int $event): array
    {
        $id = $event instanceof Event ? $event->id : $event;

        $guestRow = DB::table('guests')
            ->where('event_id', $id)
            ->selectRaw('COUNT(*) as invitations, COALESCE(SUM(quota),0) as attendees')
            ->first();

        return [
            'invitations' => (int) $guestRow->invitations,
            'attendees' => (int) $guestRow->attendees,
            'staff' => DB::table('staff')->where('event_id', $id)->whereIn('status', ['invited', 'active'])->count(),
            'qr_codes' => (int) $guestRow->invitations, // satu QR per undangan; regenerasi tidak menambah
            'rsvps' => DB::table('rsvps')
                ->join('guests', 'guests.id', '=', 'rsvps.guest_id')
                ->where('guests.event_id', $id)
                ->distinct()
                ->count('rsvps.guest_id'),
            'checkin_attendees' => (int) DB::table('check_ins')
                ->join('guests', 'guests.id', '=', 'check_ins.guest_id')
                ->where('guests.event_id', $id)
                ->selectRaw('COALESCE(SUM(check_ins.attendees),0) as total')->first()->total,
        ];
    }

    /** @param array<int,int> $eventIds @return array<int,array> */
    public function usageBatch(array $eventIds): array
    {
        $ids = array_values(array_filter($eventIds));
        if ($ids === []) {
            return [];
        }

        $out = array_fill_keys($ids, [
            'invitations' => 0, 'attendees' => 0, 'staff' => 0,
            'qr_codes' => 0, 'rsvps' => 0, 'checkin_attendees' => 0,
        ]);

        $guests = DB::table('guests')->whereIn('event_id', $ids)
            ->groupBy('event_id')
            ->selectRaw('event_id, COUNT(*) c, COALESCE(SUM(quota),0) q')
            ->get();
        foreach ($guests as $row) {
            $out[$row->event_id]['invitations'] = (int) $row->c;
            $out[$row->event_id]['attendees'] = (int) $row->q;
            $out[$row->event_id]['qr_codes'] = (int) $row->c;
        }

        foreach (DB::table('staff')->whereIn('event_id', $ids)->whereIn('status', ['invited', 'active'])
            ->groupBy('event_id')->selectRaw('event_id, COUNT(*) c')->get() as $row) {
            $out[$row->event_id]['staff'] = (int) $row->c;
        }

        foreach (DB::table('rsvps')->join('guests', 'guests.id', '=', 'rsvps.guest_id')
            ->whereIn('guests.event_id', $ids)->groupBy('guests.event_id')
            ->selectRaw('guests.event_id event_id, COUNT(DISTINCT rsvps.guest_id) c')->get() as $row) {
            $out[$row->event_id]['rsvps'] = (int) $row->c;
        }

        foreach (DB::table('check_ins')->join('guests', 'guests.id', '=', 'check_ins.guest_id')
            ->whereIn('guests.event_id', $ids)->groupBy('guests.event_id')
            ->selectRaw('guests.event_id event_id, COALESCE(SUM(check_ins.attendees),0) t')->get() as $row) {
            $out[$row->event_id]['checkin_attendees'] = (int) $row->t;
        }

        return $out;
    }

    /**
     * Agregat pemakaian lintas event (1 set query GROUP BY, bukan N+1).
     *
     * @param  iterable<Event>  $events  (eager load 'entitlement')
     * @return array{per_event:array<int,array>, summary:array{events:int,used:int,limit:?int,unlimited:bool}}
     */
    public function remainingBatch(iterable $events): array
    {
        $events = is_array($events) ? $events : $events->all();
        $ids = array_map(fn (Event $e) => $e->id, $events);
        $usageBatch = $this->usageBatch($ids);

        $perEvent = [];
        $used = 0;
        $limit = 0;
        $unlimited = false;

        foreach ($events as $event) {
            $rows = $this->remaining($event, $usageBatch[$event->id] ?? null);
            $perEvent[$event->id] = $rows;

            $inv = $rows['invitations'];
            $used += $inv['used'];
            if ($inv['limit'] === null) {
                $unlimited = true;
            } else {
                $limit += $inv['limit'];
            }
        }

        return [
            'per_event' => $perEvent,
            'summary' => [
                'events' => count($events),
                'used' => $used,
                'limit' => $unlimited ? null : $limit,
                'unlimited' => $unlimited,
            ],
        ];
    }

    /**
     * Ringkasan pemakaian vs limit entitlement untuk progress bar.
     *
     * @return array<string,array{used:int,limit:?int,percent:int,level:string,remaining:?int,label:string}>
     */
    public function remaining(Event $event, ?array $usage = null): array
    {
        $entitlement = $event->entitlement;
        $usage = $usage ?? $this->usage($event);
        [$infoAt, $warnAt] = [
            config('eventpass.usage_warnings.0', 70),
            config('eventpass.usage_warnings.1', 90),
        ];

        $map = [
            'max_invitations' => 'invitations',
            'max_attendees' => 'attendees',
            'max_staff' => 'staff',
            'max_qr_codes' => 'qr_codes',
            'max_rsvp_submissions' => 'rsvps',
            'max_checkin_attendees' => 'checkin_attendees',
        ];
        $labels = PlanLimits::USAGE_LABELS;

        $rows = [];
        foreach ($map as $limitKey => $usageKey) {
            $limit = $entitlement?->limit($limitKey);
            $used = $usage[$usageKey];

            if ($limit === null) {
                $rows[$usageKey] = [
                    'used' => $used, 'limit' => null, 'percent' => 0,
                    'level' => 'ok', 'remaining' => null, 'label' => $labels[$limitKey],
                ];

                continue;
            }

            $percent = $limit > 0 ? (int) floor($used * 100 / $limit) : 100;
            $level = $used >= $limit ? 'full' : ($percent >= $warnAt ? 'crit' : ($percent >= $infoAt ? 'warn' : 'ok'));

            $rows[$usageKey] = [
                'used' => $used, 'limit' => $limit, 'percent' => min(100, $percent),
                'level' => $level, 'remaining' => max(0, $limit - $used), 'label' => $labels[$limitKey],
            ];
        }

        return $rows;
    }

    /**
     * Serialisasi tulis per event: panggil di dalam DB::transaction SEBELUM
     * membaca usage + menulis baris, supaya cek limit tidak bisa dilewati
     * dua request paralel (TOCTOU).
     */
    public function lockEvent(Event $event): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            DB::table('events')->where('id', $event->id)->lockForUpdate()->first();
        }
    }

    public function validateInvitationCreate(Event $event, int $invitations = 1, int $attendees = 1): void
    {
        $entitlement = $event->entitlement;
        if ($entitlement === null) {
            return;
        }
        $usage = $this->usage($event);

        if (($limit = $entitlement->limit('max_invitations')) !== null && $limit < $usage['invitations'] + $invitations) {
            throw new LimitExceededException(
                "Undangan event ini penuh ({$usage['invitations']} dari {$limit}). Hapus undangan atau hubungi admin untuk menyesuaikan paket."
            );
        }
        if (($limit = $entitlement->limit('max_attendees')) !== null && $limit < $usage['attendees'] + $attendees) {
            throw new LimitExceededException(
                "Kapasitas peserta event ini penuh ({$usage['attendees']} dari {$limit} peserta terdaftar)."
            );
        }
        if (($limit = $entitlement->limit('max_qr_codes')) !== null && $limit < $usage['qr_codes'] + $invitations) {
            throw new LimitExceededException(
                "Kuota QR code event ini penuh ({$usage['qr_codes']} dari {$limit}). Setiap undangan memakai 1 QR code — hubungi admin untuk menyesuaikan paket."
            );
        }
    }

    /**
     * Validasi kapasitas import SEBELUM insert (atomic).
     *
     * @param  array<int,array{quota:int}>  $rows
     */
    public function validateBulkInvitations(Event $event, array $rows): void
    {
        $entitlement = $event->entitlement;
        if ($entitlement === null) {
            return;
        }

        $needInvitations = count($rows);
        $needAttendees = array_sum(array_map(fn ($r) => max(1, (int) ($r['quota'] ?? 1)), $rows));
        $usage = $this->usage($event);

        $overflow = [];
        if (($limit = $entitlement->limit('max_invitations')) !== null && $limit < $usage['invitations'] + $needInvitations) {
            $overflow[] = "butuh {$needInvitations} undangan, tersisa ".max(0, $limit - $usage['invitations'])." dari {$limit}";
        }
        if (($limit = $entitlement->limit('max_attendees')) !== null && $limit < $usage['attendees'] + $needAttendees) {
            $overflow[] = "butuh {$needAttendees} peserta, tersisa ".max(0, $limit - $usage['attendees'])." dari {$limit}";
        }
        if (($limit = $entitlement->limit('max_qr_codes')) !== null && $limit < $usage['qr_codes'] + $needInvitations) {
            $overflow[] = "butuh {$needInvitations} QR code, tersisa ".max(0, $limit - $usage['qr_codes'])." dari {$limit}";
        }

        if ($overflow !== []) {
            throw new BulkCapacityException(
                'Import dibatalkan: '.implode('; ', $overflow).'. Tidak ada data yang dimasukkan — perbaiki CSV lalu ulangi.'
            );
        }
    }

    public function validateQuotaChange(Event $event, Guest $guest, int $newQuota): void
    {
        $entitlement = $event->entitlement;
        if ($entitlement === null) {
            return;
        }
        $delta = $newQuota - (int) $guest->quota;
        if ($delta <= 0) {
            return;
        }
        $usage = $this->usage($event);
        if (($limit = $entitlement->limit('max_attendees')) !== null && $limit < $usage['attendees'] + $delta) {
            throw new LimitExceededException(
                "Tidak bisa menaikkan kuota ke {$newQuota}: kapasitas peserta event penuh ({$usage['attendees']} dari {$limit})."
            );
        }
    }

    public function validateStaffCreate(Event $event): void
    {
        $entitlement = $event->entitlement;
        if ($entitlement === null) {
            return;
        }
        $limit = $entitlement->limit('max_staff');
        $used = $this->usage($event)['staff'];
        if ($limit !== null && $used >= $limit) {
            throw new LimitExceededException(
                "Paket event ini memaksimal {$limit} staf. Ajukan upgrade paket untuk menambah staf."
            );
        }
    }

    public function validateRsvpSubmission(Event $event, Guest $guest, string $status): void
    {
        $entitlement = $event->entitlement;
        if ($entitlement === null) {
            return;
        }

        $alreadyResponded = $guest->rsvp_status !== 'pending';
        if ($alreadyResponded && $guest->rsvp_status === $status) {
            return; // update identik: tidak consume kuota dua kali
        }

        $limit = $entitlement->limit('max_rsvp_submissions');
        $used = $this->usage($event)['rsvps'];
        $countsAsNew = ! $alreadyResponded; // update RSVP existing tidak menambah submisi
        if ($limit !== null && $countsAsNew && $used >= $limit) {
            throw new LimitExceededException('Kuota submisi RSVP paket ini sudah penuh.');
        }
    }

    public function validateCheckIn(Event $event, Guest $guest, int $attendees): void
    {
        if ($guest->check_in_status === 'checked_in') {
            throw new LimitExceededException('Tamu ini sudah melakukan check-in — check-in ganda tidak dihitung.', 'already_checked_in');
        }

        $entitlement = $event->entitlement;
        if ($entitlement === null) {
            return;
        }
        $limit = $entitlement->limit('max_checkin_attendees');
        $used = $this->usage($event)['checkin_attendees'];
        if ($limit !== null && $used + $attendees > $limit) {
            throw new LimitExceededException(
                'Check-in ditolak: total peserta check-in akan melebihi kuota paket ('.$used.'+'.$attendees.' > '.$limit.').'
            );
        }
    }
}
