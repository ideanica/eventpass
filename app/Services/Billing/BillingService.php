<?php

namespace App\Services\Billing;

use App\Models\Event;
use App\Models\Plan;
use App\Models\Transaction;
use App\Services\EntitlementService;
use App\Services\Exceptions\EntitlementBlockedException;
use App\Services\Exceptions\PlanNotAvailableException;
use App\Services\Exceptions\UsageExceedsNewLimitException;
use App\Support\EntitlementStatus;
use Illuminate\Support\Facades\DB;

/**
 * Mock billing Phase 4. View TIDAK pernah menghitung harga atau mengubah status
 * transaksi — semuanya lewat service ini.
 */
class BillingService
{
    public function __construct(
        private EntitlementService $entitlements,
        private PaymentGateway $gateway,
    ) {}

    public function priceFor(Plan $plan, string $type, ?int $days = null): int
    {
        $price = (int) $plan->price;

        return match ($type) {
            'event_extension' => (int) round($price * max(1, (int) $days) / max(1, (int) ($plan->validity_duration_days ?: 30))),
            'admin_assignment', 'refund', 'cancellation' => 0,
            default => $price,
        };
    }

    public function quote(Event $event, Plan $plan, string $type, int $amount, ?string $notes = null, ?int $userId = null, ?int $durationDays = null): Transaction
    {
        return Transaction::create([
            'reference' => Transaction::generateReference(),
            'organizer_id' => $event->organizer_id,
            'event_id' => $event->id,
            'event_name_snapshot' => $event->name,
            'plan_id' => $plan->id,
            'plan_name_snapshot' => $plan->name,
            'plan_price_snapshot' => (int) $plan->price,
            'transaction_type' => $type,
            'amount' => $amount,
            'currency' => $plan->currency ?: 'IDR',
            'status' => 'pending',
            'duration_days' => $durationDays,
            'payment_gateway' => 'simulated',
            'created_by_user_id' => $userId,
            'notes' => $notes,
        ]);
    }

    /** Member mengajukan upgrade paket event → transaksi pending (menunggu admin). */
    public function requestUpgrade(Event $event, Plan $newPlan, int $userId): Transaction
    {
        if (! $newPlan->isActiveForSale()) {
            throw new PlanNotAvailableException('Paket "'.$newPlan->name.'" tidak tersedia untuk dipilih.');
        }

        // Validasi konflik limit vs usage lebih dulu (lempar UsageExceedsNewLimitException).
        $this->conflictsFor($event, $newPlan);
        $this->entitlements->assertPlanUsable($event, $newPlan);

        $current = $this->entitlements->current($event);

        return $this->quote(
            $event, $newPlan, 'plan_upgrade',
            amount: max(0, (int) $newPlan->price - (int) ($current?->plan_price_snapshot ?? 0)),
            notes: 'Pengajuan upgrade ke '.$newPlan->name.' (simulasi — menunggu konfirmasi admin).',
            userId: $userId,
        );
    }

    /** Member mengajukan perpanjangan akses → transaksi pending. */
    public function requestExtension(Event $event, int $days, int $userId): Transaction
    {
        $entitlement = $this->entitlements->require($event);
        if (! $entitlement->allow_extension) {
            throw new EntitlementBlockedException('Paket '.$entitlement->plan_name.' tidak mengizinkan perpanjangan. Ajukan upgrade paket.', 'extension_not_allowed');
        }
        if ($entitlement->isPerpetual()) {
            throw new EntitlementBlockedException('Akses paket ini permanen — tidak ada yang perlu diperpanjang.', 'perpetual');
        }
        $plan = $entitlement->plan ?? Plan::find($entitlement->plan_id);
        if ($plan === null) {
            throw new PlanNotAvailableException('Paket entitlement tidak ditemukan — hubungi admin.');
        }

        return $this->quote(
            $event, $plan, 'event_extension',
            amount: $this->priceFor($plan, 'event_extension', $days),
            notes: "Pengajuan perpanjangan akses {$days} hari (simulasi — menunggu konfirmasi admin).",
            userId: $userId,
            durationDays: $days,
        );
    }

    /** Admin mengonfirmasi transaksi pending → completed + perubahan entitlement diterapkan. */
    public function confirmTransaction(Transaction $transaction, int $adminUserId): Transaction
    {
        return DB::transaction(function () use ($transaction, $adminUserId) {
            if ($transaction->status !== 'pending') {
                throw new EntitlementBlockedException('Transaksi '.$transaction->reference.' bukan berstatus menunggu konfirmasi.', 'transaction_not_pending');
            }

            $result = $this->gateway->charge($transaction);
            if (! $result['success']) {
                $transaction->update(['status' => 'failed', 'notes' => ($transaction->notes ? $transaction->notes.' | ' : '').'Gagal: '.$result['message']]);

                return $transaction;
            }

            $this->markCompleted($transaction, $result['reference']);
            $this->applyCompleted($transaction, $adminUserId);

            return $transaction->fresh();
        });
    }

    public function markCompleted(Transaction $transaction, string $gatewayReference): void
    {
        $transaction->update([
            'status' => 'completed',
            'gateway_reference' => $gatewayReference,
            'completed_at' => now(),
        ]);
    }

    public function cancelTransaction(Transaction $transaction, string $reason, int $userId): Transaction
    {
        $transaction->update([
            'status' => 'cancelled',
            'notes' => ($transaction->notes ? $transaction->notes.' | ' : '').'Dibatalkan: '.$reason,
        ]);
        if ($transaction->entitlement_id && $transaction->transaction_type === 'plan_purchase') {
            $entitlement = $transaction->entitlement;
            if ($entitlement !== null && $entitlement->effectiveStatus() === EntitlementStatus::PENDING) {
                $this->entitlements->cancel($entitlement, 'Transaksi dibatalkan.');
            }
        }

        return $transaction;
    }

    public function refundTransaction(Transaction $transaction, string $reason, int $userId): Transaction
    {
        $result = $this->gateway->refund($transaction);

        $refund = Transaction::create([
            'reference' => Transaction::generateReference(),
            'organizer_id' => $transaction->organizer_id,
            'event_id' => $transaction->event_id,
            'event_name_snapshot' => $transaction->event_name_snapshot,
            'entitlement_id' => $transaction->entitlement_id,
            'plan_id' => $transaction->plan_id,
            'plan_name_snapshot' => $transaction->plan_name_snapshot,
            'plan_price_snapshot' => $transaction->plan_price_snapshot,
            'transaction_type' => 'refund',
            'amount' => (int) $transaction->amount,
            'currency' => $transaction->currency,
            'status' => $result['success'] ? 'completed' : 'failed',
            'payment_gateway' => 'simulated',
            'gateway_reference' => $result['reference'],
            'completed_at' => $result['success'] ? now() : null,
            'created_by_user_id' => $userId,
            'notes' => 'Refund untuk '.$transaction->reference.': '.$reason.' (simulasi)',
        ]);

        if ($transaction->entitlement && $result['success']) {
            $this->entitlements->cancel($transaction->entitlement, 'Refund '.$refund->reference.'.');
        }

        return $refund;
    }

    /** @return array<int,string> daftar konflik limit vs usage */
    public function conflictsFor(Event $event, Plan $newPlan): array
    {
        $usage = $this->entitlements->getEventUsage($event);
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

        return $conflicts;
    }

    private function applyCompleted(Transaction $transaction, int $userId): void
    {
        $event = $transaction->event;
        if ($event === null) {
            return;
        }

        match ($transaction->transaction_type) {
            'plan_upgrade' => $this->applyUpgrade($event, $transaction, $userId),
            'event_extension' => $this->entitlements->extend(
                $event,
                max(1, (int) ($transaction->duration_days ?: 7)),
                $userId,
                ['force' => true, 'payment_status' => 'paid'],
            ),
            default => $this->entitlements->current($event),
        };

        if ($transaction->entitlement_id === null) {
            $live = $this->entitlements->current($event);
            if ($live !== null) {
                $live->transaction_id = $transaction->id;
                $live->payment_status = 'paid';
                $live->save();
                $transaction->entitlement_id = $live->id;
                $transaction->save();
            }
        }
    }

    private function applyUpgrade(Event $event, Transaction $transaction, int $userId): void
    {
        $plan = $transaction->plan ?? Plan::find($transaction->plan_id);
        if ($plan === null) {
            throw new PlanNotAvailableException('Paket pada transaksi tidak ditemukan.');
        }
        $live = $this->entitlements->current($event);
        if ($live !== null && $live->status === EntitlementStatus::CANCELLED) {
            return;
        }

        $new = $this->entitlements->upgrade($event, $plan, $userId, [
            'payment_status' => 'paid',
            'source' => 'self_upgrade',
            'transaction_id' => $transaction->id,
        ]);

        if ($transaction->entitlement_id === null) {
            $transaction->entitlement_id = $new->id;
            $transaction->save();
        }
    }
}
