<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Services\EntitlementService;
use Illuminate\Console\Command;

/**
 * Sinkronisasi status event secara otomatis berdasarkan jadwal (starts_at / ends_at).
 *
 * Aturan transisi:
 *   draft     → upcoming   : bila starts_at > sekarang  (event dipublikasi, belum dimulai)
 *   draft     → ongoing    : bila starts_at ≤ sekarang ≤ ends_at (langsung ongoing saat publish)
 *   upcoming  → ongoing    : bila starts_at ≤ sekarang  (event mulai)
 *   ongoing   → completed  : bila ends_at < sekarang    (event selesai)
 *   upcoming  → completed  : bila ends_at < sekarang    (edge: tanpa ends_at tidak pernah auto-complete)
 *
 * Status yang TIDAK disentuh oleh command ini:
 *   - archived  : terminal, hanya admin yang bisa mengarsipkan
 *   - draft     : event draft tanpa entitlement tidak otomatis dipublikasikan —
 *                 admin/provisioninglah yang "menerbitkan" dengan memberikan entitlement
 *
 * Side-effect penting:
 *   - Setiap transisi memanggil EntitlementService::onStatusTransition() agar
 *     entitlement, staf, dsb. ikut tersinkronkan.
 */
class SyncEventStatuses extends Command
{
    protected $signature = 'events:sync-status
                            {--dry-run : Tampilkan perubahan tanpa menyimpan}
                            {--event= : Hanya sinkronisasi satu event (ID)}';

    protected $description = 'Transisi otomatis status event (upcoming/ongoing/completed) berdasarkan jadwal';

    public function handle(EntitlementService $entitlements): int
    {
        $dryRun = $this->option('dry-run');
        $onlyEvent = $this->option('event');

        // Ambil event yang berpotensi butuh transisi — jangan sentuh archived
        $query = Event::whereNotIn('status', ['archived'])
            ->with('entitlement');

        if ($onlyEvent) {
            $query->whereKey((int) $onlyEvent);
        }

        $changed = 0;

        foreach ($query->cursor() as $event) {
            // Gunakan computeAutoStatus() dari model agar logika tidak terduplikasi.
            $newStatus = $event->computeAutoStatus();

            if ($newStatus === null || $newStatus === $event->status) {
                continue;
            }

            if ($dryRun) {
                $this->line(sprintf(
                    'Event #%d "%s": %s → %s',
                    $event->id,
                    $event->name,
                    $event->status,
                    $newStatus
                ));
                $changed++;
                continue;
            }

            $oldStatus = $event->status;
            $event->status = $newStatus;
            $event->save();

            // Efek samping: aktifkan entitlement, nonaktifkan staf, dsb.
            $entitlements->onStatusTransition($event, $oldStatus, $newStatus);

            $this->line(sprintf(
                'Event #%d "%s": %s → %s',
                $event->id,
                $event->name,
                $oldStatus,
                $newStatus
            ));

            $changed++;
        }

        $prefix = $dryRun ? '[dry-run] ' : '';
        $this->info($prefix.$changed.' event status disinkronkan.');

        return self::SUCCESS;
    }

}
