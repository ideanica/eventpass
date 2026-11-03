<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Plan;
use App\Services\Billing\BillingService;
use App\Services\Exceptions\PlanNotAvailableException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventProvisioningService
{
    public function __construct(
        private EntitlementService $entitlements,
        private BillingService $billing,
    ) {}

    /**
     * Buat event + alokasi entitlement + transaksi dalam satu operasi koheren (admin only).
     */
    public function create(array $eventData, Plan $plan, array $allocation, int $userId): Event
    {
        return DB::transaction(function () use ($eventData, $plan, $allocation, $userId) {
            if (! $plan->isActiveForSale()) {
                throw new PlanNotAvailableException(
                    'Paket "'.$plan->name.'" tidak aktif — arsipkan/inaktif tidak bisa dialokasikan ke event baru.'
                );
            }

            $event = Event::create($eventData);
            $entitlements = $this->entitlements;
            $entitlements->assertPlanUsable($event, $plan);

            $transaction = $this->billing->quote(
                $event, $plan, 'admin_assignment',
                amount: 0,
                notes: $allocation['notes'] ?? 'Pembuatan event oleh admin (transaksi simulasi).',
                userId: $userId,
            );

            $entitlement = $entitlements->allocate($event, $plan, array_merge($allocation, [
                'source' => 'admin_provision',
                'activation_type' => $allocation['activation_type'] ?? 'admin_assigned',
                'user_id' => $userId,
                'transaction_id' => $transaction->id,
                'payment_status' => ($allocation['payment_status'] ?? 'paid') === 'paid' ? 'paid' : 'unpaid',
            ]));

            $transaction->entitlement_id = $entitlement->id;
            $transaction->save();

            if (($allocation['payment_status'] ?? 'paid') === 'paid') {
                $this->billing->markCompleted($transaction, 'SIM-'.strtoupper(Str::random(10)));
            }

            return $event->fresh();
        });
    }
}
