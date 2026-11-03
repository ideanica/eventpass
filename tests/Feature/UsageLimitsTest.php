<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Services\EntitlementService;
use App\Services\Exceptions\BulkCapacityException;
use App\Services\Exceptions\EventDurationExceededException;
use App\Services\UsageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Tests\Concerns\Phase4Fixtures;
use Tests\TestCase;

class UsageLimitsTest extends TestCase
{
    use Phase4Fixtures;
    use RefreshDatabase;

    private function activeEvent(array $planOverrides = []): array
    {
        [$user, $organizer] = $this->organizerContext();
        $plan = $this->makePlan('pro', $planOverrides);
        $event = $this->makeEvent($organizer);
        app(EntitlementService::class)->allocate($event, $plan, [
            'user_id' => $user->id, 'payment_status' => 'paid', 'force_activate' => true,
        ]);

        return [$user, $event];
    }

    private function organizerContext(): array
    {
        $user = $this->makeUser('limits-org@test.local');

        return [$user, $this->makeOrganizer($user)];
    }

    private function addGuest($event, string $name): Guest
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

    public function test_quota_exceptions_are_constructible_with_string_state(): void
    {
        $bulk = new BulkCapacityException('Import dibatalkan: contoh');
        $this->assertSame('bulk_capacity', $bulk->state());
        $this->assertSame(422, $bulk->statusCode());

        $duration = new EventDurationExceededException('Durasi melebihi paket.');
        $this->assertSame('duration_exceeded', $duration->state());
    }

    public function test_bulk_import_over_quota_redirects_with_error_instead_of_crashing(): void
    {
        [$user, $event] = $this->activeEvent(['max_invitations' => 3]);
        $this->addGuest($event, 'Existing 1');
        $this->addGuest($event, 'Existing 2');

        $csv = "Nama,Phone,Email,Category,Quota,Notes\nA,,,,1,\nB,,,,1,\nC,,,,1,\n";
        $path = tempnam(sys_get_temp_dir(), 'limits-csv');
        file_put_contents($path, $csv);

        $this->actingAs($user)
            ->post('/events/'.$event->id.'/import', ['csv' => new UploadedFile($path, 'tamu.csv', 'text/csv', null, true)])
            ->assertRedirect()
            ->assertSessionHas('error');

        $error = session('error');
        $this->assertStringContainsString('Import dibatalkan: butuh 3 undangan, tersisa 1 dari 3', $error);
        $this->assertStringContainsString('Tidak ada data yang dimasukkan', $error);

        $this->assertSame(2, Guest::where('event_id', $event->id)->count());
    }

    public function test_max_qr_codes_blocks_guest_creation_below_invitation_headroom(): void
    {
        [$user, $event] = $this->activeEvent(['max_invitations' => 10, 'max_qr_codes' => 2]);

        $this->actingAs($user)->post('/events/'.$event->id.'/guests', ['name' => 'Tamu 1'])
            ->assertRedirect()->assertSessionHas('success');
        $this->actingAs($user)->post('/events/'.$event->id.'/guests', ['name' => 'Tamu 2'])
            ->assertRedirect()->assertSessionHas('success');

        $this->actingAs($user)->post('/events/'.$event->id.'/guests', ['name' => 'Tamu 3'])
            ->assertRedirect()
            ->assertSessionHas('error', 'Kuota QR code event ini penuh (2 dari 2). Setiap undangan memakai 1 QR code — hubungi admin untuk menyesuaikan paket.');

        $this->assertSame(2, Guest::where('event_id', $event->id)->count());
    }

    public function test_api_rsvp_is_blocked_when_submission_quota_full(): void
    {
        [$user, $event] = $this->activeEvent(['max_rsvp_submissions' => 2]);
        $g1 = $this->addGuest($event, 'G1');
        $g2 = $this->addGuest($event, 'G2');
        $g3 = $this->addGuest($event, 'G3');

        $this->actingAs($user)->postJson('/api/guests/'.$g1->id.'/rsvp', ['status' => 'attending'])->assertOk();
        $this->actingAs($user)->postJson('/api/guests/'.$g2->id.'/rsvp', ['status' => 'declined'])->assertOk();

        $this->actingAs($user)
            ->postJson('/api/guests/'.$g3->id.'/rsvp', ['status' => 'attending'])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'state' => 'limit_reached']);

        $this->assertSame('pending', $g3->fresh()->rsvp_status);
        $this->assertSame(2, app(UsageService::class)->usage($event)['rsvps']);
    }

    public function test_rsvp_resubmission_does_not_inflate_usage_count(): void
    {
        [$user, $event] = $this->activeEvent(['max_rsvp_submissions' => 2]);
        $g1 = $this->addGuest($event, 'G1');

        $this->actingAs($user)->postJson('/api/guests/'.$g1->id.'/rsvp', ['status' => 'attending'])->assertOk();
        $this->actingAs($user)->postJson('/api/guests/'.$g1->id.'/rsvp', ['status' => 'declined'])->assertOk();
        $this->actingAs($user)->postJson('/api/guests/'.$g1->id.'/rsvp', ['status' => 'attending'])->assertOk();

        $usage = app(UsageService::class)->usage($event);
        $this->assertSame(1, $usage['rsvps']);

        $g2 = $this->addGuest($event, 'G2');
        $this->actingAs($user)->postJson('/api/guests/'.$g2->id.'/rsvp', ['status' => 'attending'])->assertOk();
        $this->assertSame(2, app(UsageService::class)->usage($event)['rsvps']);
    }

    public function test_api_guest_create_respects_qr_quota(): void
    {
        [$user, $event] = $this->activeEvent(['max_qr_codes' => 1]);

        $this->actingAs($user)->postJson('/api/events/'.$event->id.'/guests', ['name' => 'API 1'])->assertStatus(201);
        $this->actingAs($user)->postJson('/api/events/'.$event->id.'/guests', ['name' => 'API 2'])
            ->assertStatus(422)
            ->assertJson(['success' => false, 'state' => 'limit_reached']);

        $this->assertSame(1, Guest::where('event_id', $event->id)->count());
    }
}
