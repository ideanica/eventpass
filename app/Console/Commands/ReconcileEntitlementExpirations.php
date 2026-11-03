<?php

namespace App\Console\Commands;

use App\Models\EventEntitlement;
use App\Services\EntitlementService;
use App\Support\EntitlementStatus;
use Illuminate\Console\Command;

class ReconcileEntitlementExpirations extends Command
{
    protected $signature = 'expiration:reconcile {--event= : Hanya entitlement satu event} {--dry-run}';

    protected $description = 'Transisi otomatis active -> grace -> expired berdasarkan waktu (tanpa menghapus data)';

    public function handle(EntitlementService $entitlements): int
    {
        if ($this->option('dry-run')) {
            $query = EventEntitlement::query()
                ->whereIn('status', [EntitlementStatus::ACTIVE, EntitlementStatus::GRACE]);
            if ($id = $this->option('event')) {
                $query->where('event_id', $id);
            }
            $changed = 0;
            foreach ($query->cursor() as $entitlement) {
                $effective = $entitlement->effectiveStatus();
                if ($effective !== $entitlement->status) {
                    $this->line("Entitlement #{$entitlement->id} (event {$entitlement->event_id}): {$entitlement->status} -> {$effective}");
                    $changed++;
                }
            }
            $this->info('[dry-run] '.$changed.' entitlement akan diubah.');

            return self::SUCCESS;
        }

        $changed = $entitlements->reconcile();
        $this->info($changed.' entitlement disinkronkan.');

        return self::SUCCESS;
    }
}
