<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventEntitlement;
use App\Models\Organizer;
use App\Models\Plan;
use App\Models\Staff;
use App\Models\User;
use App\Services\Exceptions\EntitlementBlockedException;
use App\Services\Exceptions\EntitlementMissingException;
use App\Services\Exceptions\EventDurationExceededException;
use App\Services\Exceptions\FeatureNotAvailableException;
use App\Services\Exceptions\PlanNotAvailableException;
use App\Services\Exceptions\ScheduleInconsistentException;
use App\Services\Exceptions\UsageExceedsNewLimitException;
use App\Support\EntitlementStatus;
use App\Support\PlanFeatures;
use App\Support\PlanLimits;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class EntitlementService
{
    /** Operasi tulis-persiapan (tamu/import/staff/QR) — diblokir saat grace/expired/suspended/cancelled. */
    public const WRITE_OPS = ['guest', 'guest_manage', 'import', 'staff', 'staff_manage', 'qr'];

    /** Operasi konfigurasi event — diblokir hanya saat expired/suspended/cancelled (grace boleh). */
    public const CONFIG_OPS = ['event_config', 'event_status'];

    /** Operasi yang butuh event aktif penuh (bukan draft). */
    public const LIVE_OPS = ['scanner', 'manual_checkin', 'rsvp_public'];

    /** Operasi baca — selalu diizinkan selama entitlement ada (banner status di UI). */
    public const READ_OPS = ['view', 'export', 'attendance_reports'];

    public function __construct(private UsageService $usage) {}

    public function current(Event $event): ?EventEntitlement
    {
        $entitlement = $event->entitlement ?? EventEntitlement::query()
            ->where('event_id', $event->id)
            ->whereIn('status', EntitlementStatus::ASSIGNED)
            ->orderByDesc('id')
            ->first();

        if ($entitlement !== null) {
            $effective = $entitlement->effectiveStatus();
            if ($effective !== $entitlement->status) {
                $entitlement->status = $effective;
                $entitlement->save();
            }
        }

        return $entitlement;
    }

    public function require(Event $event): EventEntitlement
    {
        $entitlement = $this->current($event);

        if ($entitlement === null) {
            throw new EntitlementMissingException;
        }

        return $entitlement;
    }

    public function checkFeatureAccess(Event $event, string $feature): EventEntitlement
    {
        $entitlement = $this->require($event);
        if (! $entitlement->hasFeature($feature)) {
            throw new FeatureNotAvailableException(
                'Fitur "'.PlanFeatures::label($feature).'" tidak termasuk paket '.($entitlement->plan_name ?: 'event').' ini. Hubungi admin agar paket event disesuaikan.'
            );
        }

        return $entitlement;
    }

    /**
     * Keputusan akses terpusat: status entitlement x fitur x status event.
     */
    public function decide(Event $event, string $operation): array
    {
        $feature = $this->featureFor($operation);
        $entitlement = $this->current($event);

        if ($entitlement === null) {
            return $this->deny('Event ini belum memiliki entitlement. Hubungi admin untuk penugasan paket.', 'no_entitlement');
        }

        if ($feature !== null && ! $entitlement->hasFeature($feature)) {
            return $this->deny(
                'Fitur "'.PlanFeatures::label($feature).'" tidak termasuk paket '.$entitlement->plan_name.'.',
                'feature_disabled'
            );
        }

        $status = $entitlement->effectiveStatus();

        // Operasi baca (detail, export, laporan, tiket publik) selalu lolos —
        // tamu/panitia tidak dihukum saat akses organizer diblokir (S6/S15).
        if (in_array($operation, self::READ_OPS, true)) {
            return ['allowed' => true, 'message' => '', 'state' => 'ok'];
        }

        if (EntitlementStatus::blocksOperations($status)) {
            $messages = [
                EntitlementStatus::EXPIRED => 'Masa aktif paket event ini berakhir pada '.$entitlement->expires_at?->translatedFormat('d F Y').'. Ajukan perpanjangan akses untuk melanjutkan operasi.',
                EntitlementStatus::SUSPENDED => 'Akses event sedang ditangguhkan admin'.($entitlement->suspended_reason ? ': '.$entitlement->suspended_reason : '.'),
                EntitlementStatus::CANCELLED => 'Entitlement event ini dibatalkan. Hubungi admin.',
            ];

            return $this->deny($messages[$status], 'entitlement_'.$status);
        }

        if (in_array($operation, self::WRITE_OPS, true) && $status === EntitlementStatus::GRACE) {
            return $this->deny('Masa tenggang hanya mengizinkan check-in terakhir; tambah/edit tamu, import, staf, dan QR ditutup.', 'entitlement_grace');
        }

        // Operasi konfigurasi event diblokir saat grace — organizer tidak bisa mengubah
        // jadwal/setting event sambil paket sudah melewati batas akses normal.
        if (in_array($operation, self::CONFIG_OPS, true) && $status === EntitlementStatus::GRACE) {
            return $this->deny('Masa tenggang hanya mengizinkan check-in terakhir; perubahan konfigurasi event ditutup.', 'entitlement_grace');
        }

        if (in_array($operation, self::LIVE_OPS, true)) {
            if ($status === EntitlementStatus::PENDING) {
                return $this->deny('Operasional event belum dimulai — entitlement menunggu aktivasi (event masih draft).', 'entitlement_pending');
            }
            if ($operation === 'rsvp_public' && $status !== EntitlementStatus::ACTIVE) {
                return $this->deny('RSVP publik hanya terbuka saat akses event aktif.', 'entitlement_'.$status);
            }
            if ($operation === 'scanner') {
                // Status event bisa sedikit delay dari scheduler — pertimbangkan juga
                // status yang seharusnya berdasarkan waktu (computeAutoStatus).
                $effectiveEventStatus = $event->computeAutoStatus() ?? $event->status;
                if (! in_array($effectiveEventStatus, ['upcoming', 'ongoing'], true)) {
                    return $this->deny('Check-in operasional hanya untuk event berstatus akan datang / sedang berlangsung.', 'event_not_operational');
                }
            }
        }

        return ['allowed' => true, 'message' => '', 'state' => 'ok'];
    }

    public function assertOperational(Event $event): void
    {
        $decision = $this->decide($event, 'guest');
        if (! $decision['allowed']) {
            throw new EntitlementBlockedException($decision['message'], $decision['state']);
        }
    }

    /** Baca (detail/list/export/report) — butuh entitlement, tanpa blokir status. */
    public function assertReadable(Event $event): EventEntitlement
    {
        return $this->require($event);
    }

    /** Ubah konfigurasi/status event — blokir saat expired/suspended/cancelled, grace boleh. */
    public function assertConfigurable(Event $event): void
    {
        $decision = $this->decide($event, 'event_config');
        if (! $decision['allowed']) {
            throw new EntitlementBlockedException($decision['message'], $decision['state']);
        }
    }

    public function assertFeature(Event $event, string $feature): void
    {
        $this->checkFeatureAccess($event, $feature);
    }

    public function assertCanCreateInvitations(Event $event, int $n = 1, int $attendees = 1): void
    {
        $this->assertOperational($event);
        $this->usage->validateInvitationCreate($event, $n, $attendees);
    }

    public function validateEventSchedule(Event $event, ?EventEntitlement $entitlement, $starts, $ends): void
    {
        if ($starts === null) {
            return;
        }
        if ($ends !== null && $ends->lt($starts)) {
            throw new ScheduleInconsistentException('Tanggal selesai event tidak boleh lebih awal dari tanggal mulai.');
        }
        $limit = $entitlement?->limit('max_event_duration_days');
        if ($limit !== null) {
            $durationDays = (int) ceil(($ends ?? $starts)->diffInHours($starts) / 24) + 1;
            if ($durationDays > $limit) {
                throw new EventDurationExceededException(
                    "Durasi event {$durationDays} hari melebihi batas paket ({$limit} hari). Perpendek jadwal atau hubungi admin untuk menyesuaikan paket."
                );
            }
        }
    }

    /**
     * Recalc expiry saat tanggal event berubah (aturan finalisasi prompt.txt):
     * activated_at, post_event_access_duration_days, plan, limits, history DIPERTAHANKAN.
     *
     * @return array{changed:bool,expired:bool,new_expires:?string}
     */
    public function onScheduleChanged(Event $event): array
    {
        $entitlement = $this->current($event);
        if ($entitlement === null || $entitlement->validity_type !== 'event_grace') {
            return ['changed' => false, 'expired' => false, 'new_expires' => null];
        }

        $baseEnd = $event->operationalBaseEnd();
        [$expiresAt, $graceEndsAt] = $this->computeExpiry($entitlement, $baseEnd, $entitlement->activated_at);

        if ($expiresAt !== null && $entitlement->activated_at !== null && $expiresAt->lt($entitlement->activated_at)) {
            throw new ScheduleInconsistentException(
                'Tanggal event membuat masa akses berakhir sebelum waktu aktivasi ('
                .$entitlement->activated_at->translatedFormat('d F Y H:i').'). Hubungi admin.'
            );
        }

        $entitlement->expires_at = $expiresAt;
        $entitlement->grace_ends_at = $graceEndsAt;
        $entitlement->status = $entitlement->effectiveStatus();
        $entitlement->save();

        return [
            'changed' => true,
            'expired' => in_array($entitlement->status, [EntitlementStatus::EXPIRED, EntitlementStatus::GRACE], true),
            'new_expires' => $entitlement->expires_at?->toDateTimeString(),
        ];
    }

    public function onStatusTransition(Event $event, ?string $oldStatus, string $newStatus): void
    {
        if (in_array($newStatus, ['completed', 'archived'], true)) {
            Staff::deactivateForEvent($event);
        }

        if ($newStatus === 'archived') {
            $entitlement = $this->current($event);
            if ($entitlement !== null) {
                $this->cancel($entitlement, 'Event diarsipkan.');
            }

            return;
        }

        $entitlement = $this->current($event);
        $publishing = $oldStatus === 'draft' && in_array($newStatus, ['upcoming', 'ongoing'], true);

        if ($entitlement === null) {
            if ($publishing || $newStatus === 'completed') {
                $plan = $this->defaultPlanFor($event) ?? Plan::available()->first();
                if ($plan !== null) {
                    $this->allocate($event, $plan, [
                        'activation_type' => 'draft_publish',
                        'force_activate' => true,
                        'source' => 'auto_baseline',
                    ]);
                }
            }

            return;
        }

        if ($entitlement->status === EntitlementStatus::PENDING && $publishing) {
            $entitlement->status = EntitlementStatus::ACTIVE;
            $entitlement->activated_at = now();
            [$expiresAt, $graceEndsAt] = $this->computeExpiry($entitlement, $event->operationalBaseEnd(), $entitlement->activated_at);
            $entitlement->expires_at = $expiresAt;
            $entitlement->grace_ends_at = $graceEndsAt;
            $entitlement->save();
        } else {
            $this->current($event); // sinkronkan status waktu
        }
    }

    /**
     * Alokasi entitlement baru (plan purchase/upgrade/assign). Entitlement live lama
     * dipindah ke cancelled lebih dulu (riwayat tetap utuh, unique index terpenuhi).
     */
    public function allocate(Event $event, Plan $plan, array $options = []): EventEntitlement
    {
        return DB::transaction(function () use ($event, $plan, $options) {
            if (DB::connection()->getDriverName() !== 'sqlite') {
                Event::whereKey($event->id)->lockForUpdate()->first();
            }

            foreach ($event->entitlements()->whereIn('status', EntitlementStatus::ASSIGNED)->get() as $old) {
                $this->cancel($old, 'Diganti alokasi baru.', linkToNew: false);
            }

            $status = $event->status ?? 'draft';
            $activateNow = ($options['force_activate'] ?? false)
                || ($options['activated_at'] ?? null) !== null
                || in_array($status, ['upcoming', 'ongoing', 'completed'], true);

            $attributes = EventEntitlement::snapshotFromPlan($plan, [
                'event_id' => $event->id,
                'organizer_id' => $event->organizer_id,
                'allocation_source' => $options['source'] ?? 'admin_provision',
                'activation_type' => $options['activation_type'] ?? 'admin_assigned',
                'status' => $options['status'] ?? EntitlementStatus::PENDING,
                'payment_status' => $options['payment_status'] ?? 'unpaid',
                'assigned_by_user_id' => $options['user_id'] ?? null,
                'notes' => $options['notes'] ?? null,
            ]);

            foreach (array_intersect_key($options, array_flip(PlanLimits::KEYS)) as $key => $value) {
                $attributes[$key] = $value;
            }
            if (array_key_exists('post_event_access_duration_days', $options)) {
                $attributes['post_event_access_duration_days'] = $options['post_event_access_duration_days'];
            }
            if (array_key_exists('grace_period_hours', $options)) {
                $attributes['grace_period_hours'] = $options['grace_period_hours'];
            }

            if ($activateNow) {
                $activatedAt = $options['activated_at'] ?? now();
                $attributes['status'] = EntitlementStatus::ACTIVE;
                $attributes['activated_at'] = $activatedAt;
                $pending = new EventEntitlement($attributes);
                [$expiresAt, $graceEndsAt] = $this->computeExpiry($pending, $options['base_end'] ?? $event->operationalBaseEnd(), $activatedAt);
                $attributes['expires_at'] = $expiresAt;
                $attributes['grace_ends_at'] = $graceEndsAt;
            }

            $entitlement = EventEntitlement::create($attributes);

            if (! empty($options['parent_id'])) {
                $entitlement->parent_entitlement_id = $options['parent_id'];
            }
            if (! empty($options['transaction_id'])) {
                $entitlement->transaction_id = $options['transaction_id'];
            }
            if (! empty($options['parent_id']) || ! empty($options['transaction_id'])) {
                $entitlement->save();
            }

            return $entitlement;
        });
    }

    public function upgrade(Event $event, Plan $newPlan, int $userId, array $options = []): EventEntitlement
    {
        $current = $this->current($event);
        $usage = $this->usage->usage($event);

        $pairs = [
            'max_invitations' => ['invitations', 'Undangan'],
            'max_attendees' => ['attendees', 'Kapasitas peserta'],
            'max_staff' => ['staff', 'Staf'],
            'max_qr_codes' => ['qr_codes', 'QR code'],
            'max_rsvp_submissions' => ['rsvps', 'Submisi RSVP'],
            'max_checkin_attendees' => ['checkin_attendees', 'Peserta check-in'],
        ];
        $conflicts = [];
        foreach ($pairs as $key => [$usedKey, $label]) {
            $limit = $newPlan->limit($key);
            if ($limit !== null && $usage[$usedKey] > $limit) {
                $conflicts[] = $label.': terpakai '.$usage[$usedKey].' > batas baru '.$limit;
            }
        }
        if ($conflicts !== []) {
            throw new UsageExceedsNewLimitException($conflicts);
        }

        $this->assertPlanUsable($event, $newPlan);

        return $this->allocate($event, $newPlan, array_merge([
            'source' => 'self_upgrade',
            'activation_type' => 'admin_assigned',
            'user_id' => $userId,
            'parent_id' => $current?->id,
            'force_activate' => true,
            'payment_status' => $options['payment_status'] ?? 'paid',
        ], $options));
    }

    public function extend(Event $event, int $days, int $userId, array $options = []): EventEntitlement
    {
        $entitlement = $this->require($event);
        if (! $entitlement->allow_extension && ! ($options['force'] ?? false)) {
            throw new EntitlementBlockedException('Paket '.$entitlement->plan_name.' tidak mengizinkan perpanjangan. Perubahan akses hanya dapat dilakukan admin.', 'extension_not_allowed');
        }
        if ($entitlement->isPerpetual()) {
            throw new EntitlementBlockedException('Akses paket ini permanen — tidak ada yang perlu diperpanjang.', 'perpetual');
        }

        $now = now();
        $reference = $entitlement->grace_ends_at ?? $entitlement->expires_at;
        $reference = ($reference !== null && $reference->greaterThan($now)) ? $reference : $now;

        $entitlement->expires_at = $reference->copy()->addDays($days);
        $entitlement->grace_ends_at = $entitlement->expires_at->copy()->addHours((int) ($entitlement->grace_period_hours ?? 0));
        $entitlement->extended_count = (int) $entitlement->extended_count + 1;
        $entitlement->last_extended_at = $now;

        if ($entitlement->status !== EntitlementStatus::SUSPENDED && $entitlement->activated_at === null) {
            $entitlement->activated_at = $now;
        }
        $entitlement->status = $entitlement->effectiveStatus();
        $entitlement->save();

        return $entitlement;
    }

    public function suspend(EventEntitlement $entitlement, string $reason, int $userId): EventEntitlement
    {
        $entitlement->status = EntitlementStatus::SUSPENDED;
        $entitlement->suspended_reason = $reason;
        $entitlement->assigned_by_user_id = $userId;
        $entitlement->save();

        return $entitlement;
    }

    public function reactivate(EventEntitlement $entitlement, int $userId): EventEntitlement
    {
        $entitlement->suspended_reason = null;
        $entitlement->assigned_by_user_id = $userId;
        if ($entitlement->activated_at === null) {
            $entitlement->activated_at = now();
        }

        // Jika entitlement sudah expired saat direaktivasi dari suspensi,
        // perpanjang expires_at ke sekarang + 1 hari agar tidak langsung kembali expired.
        if ($entitlement->expires_at !== null && $entitlement->expires_at->isPast()) {
            $entitlement->expires_at = now()->addDay();
            $entitlement->grace_ends_at = $entitlement->expires_at->copy()->addHours(
                (int) ($entitlement->grace_period_hours ?? 0)
            );
        }

        // Hitung effective status sekali setelah semua field di-set, simpan satu kali saja.
        $entitlement->status = $entitlement->effectiveStatus();
        $entitlement->save();

        return $entitlement;
    }

    public function cancel(EventEntitlement $entitlement, string $reason = '', bool $linkToNew = true): void
    {
        $entitlement->status = EntitlementStatus::CANCELLED;
        $entitlement->notes = trim(($entitlement->notes ? $entitlement->notes.' | ' : '').'Dibatalkan: '.($reason ?: 'tanpa alasan'));
        $entitlement->save();

    }

    /** Backfill idempoten: pastikan setiap event punya entitlement hidup. */
    public function ensureBaselineFor(Event $event, ?Plan $plan = null): ?EventEntitlement
    {
        if ($this->current($event) !== null) {
            return $this->current($event);
        }

        $plan = $plan ?: $this->defaultPlanFor($event) ?: Plan::available()->first();
        if ($plan === null) {
            return null;
        }

        $usage = $this->usage->usage($event);
        $override = [];
        $pair = [
            'max_invitations' => 'invitations',
            'max_attendees' => 'attendees',
            'max_staff' => 'staff',
            'max_qr_codes' => 'qr_codes',
            'max_rsvp_submissions' => 'rsvps',
            'max_checkin_attendees' => 'checkin_attendees',
        ];
        foreach ($pair as $key => $usedKey) {
            $limit = $plan->limit($key);
            $override[$key] = $limit === null ? null : max($limit, $usage[$usedKey]);
        }

        $statusMap = [
            'draft' => EntitlementStatus::PENDING,
            'upcoming' => EntitlementStatus::ACTIVE,
            'ongoing' => EntitlementStatus::ACTIVE,
            'completed' => EntitlementStatus::ACTIVE,
            'archived' => EntitlementStatus::CANCELLED,
        ];
        $target = $statusMap[$event->status] ?? EntitlementStatus::PENDING;
        $activate = in_array($target, [EntitlementStatus::ACTIVE, EntitlementStatus::CANCELLED], true);

        $entitlement = $this->allocate($event, $plan, array_merge($override, [
            'source' => 'legacy_backfill',
            'activation_type' => 'admin_assigned',
            'force_activate' => $activate,
            'activated_at' => $activate ? ($event->created_at ?? now()) : null,
            'payment_status' => 'simulated',
            'notes' => 'Entitlement kompatibilitas hasil migrasi Phase 4.',
        ]));

        if ($target === EntitlementStatus::CANCELLED) {
            $entitlement->status = EntitlementStatus::CANCELLED;
            $entitlement->save();
        }

        return $entitlement;
    }

    public function reconcile(?string $at = null): int
    {
        $changed = 0;
        EventEntitlement::query()
            ->whereIn('status', [EntitlementStatus::ACTIVE, EntitlementStatus::GRACE])
            ->chunkById(500, function ($rows) use (&$changed) {
                foreach ($rows as $entitlement) {
                    $effective = $entitlement->effectiveStatus();
                    if ($effective !== $entitlement->status) {
                        $entitlement->status = $effective;
                        $entitlement->save();
                        $changed++;
                    }
                }
            });

        return $changed;
    }

    public function getEventEntitlement(Event $event): ?EventEntitlement
    {
        return $this->current($event);
    }

    public function getEventUsage(Event $event): array
    {
        return $this->usage->usage($event);
    }

    public function getRemainingUsage(Event $event): array
    {
        return $this->usage->remaining($event);
    }

    public function validateInvitationCreation(Event $event, int $n = 1, int $attendees = 1): void
    {
        $this->assertCanCreateInvitations($event, $n, $attendees);
    }

    public function validateAttendeeCapacity(Event $event): void
    {
        $this->assertOperational($event);
    }

    public function validateStaffCreation(Event $event): void
    {
        // Hanya periksa fitur dan status entitlement — kuota staf aktual dicek
        // di dalam DB::transaction dengan lockEvent() di controller agar race-condition safe.
        $this->checkFeatureAccess($event, 'staff_management');
        $this->assertOperational($event);
    }

    public function validateQrGeneration(Event $event): void
    {
        $this->checkFeatureAccess($event, 'qr_generation');
        $this->assertOperational($event);
    }

    public function validateRsvpSubmission(Event $event, $guest, string $status): void
    {
        $this->checkFeatureAccess($event, 'rsvp');
        $decision = $this->decide($event, 'rsvp_public');
        if (! $decision['allowed']) {
            throw new EntitlementBlockedException($decision['message'], $decision['state']);
        }
        $this->usage->validateRsvpSubmission($event, $guest, $status);
    }

    public function validateCheckinOperation(Event $event, $guest, int $attendees, bool $manual = false): void
    {
        $feature = $manual ? 'manual_checkin' : 'qr_scanner';
        $this->checkFeatureAccess($event, $feature);
        $operation = $manual ? 'manual_checkin' : 'scanner';
        $decision = $this->decide($event, $operation);
        if (! $decision['allowed']) {
            throw new EntitlementBlockedException($decision['message'], $decision['state']);
        }
        $this->usage->validateCheckIn($event, $guest, $attendees);
    }

    public function validateEventAccess(Event $event): void
    {
        $this->require($event);
    }

    public function assertPlanUsable(Event $event, Plan $plan): void
    {
        if (! $plan->isActiveForSale()) {
            throw new PlanNotAvailableException(
                'Paket "'.($plan->name ?? '—').'" tidak tersedia untuk alokasi baru (status: '.$plan->status.').'
            );
        }

        $maxDays = $plan->limit('max_event_duration_days');
        if ($maxDays !== null && $event->starts_at !== null) {
            $ends = $event->ends_at ?? $event->starts_at;
            $durationDays = (int) ceil($ends->diffInHours($event->starts_at) / 24) + 1;
            if ($durationDays > $maxDays) {
                throw new EventDurationExceededException(
                    "Jadwal event {$durationDays} hari melebihi durasi maksimal paket {$plan->name} ({$maxDays} hari)."
                );
            }
        }
    }

    private function featureFor(string $operation): ?string
    {
        return [
            // 'guest' dan 'guest_manage' tidak di-gate oleh feature tertentu —
            // operasional guest management adalah hak dasar paket yang aktif.
            // QR generation adalah fitur berbayar terpisah, bukan prasyarat tambah tamu.
            'guest' => null,
            'guest_manage' => null,
            'import' => 'guest_import',
            'export' => 'guest_export',
            'staff' => 'staff_management',
            'staff_manage' => 'staff_management',
            'qr' => 'qr_generation',
            'digital_ticket' => 'digital_ticket',
            'scanner' => 'qr_scanner',
            'manual_checkin' => 'manual_checkin',
            'rsvp_public' => 'rsvp',
            'attendance_reports' => 'attendance_reports',
        ][$operation] ?? null;
    }

    /** @return array{0:?Carbon,1:?Carbon} */
    private function computeExpiry(EventEntitlement|array $entitlement, $baseEnd, $activatedAt): array
    {
        $type = $entitlement instanceof EventEntitlement
            ? $entitlement->validity_type
            : ($entitlement['validity_type'] ?? 'event_grace');

        if ($type === 'perpetual') {
            return [null, null];
        }

        if ($type === 'fixed_days') {
            $days = (int) ($entitlement instanceof EventEntitlement ? $entitlement->validity_duration_days : ($entitlement['validity_duration_days'] ?? 30));
            $expires = $activatedAt ? $activatedAt->copy()->addDays($days) : null;
        } else {
            $postDays = (int) ($entitlement instanceof EventEntitlement ? $entitlement->post_event_access_duration_days : ($entitlement['post_event_access_duration_days'] ?? config('eventpass.defaults.post_event_access_days', 7)));
            $expires = $baseEnd?->copy()->addDays(max(0, $postDays));
        }

        $graceHours = (int) ($entitlement instanceof EventEntitlement ? $entitlement->grace_period_hours : ($entitlement['grace_period_hours'] ?? 0));
        $grace = $expires !== null && $graceHours > 0 ? $expires->copy()->addHours($graceHours) : null;

        return [$expires, $grace];
    }

    private function defaultPlanFor(Event $event): ?Plan
    {
        $organizer = $event->organizer ?? Organizer::find($event->organizer_id);
        $user = $organizer?->user ?? User::find($organizer?->user_id);

        return $user?->plan ?: Plan::available()->first();
    }

    private function deny(string $message, string $state): array
    {
        return ['allowed' => false, 'message' => $message, 'state' => $state];
    }
}
