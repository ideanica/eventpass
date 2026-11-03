<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Staff;
use App\Models\User;
use App\Services\EntitlementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Concerns\Phase4Fixtures;
use Tests\TestCase;

class StaffInvitationTest extends TestCase
{
    use Phase4Fixtures;
    use RefreshDatabase;

    private function scannerEvent(): array
    {
        $user = $this->makeUser('org-'.Str::random(6).'@test.local');
        $organizer = $this->makeOrganizer($user);
        $plan = $this->makePlan('pro');
        $event = $this->makeEvent($organizer);
        $this->makeEntitlementIn($event, $plan, 'active');

        return [$user, $organizer, $event];
    }

    private function makeGuest(Event $event, string $name = 'Tamu QR'): Guest
    {
        return Guest::create([
            'event_id' => $event->id,
            'name' => $name,
            'category' => 'Regular',
            'quota' => 2,
            'rsvp_status' => 'attending',
            'qr_token' => Str::random(32),
        ]);
    }

    public function test_adding_staff_creates_invitation_not_plain_row(): void
    {
        [$user, , $event] = $this->scannerEvent();

        $this->actingAs($user)->post('/events/'.$event->id.'/staff', [
            'name' => 'Budi Scanner',
            'email' => 'budi.staff@test.local',
            'role' => 'Scanner',
        ])->assertRedirect()->assertSessionHas('success');

        $staff = Staff::firstWhere('email', 'budi.staff@test.local');
        $this->assertNotNull($staff);
        $this->assertSame(Staff::STATUS_INVITED, $staff->status);
        $this->assertNotNull($staff->invite_token);
        $this->assertNull($staff->user_id, 'staf undangan belum punya akun sampai diterima');
    }

    public function test_invited_staff_registers_and_gets_scanner_access(): void
    {
        [, , $event] = $this->scannerEvent();
        $staff = Staff::invite('Siti Scanner', 'siti.staff@test.local', 'Scanner', $event->id);

        $this->get('/staff-invitation/'.$staff->invite_token)->assertOk()->assertSee('Buat Akun Staff', false);

        $this->post('/staff-invitation/'.$staff->invite_token.'/register', [
            'name' => 'Siti Scanner',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('staff.events.index'));
        $this->assertAuthenticated();

        $staff->refresh();
        $this->assertSame(Staff::STATUS_ACTIVE, $staff->status);
        $this->assertNotNull($staff->user_id);

        $newUser = User::firstWhere('email', 'siti.staff@test.local');
        $this->assertSame('staff', $newUser->role);

        // Zona staff: daftar event sendiri tampil + link scanner
        $this->actingAs($newUser)->get('/staff/events')
            ->assertOk()
            ->assertSee($event->name, false)
            ->assertSee('Buka Scanner', false);

        // Halaman organizer diarahkan ke zona staff
        $this->get('/events')->assertRedirect(route('staff.events.index'));

        // Scanner boleh dibuka
        $this->get('/events/'.$event->id.'/scanner')->assertOk();
    }

    public function test_existing_staff_account_can_accept_invitation(): void
    {
        [, , $event] = $this->scannerEvent();
        $staffUser = $this->makeUser('sudah-ada@test.local', 'staff');
        $staff = Staff::invite('Orang Lama', 'sudah-ada@test.local', 'Panitia', $event->id);

        $this->actingAs($staffUser)->post('/staff-invitation/'.$staff->invite_token.'/attach')
            ->assertRedirect(route('staff.events.index'));

        $staff->refresh();
        $this->assertSame(Staff::STATUS_ACTIVE, $staff->status);
        $this->assertSame($staffUser->id, $staff->user_id);
        $this->assertSame(1, User::where('email', 'sudah-ada@test.local')->count(), 'attach tidak membuat akun duplikat');
    }

    public function test_staff_checkin_records_checking_staff_row(): void
    {
        [, , $event] = $this->scannerEvent();

        // Event sudah dimulai sehingga QR bisa discan
        $event->starts_at = now()->subHour();
        $event->ends_at = now()->addHour();
        $event->save();

        $staffUser = $this->makeUser('scanner1@test.local', 'staff');
        $staff = Staff::invite('Scanner Satu', 'scanner1@test.local', 'Scanner', $event->id);
        $staff->join($staffUser);

        $guest = $this->makeGuest($event);

        $this->actingAs($staffUser)->postJson('/events/'.$event->id.'/check-in', [
            'token' => $guest->qr_token,
            'attendees' => 2,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('check_ins', [
            'guest_id' => $guest->id,
            'staff_id' => $staff->id,
            'attendees' => 2,
        ]);
    }

    public function test_organizer_checkin_can_attribute_to_active_staff(): void
    {
        [$user, , $event] = $this->scannerEvent();

        // Event sudah dimulai sehingga QR bisa discan
        $event->starts_at = now()->subHour();
        $event->ends_at = now()->addHour();
        $event->save();

        $staffUser = $this->makeUser('scanner2@test.local', 'staff');
        $staff = Staff::invite('Scanner Dua', 'scanner2@test.local', 'Scanner', $event->id);
        $staff->join($staffUser);

        $guest = $this->makeGuest($event);

        $this->actingAs($user)->postJson('/events/'.$event->id.'/check-in', [
            'token' => $guest->qr_token,
            'attendees' => 1,
            'staff_id' => $staff->id,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('check_ins', ['guest_id' => $guest->id, 'staff_id' => $staff->id]);
    }

    public function test_staff_cannot_open_scanner_of_unassigned_event(): void
    {
        [, $organizer, $event] = $this->scannerEvent();
        $otherEvent = $this->makeEvent($organizer);
        $staffUser = $this->makeUser('scanner3@test.local', 'staff');
        Staff::invite('Scanner Tiga', 'scanner3@test.local', 'Scanner', $event->id)
            ->join($staffUser);

        $this->actingAs($staffUser)->get('/events/'.$otherEvent->id.'/scanner')->assertNotFound();
    }

    public function test_completing_event_deactivates_staff_instead_of_deleting(): void
    {
        [, , $event] = $this->scannerEvent();
        $staffUser = $this->makeUser('scanner4@test.local', 'staff');
        $invited = Staff::invite('Calon', 'calon@test.local', 'Panitia', $event->id);
        $active = Staff::invite('Aktif', 'aktif@test.local', 'Scanner', $event->id);
        $active->join($staffUser);

        app(EntitlementService::class)->onStatusTransition($event, 'upcoming', 'completed');

        $this->assertSame(Staff::STATUS_INACTIVE, $active->fresh()->status);
        $this->assertSame(Staff::STATUS_INACTIVE, $invited->fresh()->status);
        $this->assertNotNull($active->fresh()->user_id, 'baris staf tidak dihapus, hanya dinonaktifkan');
    }

    public function test_schedule_command_deactivates_staff_of_past_events(): void
    {
        [$user, $organizer, $event] = $this->scannerEvent();
        $staff = Staff::invite('Lewat Tanggal', 'lewat@test.local', 'Panitia', $event->id);

        // pindahkan event ke masa lalu (lewat validator jadwal: update langsung)
        $event->forceFill(['ends_at' => now()->subHours(2)])->save();

        $this->artisan('staff:deactivate-ended')->assertSuccessful();

        $this->assertSame(Staff::STATUS_INACTIVE, $staff->fresh()->status);
    }

    public function test_inactive_staff_loses_scanner_access(): void
    {
        [, , $event] = $this->scannerEvent();
        $staffUser = $this->makeUser('scanner5@test.local', 'staff');
        $staff = Staff::invite('Scanner Lima', 'scanner5@test.local', 'Scanner', $event->id);
        $staff->join($staffUser);

        Staff::deactivateForEvent($event);

        $this->actingAs($staffUser)->get('/events/'.$event->id.'/scanner')->assertNotFound();
        $this->actingAs($staffUser)->get('/staff/events')->assertOk()->assertSee('Belum ada penugasan aktif');
    }

    public function test_staff_count_usage_includes_invited_rows(): void
    {
        [$user, , $event] = $this->scannerEvent(); // max_staff = 2

        $this->actingAs($user)->post('/events/'.$event->id.'/staff', ['name' => 'S1', 'email' => 's1@test.local'])->assertRedirect();
        $this->actingAs($user)->post('/events/'.$event->id.'/staff', ['name' => 'S2', 'email' => 's2@test.local'])->assertRedirect();
        $this->actingAs($user)->post('/events/'.$event->id.'/staff', ['name' => 'S3', 'email' => 's3@test.local'])
            ->assertSessionHas('error');

        $this->assertSame(2, Staff::where('event_id', $event->id)->count());

        $checkInRow = DB::table('check_ins')->count();
        $this->assertSame(0, $checkInRow);
    }
}
