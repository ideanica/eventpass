<?php

namespace Database\Seeders;

use App\Models\Organizer;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PlanAndAdminSeeder extends Seeder
{
    public function run(): void
    {
        $this->configurePlan('Gratis', [
            'slug' => 'gratis',
            'description' => 'Paket awal untuk mencoba EventPass.',
            'long_description' => 'Cocok untuk event kecil. Termasuk pembuatan undangan, QR, scanner dasar, dan RSVP.',
            'price' => 0,
            'currency' => 'IDR',
            'billing_type' => 'per_event',
            'status' => 'active',
            'display_order' => 1,
            'max_invitations' => 20,
            'max_attendees' => 40,
            'max_staff' => 1,
            'max_event_duration_days' => 3,
            'max_qr_codes' => 20,
            'max_rsvp_submissions' => 80,
            'max_checkin_attendees' => 40,
            'qr_generation' => true,
            'guest_import' => true,
            'guest_export' => false,
            'rsvp' => true,
            'digital_ticket' => true,
            'qr_scanner' => true,
            'manual_checkin' => true,
            'attendance_reports' => false,
            'staff_management' => false,
            'custom_branding' => false,
            'validity_type' => 'event_grace',
            'validity_duration_days' => null,
            'grace_period_hours' => 72,
            'allow_extension' => true,
            'post_event_access_duration_days' => 7,
        ], force: true);

        $this->configurePlan('Starter', [
            'slug' => 'starter',
            'description' => 'Untuk event kecil-menengah berbayar pertama Anda.',
            'long_description' => '300 undangan digital dengan QR pribadi, RSVP, ekspor tamu, laporan kehadiran, dan manajemen staf dasar.',
            'price' => 100000,
            'currency' => 'IDR',
            'billing_type' => 'per_event',
            'status' => 'active',
            'display_order' => 2,
            'max_invitations' => 300,
            'max_attendees' => 600,
            'max_staff' => 3,
            'max_event_duration_days' => 7,
            'max_qr_codes' => 300,
            'max_rsvp_submissions' => 1500,
            'max_checkin_attendees' => 600,
            'qr_generation' => true,
            'guest_import' => true,
            'guest_export' => true,
            'rsvp' => true,
            'digital_ticket' => true,
            'qr_scanner' => true,
            'manual_checkin' => true,
            'attendance_reports' => true,
            'staff_management' => true,
            'custom_branding' => false,
            'validity_type' => 'event_grace',
            'validity_duration_days' => null,
            'grace_period_hours' => 72,
            'allow_extension' => true,
            'post_event_access_duration_days' => 7,
        ]);

        $this->configurePlan('Pro', [
            'slug' => 'pro',
            'description' => 'Untuk event berskala besar.',
            'long_description' => '1000 undangan, kuota lebih besar plus ekspor tamu, laporan kehadiran, dan manajemen staf.',
            'price' => 200000,
            'currency' => 'IDR',
            'billing_type' => 'per_event',
            'status' => 'active',
            'display_order' => 3,
            'max_invitations' => 1000,
            'max_attendees' => 2000,
            'max_staff' => 10,
            'max_event_duration_days' => 14,
            'max_qr_codes' => 1000,
            'max_rsvp_submissions' => 5000,
            'max_checkin_attendees' => 2000,
            'qr_generation' => true,
            'guest_import' => true,
            'guest_export' => true,
            'rsvp' => true,
            'digital_ticket' => true,
            'qr_scanner' => true,
            'manual_checkin' => true,
            'attendance_reports' => true,
            'staff_management' => true,
            'custom_branding' => false,
            'validity_type' => 'event_grace',
            'validity_duration_days' => null,
            'grace_period_hours' => 168,
            'allow_extension' => true,
            'post_event_access_duration_days' => 14,
        ]);

        $this->configurePlan('Business', [
            'slug' => 'business',
            'description' => 'Untuk event korporat berskala sangat besar.',
            'long_description' => '3000 undangan, kuota terbesar, semua fitur aktif termasuk custom branding.',
            'price' => 399000,
            'currency' => 'IDR',
            'billing_type' => 'per_event',
            'status' => 'active',
            'display_order' => 4,
            'max_invitations' => 3000,
            'max_attendees' => 6000,
            'max_staff' => 25,
            'max_event_duration_days' => 30,
            'max_qr_codes' => 3000,
            'max_rsvp_submissions' => 15000,
            'max_checkin_attendees' => 6000,
            'qr_generation' => true,
            'guest_import' => true,
            'guest_export' => true,
            'rsvp' => true,
            'digital_ticket' => true,
            'qr_scanner' => true,
            'manual_checkin' => true,
            'attendance_reports' => true,
            'staff_management' => true,
            'custom_branding' => true,
            'validity_type' => 'event_grace',
            'validity_duration_days' => null,
            'grace_period_hours' => 168,
            'allow_extension' => true,
            'post_event_access_duration_days' => 30,
        ]);

        // Unlimited tidak lagi ada di katalog (digantikan Business). Baris lama dihapus;
        // riwayat alokasi tetap terbaca karena FK plan_id memakai nullOnDelete dan
        // entitlement menyimpan snapshot nama/harga/limit plan.
        Plan::where('slug', 'unlimited')->delete();

        $admin = User::firstOrCreate(['email' => 'admin@eventpass.test'], [
            'name' => 'Admin EventPass',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);
        // Admin tidak memakai plan — admin yang mengelola plan.
        $admin->update(['role' => 'admin', 'plan_id' => null]);
        Organizer::firstOrCreate(['user_id' => $admin->id], ['name' => 'Admin Events', 'email' => $admin->email]);

        $gratis = Plan::firstWhere('name', 'Gratis');

        // User lama tanpa paket dipaketkan ke Gratis.
        User::whereNull('plan_id')->where('role', '!=', 'admin')->update(['plan_id' => $gratis?->id]);
    }

    /**
     * Idempoten + guarded: buat plan bila belum ada; untuk plan existing, isi
     * konfigurasi Phase 4 (harga/fitur/masa berlaku) tetapi JANGAN menimpa nilai
     * limit yang sudah diset admin di Neon (mis. max_invitations Pro). max_invitations
     * dikelola lewat kolom lama max_guests agar accessor legacy tetap konsisten.
     * $force = true memaksa sinkron max_invitations (dipakai Gratis yang
     * kuota katalognya ditentukan pusat, bukan admin).
     *
     * @param  array<string,mixed>  $config
     */
    private function configurePlan(string $name, array $config, bool $force = false): void
    {
        $plan = Plan::firstWhere('name', $name);

        if (! $plan) {
            $config['max_guests'] = ($config['max_invitations'] ?? null) === null ? 0 : max(1, (int) $config['max_invitations']);

            Plan::create(['name' => $name] + $config);

            return;
        }

        // Hanya isi kolom yang masih kosong agar nilai admin tidak tertimpa.
        $fill = [];
        foreach ($config as $key => $value) {
            // max_invitations: limit yang boleh dikustomisasi admin di Neon
            // (Pro diset 1000). Jangan pernah menimpa nilai non-null yang sudah ada,
            // kecuali plan dengan $force (katalog resmi berubah, mis. Gratis 20).
            if ($key === 'max_invitations') {
                if ($force || ($plan->max_invitations === null && $value !== null)) {
                    $fill['max_invitations'] = $value;
                }

                continue;
            }
            // Limit lain + field non-limit: sinkronkan ke konfigurasi plan yang dimaksud.
            $fill[$key] = $value;
        }

        // Jaga konsistensi max_guests <-> max_invitations untuk accessor legacy.
        $effectiveInvitations = $fill['max_invitations'] ?? $plan->max_invitations;
        if ($effectiveInvitations !== null) {
            $fill['max_guests'] = $effectiveInvitations === 0 ? 0 : max(1, (int) $effectiveInvitations);
        }

        $plan->update($fill);
    }
}
