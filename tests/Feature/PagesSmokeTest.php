<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Services\UsageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\Phase4Fixtures;
use Tests\TestCase;

class PagesSmokeTest extends TestCase
{
    use Phase4Fixtures;
    use RefreshDatabase;

    public function test_member_package_overview_page_renders(): void
    {
        $user = $this->makeUser('paket-'.Str::random(6).'@test.local');
        $organizer = $this->makeOrganizer($user);
        $event = $this->makeEvent($organizer);
        $this->makeEntitlementIn($event, $this->makePlan('basic'), 'active');
        $this->makeEntitlementIn($event, $this->makePlan('pro'), 'active');

        $this->actingAs($user)->get('/paket')
            ->assertOk()
            ->assertSee('Ringkasan Seluruh Event', false)
            ->assertDontSee('Paket Saat Ini per Event', false)
            ->assertSee('Kapasitas peserta', false)
            ->assertSee('Riwayat Paket per Event', false)
            ->assertSee('Dibatalkan', false)
            ->assertSee('Paket yang Tersedia di Sistem', false)
            ->assertSee('Bandingkan Paket', false)
            ->assertSee('id="planCompareModal"', false)
            ->assertSee($event->name, false);
    }

    public function test_event_package_detail_page_hosts_staff_and_drops_catalog(): void
    {
        $user = $this->makeUser('detpak-'.Str::random(6).'@test.local');
        $organizer = $this->makeOrganizer($user);
        $event = $this->makeEvent($organizer);
        $this->makeEntitlementIn($event, $this->makePlan('pro'), 'active');

        $this->actingAs($user)->get('/events/'.$event->id.'/subscription')
            ->assertOk()
            ->assertSee('Detail Paket Event', false)
            ->assertSee('Panitia', false)
            ->assertSee('Tambah Staf', false)
            ->assertSee('id="addStaffModal"', false)
            ->assertDontSee('Daftar ini hanya pembanding informasi', false);
    }

    public function test_attendance_report_page_renders(): void
    {
        $user = $this->makeUser('laporan-'.Str::random(6).'@test.local');
        $organizer = $this->makeOrganizer($user);
        $event = $this->makeEvent($organizer);
        $this->makeEntitlementIn($event, $this->makePlan('pro'), 'active');

        Guest::create([
            'event_id' => $event->id,
            'name' => 'Tamu Laporan',
            'category' => 'VIP',
            'quota' => 1,
            'rsvp_status' => 'attending',
            'check_in_status' => 'checked_in',
            'qr_token' => Str::random(32),
        ]);
        $event->guests()->first()->checkIns()->create(['attendees' => 1, 'checked_in_at' => now()]);

        $this->actingAs($user)->get('/events/'.$event->id.'/reports')
            ->assertOk()
            ->assertSee('Tingkat Kehadiran', false)
            ->assertSee('Per Kategori Tamu', false);
    }

    public function test_event_detail_dropdown_and_filters_render(): void
    {
        $user = $this->makeUser('detail-'.Str::random(6).'@test.local');
        $organizer = $this->makeOrganizer($user);
        $event = $this->makeEvent($organizer);
        $this->makeEntitlementIn($event, $this->makePlan('pro'), 'active');

        $this->actingAs($user)->get('/events/'.$event->id)
            ->assertOk()
            ->assertSee('Aksi Tamu', false)
            ->assertSee('Daftar Tamu', false)
            ->assertSee('Paket Event Ini', false)
            ->assertDontSee('Total Tamu', false)
            ->assertDontSee('Tambah Staf', false)
            ->assertDontSee('id="searchInput"', false);
    }
}
