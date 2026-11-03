<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Guest;
use App\Services\EntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\Phase4Fixtures;
use Tests\TestCase;

/**
 * Matriks hak akses paket harus benar-benar ditegakkan, bukan hanya tampil
 * sebagai centang di tabel perbandingan.
 */
class PlanEnforcementTest extends TestCase
{
    use Phase4Fixtures;
    use RefreshDatabase;

    /** @return array{0:\App\Models\User,1:Event} */
    private function activeEvent(array $planOverrides = []): array
    {
        $user = $this->makeUser('gate-'.uniqid().'@test.local');
        $organizer = $this->makeOrganizer($user);
        $plan = $this->makePlan('gate', $planOverrides);
        $event = $this->makeEvent($organizer);

        app(EntitlementService::class)->allocate($event, $plan, [
            'user_id' => $user->id,
            'payment_status' => 'paid',
            'force_activate' => true,
        ]);

        return [$user, $event->fresh()];
    }

    private function addGuest(Event $event, string $name): Guest
    {
        return Guest::create([
            'event_id' => $event->id,
            'name' => $name,
            'category' => 'Regular',
            'quota' => 1,
            'rsvp_status' => 'pending',
            'qr_token' => Str::random(32),
        ]);
    }

    /** Payload edit event yang lengkap agar lolos MemberEventUpdateRequest. */
    private function editPayload(Event $event, array $extra = []): array
    {
        return array_merge([
            'name' => $event->name,
            'category' => $event->category,
            'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $event->ends_at->format('Y-m-d\TH:i'),
            'status' => $event->status,
        ], $extra);
    }

    public function test_guest_export_is_blocked_when_plan_lacks_feature(): void
    {
        [$user, $event] = $this->activeEvent(['guest_export' => false]);

        $this->actingAs($user)
            ->get('/events/'.$event->id.'/guests/export')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertStringContainsString('Ekspor tamu', (string) session('error'));
    }

    public function test_attendance_reports_are_blocked_when_plan_lacks_feature(): void
    {
        [$user, $event] = $this->activeEvent(['attendance_reports' => false]);

        $this->actingAs($user)
            ->get('/events/'.$event->id.'/reports')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertStringContainsString('Laporan kehadiran', (string) session('error'));
    }

    public function test_guest_import_is_blocked_when_plan_lacks_feature(): void
    {
        [$user, $event] = $this->activeEvent(['guest_import' => false]);

        $this->actingAs($user)
            ->get('/events/'.$event->id.'/import')
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertStringContainsString('Import tamu', (string) session('error'));
    }

    public function test_staff_management_is_blocked_when_plan_lacks_feature(): void
    {
        [$user, $event] = $this->activeEvent(['staff_management' => false]);

        $this->actingAs($user)
            ->post('/events/'.$event->id.'/staff', [
                'name' => 'Panitia Uji',
                'email' => 'panitia@test.local',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertStringContainsString('Manajemen staf event', (string) session('error'));
        $this->assertDatabaseCount('staff', 0);
    }

    public function test_custom_branding_update_is_rejected_when_plan_lacks_feature(): void
    {
        [$user, $event] = $this->activeEvent(['custom_branding' => false]);

        $this->actingAs($user)
            ->put('/events/'.$event->id, $this->editPayload($event, [
                'brand_color' => '#ff0000',
                'brand_logo_url' => 'https://example.com/logo.png',
            ]))
            ->assertRedirect()
            ->assertSessionHas('error');

        $event->refresh();
        $this->assertNull($event->brand_color);
        $this->assertNull($event->brand_logo_url);
    }

    public function test_custom_branding_is_applied_on_guest_pages_for_business_plan(): void
    {
        [$user, $event] = $this->activeEvent(['custom_branding' => true]);
        $guest = $this->addGuest($event, 'Tamu Branding');

        $this->actingAs($user)
            ->put('/events/'.$event->id, $this->editPayload($event, [
                'brand_color' => '#ff0000',
                'brand_logo_url' => 'https://example.com/logo.png',
            ]))
            ->assertRedirect(route('events.show', $event))
            ->assertSessionHas('success');

        $event->refresh();
        $this->assertSame('#ff0000', $event->brand_color);
        $this->assertSame('https://example.com/logo.png', $event->brand_logo_url);

        $this->get('/invitation/'.$guest->qr_token)
            ->assertOk()
            ->assertSee('#ff0000')
            ->assertSee('https://example.com/logo.png');

        $this->get('/invitation/'.$guest->qr_token.'/rsvp')
            ->assertOk()
            ->assertSee('#ff0000');
    }

    public function test_branding_is_not_applied_when_plan_lacks_feature(): void
    {
        [$user, $event] = $this->activeEvent(['custom_branding' => false]);
        $guest = $this->addGuest($event, 'Tamu Tanpa Branding');

        // Nilai lama tetap tersimpan, tetapi tidak boleh dipakai di halaman tamu.
        $event->update(['brand_color' => '#ff0000', 'brand_logo_url' => 'https://example.com/logo.png']);

        $this->get('/invitation/'.$guest->qr_token)
            ->assertOk()
            ->assertDontSee('#ff0000')
            ->assertDontSee('https://example.com/logo.png');
    }

    public function test_digital_ticket_gate_blocks_public_ticket_and_qr_endpoints(): void
    {
        [, $event] = $this->activeEvent(['digital_ticket' => false]);
        $guest = $this->addGuest($event, 'Tamu Tanpa Tiket');

        $this->get('/invitation/'.$guest->qr_token)->assertForbidden();
        $this->get('/qr/'.$guest->qr_token)->assertForbidden();
        $this->get('/qr/'.$guest->qr_token.'/download')->assertForbidden();
        $this->getJson('/api/guest/'.$guest->qr_token)->assertForbidden();
    }

    public function test_scan_stats_are_blocked_when_plan_lacks_qr_scanner(): void
    {
        [$user, $event] = $this->activeEvent(['qr_scanner' => false]);

        $this->actingAs($user)
            ->getJson('/events/'.$event->id.'/scan-stats')
            ->assertForbidden();
    }

    public function test_member_page_does_not_offer_actions_outside_the_plan(): void
    {
        [$user, $event] = $this->activeEvent([
            'qr_generation' => false,
            'manual_checkin' => false,
            'qr_scanner' => false,
        ]);
        $this->addGuest($event, 'Tamu UI');

        $this->actingAs($user)
            ->get('/events/'.$event->id)
            ->assertOk()
            ->assertSee('Fitur Scanner QR tidak termasuk paket event ini.')
            ->assertSee('Pembuatan QR code tamu')
            ->assertSee('Check-in manual')
            ->assertDontSee('onclick="showQr(', false)
            ->assertDontSee(route('events.scanner', $event), false);
    }
}
