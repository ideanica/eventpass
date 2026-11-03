<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Organizer;
use App\Models\Plan;
use App\Services\EntitlementService;
use App\Services\EventProvisioningService;
use App\Services\UsageService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EventPassController extends Controller
{
    public function __construct(
        private EntitlementService $entitlements,
        private UsageService $usage,
        private EventProvisioningService $provisioning
    ) {}

    private function organizer(): Organizer
    {
        $user = Auth::user();

        return Organizer::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $user->name.' Events', 'email' => $user->email, 'plan' => 'business']
        );
    }

    private function assertOwner(Event $event): void
    {
        abort_unless($event->organizer_id === $this->organizer()->id, 404);
    }

    public function dashboard(): JsonResponse
    {
        $events = Event::where('organizer_id', $this->organizer()->id)->withCount('guests')->get();

        return response()->json([
            'events' => $events->count(),
            'guests' => $events->sum('guests_count'),
            'attending' => Guest::whereIn('event_id', $events->pluck('id'))->where('rsvp_status', 'attending')->count(),
            'pending' => Guest::whereIn('event_id', $events->pluck('id'))->where('rsvp_status', 'pending')->count(),
            'checked_in' => Guest::whereIn('event_id', $events->pluck('id'))->where('check_in_status', 'checked_in')->count(),
            'event_list' => $events,
        ]);
    }

    public function events(): JsonResponse
    {
        return response()->json(
            Event::where('organizer_id', $this->organizer()->id)
                ->withCount('guests')->with(['guests', 'entitlement'])
                ->latest('starts_at')->get()
        );
    }

    public function storeEvent(Request $request): JsonResponse
    {
        if (! config('eventpass.self_service_event_creation')) {
            $this->authorize('create', Event::class);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:80',
            'description' => 'nullable|string',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'venue_name' => 'nullable|string|max:255',
            'venue_address' => 'nullable|string',
            'rsvp_enabled' => 'boolean',
            'rsvp_deadline' => 'nullable|date',
            'allow_plus_one' => 'boolean',
            'status' => 'nullable|in:draft,upcoming,ongoing,completed,archived',
        ]);

        $data['organizer_id'] = $this->organizer()->id;
        $data['status'] = $data['status'] ?? 'draft';

        $plan = Auth::user()->plan ?: Plan::available()->first();

        if ($plan !== null) {
            $event = $this->provisioning->create($data, $plan, [
                'payment_status' => 'unpaid',
                'notes' => 'Event dibuat via API organizer (transaksi simulasi menunggu penagihan).',
            ], Auth::id());
        } else {
            $event = Event::create($data);
            $this->entitlements->ensureBaselineFor($event);
        }

        return response()->json($event->fresh(['entitlement']), 201);
    }

    public function updateEvent(Request $request, Event $event): JsonResponse
    {
        $this->assertOwner($event);
        $this->authorize('update', $event);

        $entitlement = $this->entitlements->assertReadable($event);
        $this->entitlements->assertConfigurable($event);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'category' => 'sometimes|string|max:80',
            'status' => 'sometimes|in:draft,upcoming,ongoing,completed,archived',
            'venue_name' => 'nullable|string|max:255',
            'starts_at' => 'sometimes|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
        ]);

        $newStarts = isset($data['starts_at']) ? Carbon::parse($data['starts_at']) : $event->starts_at;
        $newEnds = array_key_exists('ends_at', $data)
            ? ($data['ends_at'] !== null ? Carbon::parse($data['ends_at']) : null)
            : $event->ends_at;

        $this->entitlements->validateEventSchedule($event, $entitlement, $newStarts, $newEnds);

        $scheduleChanged = ! $event->starts_at?->equalTo($newStarts)
            || (string) $event->ends_at?->toDateTimeString() !== (string) $newEnds?->toDateTimeString();

        $oldStatus = (string) $event->status;
        $event->update($data);

        if (isset($data['status'])) {
            $this->entitlements->onStatusTransition($event, $oldStatus, (string) $data['status']);
        }

        if ($scheduleChanged) {
            $this->entitlements->onScheduleChanged($event);
        }

        return response()->json($event->fresh());
    }

    public function destroyEvent(Event $event): JsonResponse
    {
        $this->assertOwner($event);
        $this->authorize('delete', $event);

        $entitlement = $this->entitlements->current($event);
        if ($entitlement !== null) {
            $this->entitlements->cancel($entitlement, 'Event dihapus via API.');
        }

        $event->delete();

        return response()->json(['message' => 'Event deleted']);
    }

    public function guests(Event $event): JsonResponse
    {
        $this->assertOwner($event);
        $this->entitlements->assertReadable($event);

        return response()->json($event->guests()->latest()->get());
    }

    public function storeGuest(Request $request, Event $event): JsonResponse
    {
        $this->assertOwner($event);
        $this->entitlements->assertOperational($event);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'category' => 'nullable|string|max:80',
            'quota' => 'nullable|integer|min:1|max:99',
            'notes' => 'nullable|string',
        ]);

        $quota = (int) ($data['quota'] ?? 1);

        $data['event_id'] = $event->id;
        $data['quota'] = $quota;
        $data['qr_token'] = Str::random(20);

        $guest = DB::transaction(function () use ($event, $quota, $data) {
            $this->usage->lockEvent($event);
            $this->usage->validateInvitationCreate($event, 1, $quota);

            return Guest::create($data);
        });

        return response()->json($guest, 201);
    }

    public function updateGuest(Request $request, Guest $guest): JsonResponse
    {
        $event = $guest->event;
        $this->assertOwner($event);
        $this->entitlements->assertOperational($event);

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'category' => 'nullable|string|max:80',
            'quota' => 'nullable|integer|min:1|max:99',
            'notes' => 'nullable|string',
        ]);

        if (isset($data['quota']) && (int) $data['quota'] !== (int) $guest->quota) {
            $quota = (int) $data['quota'];
            DB::transaction(function () use ($event, $guest, $quota, $data) {
                $this->usage->lockEvent($event);
                $this->usage->validateQuotaChange($event, $guest, $quota);
                $guest->update($data);
            });

            return response()->json($guest->fresh());
        }

        $guest->update($data);

        return response()->json($guest->fresh());
    }

    public function destroyGuest(Guest $guest): JsonResponse
    {
        $event = $guest->event;
        $this->assertOwner($event);
        $this->entitlements->assertOperational($event);

        $guest->delete();

        return response()->json(['message' => 'Guest deleted']);
    }

    public function rsvp(Request $request, Guest $guest): JsonResponse
    {
        $event = $guest->event;
        $this->assertOwner($event);

        $data = $request->validate([
            'status' => 'required|in:pending,attending,declined',
            'attendees' => 'nullable|integer|min:1|max:'.$guest->quota,
            'message' => 'nullable|string|max:1000',
        ]);

        if ($data['status'] === 'pending' && $guest->rsvp_status === 'pending') {
            return response()->json(['guest' => $guest->fresh(), 'rsvp' => $guest->rsvps()->latest('id')->first()]);
        }

        $rsvp = DB::transaction(function () use ($event, $guest, $data) {
            $this->usage->lockEvent($event);
            $this->entitlements->validateRsvpSubmission($event, $guest, $data['status']);

            $guest->update(['rsvp_status' => $data['status']]);

            return $guest->rsvps()->create($data + ['responded_at' => now()]);
        });

        return response()->json(['guest' => $guest->fresh(), 'rsvp' => $rsvp]);
    }

    public function publicGuest(string $token): JsonResponse
    {
        $guest = Guest::with('event')->where('qr_token', $token)->firstOrFail();

        $entitlement = $guest->event ? $this->entitlements->current($guest->event) : null;
        if ($entitlement !== null && ! $entitlement->hasFeature('digital_ticket')) {
            abort(403, 'Tiket digital tidak termasuk paket event ini. Hubungi panitia.');
        }

        return response()->json($guest);
    }

    public function checkIn(Request $request, Guest $guest): JsonResponse
    {
        $event = $guest->event;
        $this->assertOwner($event);

        $data = $request->validate([
            'attendees' => 'required|integer|min:1|max:'.$guest->quota,
        ]);

        $attendees = (int) $data['attendees'];
        $this->entitlements->validateCheckinOperation($event, $guest, $attendees, manual: true);

        $check = DB::transaction(function () use ($event, $guest, $attendees) {
            $this->usage->lockEvent($event);
            $locked = Guest::whereKey($guest->id)->lockForUpdate()->first();
            if (! $locked || $locked->check_in_status === 'checked_in') {
                return null;
            }
            $this->usage->validateCheckIn($event, $locked, $attendees);

            $locked->update(['check_in_status' => 'checked_in']);

            return $locked->checkIns()->create(['attendees' => $attendees, 'checked_in_at' => now()]);
        });

        if ($check === null) {
            abort(409, 'Guest already checked in.');
        }

        return response()->json(['guest' => $guest->fresh(), 'check_in' => $check], 201);
    }
}
