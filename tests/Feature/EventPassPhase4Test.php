<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventEntitlement;
use App\Models\Guest;
use App\Models\Staff;
use App\Services\EntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\Phase4Fixtures;
use Tests\TestCase;

class EventPassPhase4Test extends TestCase
{
    use Phase4Fixtures;
    use RefreshDatabase;

    private function organizerContext(): array
    {
        $user = $this->makeUser('org@test.local');
        $organizer = $this->makeOrganizer($user);

        return [$user, $organizer];
    }

    public function test_member_cannot_create_event_even_directly(): void
    {
        [$user] = $this->organizerContext();

        $this->actingAs($user)->get('/events/create')->assertForbidden();
        $this->actingAs($user)->post('/events', ['name' => 'x'])->assertStatus(405);
        $this->assertSame(0, Event::count());
    }

    public function test_admin_provisioning_creates_event_entitlement_and_transaction(): void
    {
        $admin = $this->makeUser('admin@test.local', 'admin');
        [, $organizer] = $this->organizerContext();
        $plan = $this->makePlan('pro');

        $this->actingAs($admin)->post('/admin/events', [
            'organizer_id' => $organizer->id,
            'plan_id' => $plan->id,
            'name' => 'Provisioned Wedding',
            'category' => 'Pernikahan',
            'starts_at' => now()->addDays(3)->setTime(9, 0)->format('Y-m-d H:i'),
            'ends_at' => now()->addDays(3)->setTime(18, 0)->format('Y-m-d H:i'),
            'status' => 'upcoming',
            'payment_status' => 'paid',
        ])->assertRedirect(route('admin.events.index'))->assertSessionHas('success');

        $event = Event::firstWhere('name', 'Provisioned Wedding');
        $this->assertNotNull($event);
        $this->assertSame($organizer->id, $event->organizer_id);

        $entitlement = app(EntitlementService::class)->current($event);
        $this->assertNotNull($entitlement);
        $this->assertSame('active', $entitlement->status);
        $this->assertSame($plan->id, $entitlement->plan_id);
        $this->assertSame(10, $entitlement->max_invitations);
        // expires_at = ends_at + 7 hari post-event access
        $this->assertTrue($entitlement->expires_at->equalTo($event->ends_at->addDays(7)));

        $this->assertDatabaseHas('transactions', [
            'event_id' => $event->id,
            'transaction_type' => 'admin_assignment',
            'status' => 'completed',
        ]);
    }

    public function test_member_edit_is_whitelisted_and_cannot_touch_entitlement_fields(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $plan = $this->makePlan('pro');
        $event = $this->makeEvent($organizer);
        $entitlement = app(EntitlementService::class)->allocate($event, $plan, ['user_id' => $user->id, 'payment_status' => 'paid']);

        $this->actingAs($user)->put('/events/'.$event->id, [
            'name' => 'Nama Baru',
            'category' => 'Reuni',
            'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $event->ends_at->format('Y-m-d\TH:i'),
            'status' => 'upcoming',
            // upaya nyelundupkan field otoritas:
            'max_invitations' => 999999,
            'payment_status' => 'unpaid',
            'expires_at' => '2099-01-01 00:00',
            'plan_id' => 55,
        ])->assertRedirect(route('events.show', $event));

        $event->refresh();
        $this->assertSame('Nama Baru', $event->name);
        $this->assertSame('Reuni', $event->category);

        $entitlement->refresh();
        $this->assertSame(10, $entitlement->max_invitations, 'limit paket tidak boleh bisa diubah member');
        $this->assertSame('paid', $entitlement->payment_status);
        $this->assertSame($plan->id, $entitlement->plan_id);
        $this->assertFalse($entitlement->expires_at->equalTo('2099-01-01 00:00'));
    }

    public function test_member_status_transition_is_ignored(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $event = $this->makeEvent($organizer, 'upcoming');
        $plan = $this->makePlan('pro');
        app(EntitlementService::class)->allocate($event, $plan, ['user_id' => $user->id, 'payment_status' => 'paid']);

        $this->actingAs($user)->put('/events/'.$event->id, [
            'name' => $event->name, 'category' => $event->category,
            'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $event->ends_at->format('Y-m-d\TH:i'),
            'status' => 'completed',
        ])->assertRedirect();

        $this->assertSame('upcoming', $event->fresh()->status, 'transisi status = hak admin');
    }

    public function test_date_change_recalculates_expiration_and_preserves_activated_at(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $event = $this->makeEvent($organizer, 'upcoming');
        $plan = $this->makePlan('pro');
        $svc = app(EntitlementService::class);
        $entitlement = $svc->allocate($event, $plan, ['user_id' => $user->id, 'payment_status' => 'paid']);

        $activatedAt = $entitlement->activated_at;
        $oldExpires = $entitlement->expires_at->copy();

        $newEnds = $event->ends_at->copy()->addDays(4);
        $this->actingAs($user)->put('/events/'.$event->id, [
            'name' => $event->name, 'category' => $event->category,
            'starts_at' => $event->starts_at->format('Y-m-d\TH:i'),
            'ends_at' => $newEnds->format('Y-m-d\TH:i'),
            'status' => 'upcoming',
        ])->assertRedirect();

        $entitlement->refresh();
        $this->assertTrue($activatedAt->equalTo($entitlement->activated_at), 'activated_at dipertahankan');
        $this->assertTrue($entitlement->expires_at->greaterThan($oldExpires), 'expires_at dihitung ulang mengikuti ends_at');
        $want = $newEnds->copy()->addDays(7);
        $this->assertTrue($entitlement->expires_at->equalTo($want), 'exp='.$entitlement->expires_at->toDateTimeString().' want='.$want->toDateTimeString().' endsDb='.$event->fresh()->ends_at->toDateTimeString());
        $this->assertSame(7, (int) $entitlement->post_event_access_duration_days);
    }

    public function test_invitation_limit_enforced_per_event(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $plan = $this->makePlan('pro', ['max_invitations' => 2]);
        $event = $this->makeEvent($organizer);
        app(EntitlementService::class)->allocate($event, $plan, ['user_id' => $user->id, 'payment_status' => 'paid']);

        $payload = fn (string $n) => ['name' => $n, 'quota' => 1];
        $this->actingAs($user)->post('/events/'.$event->id.'/guests', $payload('Tamu A'))->assertRedirect();
        $this->actingAs($user)->post('/events/'.$event->id.'/guests', $payload('Tamu B'))->assertRedirect();
        $this->assertSame(2, Guest::count());

        $this->actingAs($user)->post('/events/'.$event->id.'/guests', $payload('Tamu C'))
            ->assertRedirect()->assertSessionHas('error');
        $this->assertSame(2, Guest::count(), 'kuota per event ditegakkan');
    }

    public function test_expired_entitlement_blocks_write_but_allows_read(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $event = $this->makeEvent($organizer, 'completed');
        $plan = $this->makePlan('pro');
        $this->makeEntitlementIn($event, $plan, 'expired');
        $guest = Guest::create(['event_id' => $event->id, 'name' => 'Existing', 'quota' => 1, 'qr_token' => 'tokx']);

        $this->actingAs($user)->post('/events/'.$event->id.'/guests', ['name' => 'New'])->assertSessionHas('error');
        $this->assertDatabaseMissing('guests', ['name' => 'New']);

        $this->actingAs($user)->post('/guests/'.$guest->id.'/check-in')->assertSessionHas('error');

        $this->actingAs($user)->get('/events/'.$event->id)->assertOk();
        $this->actingAs($user)->get('/events/'.$event->id.'/subscription')->assertOk();
    }

    public function test_grace_blocks_bulk_write_but_checkin_still_allowed(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $event = $this->makeEvent($organizer, 'completed');
        $plan = $this->makePlan('pro');
        $this->makeEntitlementIn($event, $plan, 'grace');
        $guest = Guest::create(['event_id' => $event->id, 'name' => 'Grace Guest', 'quota' => 1, 'check_in_status' => 'not_checked_in', 'qr_token' => 'tokg']);

        $this->actingAs($user)->post('/events/'.$event->id.'/guests', ['name' => 'Late Guest'])->assertSessionHas('error');
        $this->actingAs($user)->post('/guests/'.$guest->id.'/check-in', ['reason' => 'HP tamu mati, identitas diverifikasi manual'])->assertSessionHas('success');
        $this->assertSame('checked_in', $guest->fresh()->check_in_status);
    }

    public function test_feature_gated_modules_for_free_plan(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $plan = $this->makePlan('gratis', [
            'guest_export' => false, 'attendance_reports' => false, 'staff_management' => false, 'guest_import' => false,
        ]);
        $event = $this->makeEvent($organizer);
        $this->makeEntitlementIn($event, $plan, 'active');

        $this->actingAs($user)->get('/events/'.$event->id.'/guests/export')->assertSessionHas('error');
        $this->actingAs($user)->get('/events/'.$event->id.'/reports')->assertSessionHas('error');
        $this->actingAs($user)->post('/events/'.$event->id.'/staff', ['name' => 'Sari', 'role' => 'Panitia'])->assertSessionHas('error');
        $this->assertSame(0, Staff::count());
        $this->actingAs($user)->get('/events/'.$event->id.'/import')->assertSessionHas('error');
    }

    public function test_staff_limit_and_rsvp_public_flow(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $plan = $this->makePlan('pro', ['max_staff' => 1]);
        $event = $this->makeEvent($organizer);
        $this->makeEntitlementIn($event, $plan, 'active');
        $guest = Guest::create(['event_id' => $event->id, 'name' => 'Rsvped', 'quota' => 2, 'rsvp_status' => 'pending', 'qr_token' => 'tokr']);

        $this->actingAs($user)->post('/events/'.$event->id.'/staff', ['name' => 'Staf 1', 'email' => 's1@test.local'])->assertSessionHas('success');
        $this->actingAs($user)->post('/events/'.$event->id.'/staff', ['name' => 'Staf 2', 'email' => 's2@test.local'])->assertSessionHas('error');
        $this->assertSame(1, Staff::count());

        $this->post('/invitation/tokr/rsvp', ['status' => 'attending', 'attendees' => 2, 'message' => 'ok'])
            ->assertRedirect(route('guest.public', 'tokr'))->assertSessionHas('success');
        $this->assertSame('attending', $guest->fresh()->rsvp_status);
        $this->assertDatabaseHas('rsvps', ['guest_id' => $guest->id, 'attendees' => 2]);

        // RSVP update tidak consume kuota dua kali
        $this->post('/invitation/tokr/rsvp', ['status' => 'declined'])->assertSessionHas('success');
        $this->assertDatabaseHas('rsvps', ['guest_id' => $guest->id, 'status' => 'declined']);
    }

    public function test_public_rsvp_blocked_when_expired(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $event = $this->makeEvent($organizer, 'completed');
        $plan = $this->makePlan('pro');
        $this->makeEntitlementIn($event, $plan, 'expired');
        $guest = Guest::create(['event_id' => $event->id, 'name' => 'Locked', 'quota' => 1, 'rsvp_status' => 'pending', 'qr_token' => 'toke']);

        $this->post('/invitation/toke/rsvp', ['status' => 'attending', 'attendees' => 1])
            ->assertRedirect(route('guest.public', 'toke'))->assertSessionHas('error');
        $this->assertSame('pending', $guest->fresh()->rsvp_status);

        $this->get('/invitation/toke/rsvp')->assertRedirect(route('guest.public', 'toke'))->assertSessionHas('error');
        $this->get('/invitation/toke')->assertOk();
    }

    public function test_backfill_creates_baseline_with_usage_floor(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $plan = $this->makePlan('pro', ['max_invitations' => 10]);
        $event = $this->makeEvent($organizer);
        for ($i = 1; $i <= 14; $i++) {
            Guest::create(['event_id' => $event->id, 'name' => "G$i", 'quota' => 1, 'qr_token' => "t$i"]);
        }

        $entitlement = app(EntitlementService::class)->ensureBaselineFor($event, $plan);

        $this->assertNotNull($entitlement);
        $this->assertSame(14, $entitlement->max_invitations, 'baseline memakai floor pemakaian nyata');
        $this->assertSame('admin_assigned', $entitlement->activation_type);
        $this->assertSame(1, EventEntitlement::live()->where('event_id', $event->id)->count());
    }

    public function test_only_one_live_entitlement_per_event_and_admin_change_plan(): void
    {
        $admin = $this->makeUser('admin2@test.local', 'admin');
        [$user, $organizer] = $this->organizerContext();
        $event = $this->makeEvent($organizer);
        $free = $this->makePlan('free2', ['name' => 'Free2']);
        $pro = $this->makePlan('pro2', ['name' => 'Pro2']);
        $svc = app(EntitlementService::class);

        $first = $svc->allocate($event, $free, ['user_id' => $admin->id, 'payment_status' => 'paid']);
        $second = $svc->allocate($event, $pro, ['user_id' => $admin->id, 'payment_status' => 'paid']);

        $this->assertSame('cancelled', $first->fresh()->status);
        $this->assertSame('active', $second->fresh()->status);
        $this->assertSame(1, EventEntitlement::live()->where('event_id', $event->id)->count());

        $this->actingAs($admin)->post('/admin/entitlements/'.$second->id.'/suspend', ['reason' => 'menunggak'])
            ->assertSessionHas('success');
        $this->assertSame('suspended', $second->fresh()->status);

        $this->actingAs($admin)->post('/admin/entitlements/'.$second->id.'/reactivate')->assertSessionHas('success');
        $this->assertContains($second->fresh()->status, ['active', 'grace', 'expired']);

        $this->actingAs($admin)->post('/admin/entitlements/'.$second->id.'/extend', ['days' => 14])->assertSessionHas('success');
        $extended = $second->fresh();
        $this->assertSame(1, (int) $extended->extended_count);

        $third = $this->makePlan('unl', ['name' => 'Unlimited Test', 'validity_type' => 'perpetual', 'max_invitations' => null]);
        $this->actingAs($admin)->post('/admin/entitlements/'.$extended->id.'/change-plan', ['plan_id' => $third->id, 'payment_status' => 'paid'])
            ->assertRedirect()->assertSessionHas('success');
        $newLive = $svc->current($event);
        $this->assertSame($third->id, $newLive->plan_id);
        $this->assertNull($newLive->expires_at);
    }

    public function test_admin_event_delete_and_member_cannot_delete(): void
    {
        $admin = $this->makeUser('admin3@test.local', 'admin');
        [$user, $organizer] = $this->organizerContext();
        $event = $this->makeEvent($organizer);
        $plan = $this->makePlan('pro');
        $this->makeEntitlementIn($event, $plan, 'active');

        $this->actingAs($user)->delete('/events/'.$event->id)->assertForbidden();
        $this->assertDatabaseHas('events', ['id' => $event->id]);

        $this->actingAs($admin)->delete('/admin/events/'.$event->id, ['confirm_name' => 'wrong'])
            ->assertSessionHas('error');
        $this->assertDatabaseHas('events', ['id' => $event->id]);

        $this->actingAs($admin)->delete('/admin/events/'.$event->id, ['confirm_name' => $event->name])
            ->assertRedirect(route('admin.events.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        $this->assertSame(0, EventEntitlement::live()->where('event_id', $event->id)->count());
    }

    public function test_other_organizer_cannot_access_foreign_event(): void
    {
        [, $ownerOrg] = $this->organizerContext();
        $event = $this->makeEvent($ownerOrg);
        $intruder = $this->makeUser('intruder@test.local');
        $this->makeOrganizer($intruder);

        $this->actingAs($intruder)->get('/events/'.$event->id)->assertNotFound();
        $this->actingAs($intruder)->get('/events/'.$event->id.'/subscription')->assertNotFound();
        $this->actingAs($intruder)->get('/admin/events')->assertForbidden();
    }

    public function test_scanner_contract_and_entitlement_state_via_api(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $event = $this->makeEvent($organizer, 'completed');
        $plan = $this->makePlan('pro');
        $this->makeEntitlementIn($event, $plan, 'expired');
        $guest = Guest::create(['event_id' => $event->id, 'name' => 'Api', 'quota' => 1, 'check_in_status' => 'not_checked_in', 'qr_token' => 'tokapi']);

        $this->actingAs($user)
            ->postJson('/api/guests/'.$guest->id.'/check-in', ['attendees' => 1])
            ->assertStatus(403);
    }

    public function test_dashboard_and_transactions_free_pages_render(): void
    {
        [$user, $organizer] = $this->organizerContext();
        $event = $this->makeEvent($organizer);
        $this->makeEntitlementIn($event, $this->makePlan('pro'), 'active');

        $this->actingAs($user)->get('/dashboard')->assertOk();
        $this->actingAs($user)->get('/events')->assertOk();
        $this->actingAs($user)->get('/search?q='.urlencode(substr($event->name, 0, 8)))
            ->assertOk()->assertSee('Paket', false);
        $this->actingAs($user)->get('/transactions')->assertNotFound();
    }
}
