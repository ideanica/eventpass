<?php

namespace Tests\Concerns;

use App\Models\Event;
use App\Models\EventEntitlement;
use App\Models\Organizer;
use App\Models\Plan;
use App\Models\User;
use App\Services\EntitlementService;
use App\Support\EntitlementStatus;
use Illuminate\Support\Facades\Hash;

trait Phase4Fixtures
{
    protected function makePlan(string $slug = 'pro', array $overrides = []): Plan
    {
        return Plan::create(array_merge([
            'name' => ucfirst($slug).' Plan',
            'slug' => $slug,
            'description' => 'plan uji',
            'max_guests' => 0,
            'price' => 10000,
            'currency' => 'IDR',
            'billing_type' => 'per_event',
            'status' => 'active',
            'display_order' => 1,
            'max_invitations' => 10,
            'max_attendees' => 50,
            'max_staff' => 2,
            'max_event_duration_days' => null,
            'max_qr_codes' => 10,
            'max_rsvp_submissions' => 100,
            'max_checkin_attendees' => 50,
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
        ], $overrides));
    }

    protected function makeUser(string $email, string $role = 'user'): User
    {
        return User::create([
            'name' => ucwords($role).' Tester',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }

    protected function makeOrganizer(User $user): Organizer
    {
        return Organizer::create([
            'user_id' => $user->id,
            'name' => $user->name.' Events',
            'email' => $user->email,
            'plan' => 'free',
        ]);
    }

    protected function makeEvent(Organizer $organizer, string $status = 'upcoming', ?string $starts = '+1 day', ?string $ends = '+1 day 17:00'): Event
    {
        $startsAt = \Illuminate\Support\Carbon::parse($starts)->startOfMinute();
        $endsAt = \Illuminate\Support\Carbon::parse($ends)->startOfMinute();
        if ($endsAt->lessThan($startsAt)) {
            $endsAt = $startsAt->copy()->addHours(8);
        }

        return Event::create([
            'organizer_id' => $organizer->id,
            'name' => 'Event '.$status.' '.$organizer->id.' '.uniqid(),
            'category' => 'Seminar',
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'venue_name' => 'Gedung Uji',
            'status' => $status,
            'rsvp_enabled' => true,
            'allow_plus_one' => true,
        ]);
    }

    /** Alokasikan entitlement lalu paksa status tertentu untuk uji matriks. */
    protected function makeEntitlementIn(Event $event, Plan $plan, string $mode): EventEntitlement
    {
        $svc = app(EntitlementService::class);
        $ent = $svc->allocate($event, $plan, [
            'user_id' => 1, 'payment_status' => 'paid', 'force_activate' => true,
        ]);

        match ($mode) {
            'active' => null,
            'grace' => tap($ent, function ($e) {
                $e->expires_at = now()->subDay();
                $e->grace_ends_at = now()->addDays(2);
                $e->save();
            }),
            'expired' => tap($ent, function ($e) {
                $e->expires_at = now()->subWeek();
                $e->grace_ends_at = now()->subDays(5);
                $e->status = EntitlementStatus::EXPIRED;
                $e->save();
            }),
            'suspended' => $svc->suspend($ent, 'uji', 1),
            default => throw new \InvalidArgumentException("mode {$mode}"),
        };

        return $ent->fresh();
    }
}
