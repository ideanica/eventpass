<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Staff;
use Illuminate\Console\Command;

class DeactivateEndedEventStaff extends Command
{
    protected $signature = 'staff:deactivate-ended {--dry-run}';

    protected $description = 'Nonaktifkan staf (tanpa menghapus) pada event yang sudah berakhir (status completed/archived atau ends_at terlewat)';

    public function handle(): int
    {
        $eventIds = Event::where(function ($q) {
            $q->whereIn('status', ['completed', 'archived'])
                ->orWhere(function ($q2) {
                    $q2->whereNotNull('ends_at')->where('ends_at', '<', now());
                });
        })->pluck('id');

        $affected = Staff::whereIn('event_id', $eventIds)
            ->whereIn('status', [Staff::STATUS_INVITED, Staff::STATUS_ACTIVE])
            ->count();

        if ($this->option('dry-run')) {
            $this->info("[dry-run] {$affected} staf akan dinonaktifkan.");

            return self::SUCCESS;
        }

        Staff::whereIn('event_id', $eventIds)
            ->whereIn('status', [Staff::STATUS_INVITED, Staff::STATUS_ACTIVE])
            ->update(['status' => Staff::STATUS_INACTIVE]);

        $this->info($affected.' staf dinonaktifkan.');

        return self::SUCCESS;
    }
}
