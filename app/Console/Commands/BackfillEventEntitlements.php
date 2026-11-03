<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Services\EntitlementService;
use App\Support\EntitlementStatus;
use Illuminate\Console\Command;

class BackfillEventEntitlements extends Command
{
    protected $signature = 'entitlements:backfill {--event= : Hanya event dengan id tertentu} {--dry-run : Tampilkan tanpa menulis}';

    protected $description = 'Buat entitlement baseline (kompatibilitas) untuk event yang belum punya entitlement hidup';

    public function handle(EntitlementService $entitlements): int
    {
        $query = Event::query();
        if ($id = $this->option('event')) {
            $query->whereKey($id);
        }

        $dryRun = (bool) $this->option('dry-run');
        $created = 0;

        foreach ($query->cursor() as $event) {
            $hasLive = $event->entitlements()->whereIn('status', EntitlementStatus::LIVE)->exists();
            if ($hasLive) {
                $this->line("Event #{$event->id} {$event->name}: sudah punya entitlement — dilewati.");

                continue;
            }
            if ($dryRun) {
                $this->info("Event #{$event->id} {$event->name} (status {$event->status}): AKAN dibuatkan entitlement baseline.");
                $created++;

                continue;
            }
            $entitlement = $entitlements->ensureBaselineFor($event);
            $this->info("Event #{$event->id} {$event->name}: entitlement '".$entitlement?->plan_name."' status {$entitlement?->status}.");
            $created++;
        }

        $this->info(($dryRun ? '[dry-run] ' : '').$created.' event diproses.');

        return self::SUCCESS;
    }
}
