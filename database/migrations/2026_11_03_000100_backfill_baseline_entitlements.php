<?php

use App\Models\Event;
use App\Services\EntitlementService;
use App\Support\EntitlementStatus;
use Illuminate\Database\Migrations\Migration;

/**
 * Data migration idempoten: setiap event existing mendapat entitlement baseline
 * dengan limit >= usage saat ini (tidak ada data lama yang tiba-tiba melanggar).
 */
return new class extends Migration
{
    public function up(): void
    {
        $entitlements = app(EntitlementService::class);

        foreach (Event::cursor() as $event) {
            $hasLive = $event->entitlements()->whereIn('status', EntitlementStatus::LIVE)->exists();
            if (! $hasLive) {
                $entitlements->ensureBaselineFor($event);
            }
        }
    }

    public function down(): void
    {
        // Baris legacy (allocation_source=legacy_backfill) dibiarkan; rollback
        // struktur ditangani migration create_event_entitlements.
    }
};
