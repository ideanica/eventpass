<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Organizer;
use App\Models\Plan;
use App\Models\User;
use App\Services\EntitlementService;
use App\Support\EntitlementStatus;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data demo Phase 4 — hanya dijalankan manual:
 *   php artisan db:seed --class=Database\\Seeders\\Phase4DemoSeeder
 *
 * Membuat 4 event milik organizer demo dengan 4 status entitlement berbeda
 * (active / grace / expired / suspended) supaya matriks akses bisa dicoba.
 * Idempoten: event lama dengan nama sama dipakai ulang.
 */
class Phase4DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrNew(['email' => 'demo@eventpass.test']);
        if (! $user->exists) {
            $user->fill(['name' => 'Demo Organizer', 'password' => Hash::make('password'), 'role' => 'user']);
            $user->save();
        }
        $organizer = Organizer::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => 'Demo Organizer Events', 'email' => 'demo@eventpass.test', 'plan' => 'free']
        );

        $pro = Plan::where('slug', 'pro')->first() ?? Plan::where('status', 'active')->orderBy('display_order')->first();
        if ($pro === null) {
            $this->command?->error('Tidak ada plan active — jalankan PlanAndAdminSeeder dulu.');

            return;
        }

        $svc = app(EntitlementService::class);

        // 1) AKTIF — event akan datang, akses berjalan.
        $active = $this->event($organizer->id, 'Demo — Akses Aktif (Pro)', 'upcoming', '+25 days');
        $svc->allocate($active, $pro, [
            'source' => 'admin_provision', 'payment_status' => 'paid',
            'user_id' => $user->id, 'notes' => 'Demo: entitlement aktif.', 'force_activate' => true,
        ]);

        // 2) MASA TENGGANG — event lewat, expires lewat, grace masih terbuka.
        $grace = $this->event($organizer->id, 'Demo — Masa Tenggang', 'completed', '-20 days');
        $ent = $svc->allocate($grace, $pro, [
            'source' => 'admin_provision', 'payment_status' => 'paid',
            'user_id' => $user->id, 'notes' => 'Demo: masa tenggang (check-in masih boleh, import tidak).', 'force_activate' => true,
        ]);
        $ent->expires_at = now()->subDay();
        $ent->grace_ends_at = now()->addDays(2);
        $ent->save();

        // 3) KEDALUWARSA — semua periode akses lewat.
        $expired = $this->event($organizer->id, 'Demo — Kedaluwarsa', 'completed', '-60 days');
        $ent = $svc->allocate($expired, $pro, [
            'source' => 'admin_provision', 'payment_status' => 'paid',
            'user_id' => $user->id, 'notes' => 'Demo: kedaluwarsa (tulis tertutup, baca & ekspor tetap bisa).', 'force_activate' => true,
        ]);
        $ent->expires_at = now()->subWeek();
        $ent->grace_ends_at = now()->subDays(5);
        $ent->status = EntitlementStatus::EXPIRED;
        $ent->save();

        // 4) SUSPEN — oleh admin.
        $suspended = $this->event($organizer->id, 'Demo — Disuspensi Admin', 'upcoming', '+10 days');
        $ent = $svc->allocate($suspended, $pro, [
            'source' => 'admin_provision', 'payment_status' => 'unpaid',
            'user_id' => $user->id, 'notes' => 'Demo: suspensi admin.', 'force_activate' => true,
        ]);
        $svc->suspend($ent, 'Demo: menunggak pembayaran (suspensi manual).', $user->id);

        $this->command?->info('Phase4DemoSeeder: 4 event demo entitlement siap (login demo@eventpass.test / password).');
    }

    private function event(int $organizerId, string $name, string $status, string $startOffset): Event
    {
        return Event::updateOrCreate(
            ['name' => $name, 'organizer_id' => $organizerId],
            [
                'category' => 'Seminar',
                'description' => 'Event demo Phase 4 — status entitlement: '.ucfirst($status).'.',
                'starts_at' => $startOffset,
                'ends_at' => null,
                'venue_name' => 'Kantor Demo',
                'venue_address' => 'Jl. Demo No. 1',
                'status' => $status,
                'rsvp_enabled' => true,
                'allow_plus_one' => true,
            ]
        );
    }
}
