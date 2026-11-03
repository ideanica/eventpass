<?php

namespace Tests\Feature;

use App\Models\Guest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\Phase4Fixtures;
use Tests\TestCase;

class ManualCheckInReasonTest extends TestCase
{
    use Phase4Fixtures;
    use RefreshDatabase;

    private function context(): array
    {
        $user = $this->makeUser('manual-'.Str::random(6).'@test.local');
        $organizer = $this->makeOrganizer($user);
        $event = $this->makeEvent($organizer);
        $this->makeEntitlementIn($event, $this->makePlan('pro'), 'active');
        $guest = Guest::create([
            'event_id' => $event->id,
            'name' => 'Tamu Manual',
            'quota' => 2,
            'rsvp_status' => 'attending',
            'qr_token' => Str::random(32),
        ]);

        return [$user, $event, $guest];
    }

    public function test_manual_checkin_without_reason_is_rejected(): void
    {
        [$user, $event, $guest] = $this->context();

        $this->actingAs($user)->post('/guests/'.$guest->id.'/check-in', ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertSame('not_checked_in', $guest->fresh()->check_in_status);
        $this->assertSame(0, $guest->checkIns()->count());
    }

    public function test_manual_checkin_with_too_short_reason_is_rejected(): void
    {
        [$user, , $guest] = $this->context();

        $this->actingAs($user)->post('/guests/'.$guest->id.'/check-in', ['reason' => 'abc'])
            ->assertSessionHasErrors('reason');

        $this->assertSame('not_checked_in', $guest->fresh()->check_in_status);
    }

    public function test_manual_checkin_stores_reason_in_log(): void
    {
        [$user, , $guest] = $this->context();

        $this->actingAs($user)->post('/guests/'.$guest->id.'/check-in', [
            'reason' => 'QR tamu rusak, identitas sudah diverifikasi di pintu masuk.',
        ])->assertSessionHas('success');

        $checkIn = $guest->fresh()->checkIns()->first();
        $this->assertNotNull($checkIn);
        $this->assertSame('QR tamu rusak, identitas sudah diverifikasi di pintu masuk.', $checkIn->manual_reason);
    }

    public function test_detail_page_replaces_direct_button_with_modal(): void
    {
        [$user, $event] = $this->context();

        $this->actingAs($user)->get('/events/'.$event->id)
            ->assertOk()
            ->assertSee('Alasan Check-in Manual', false)
            ->assertSee('openManualCheckIn(', false);
    }
}
