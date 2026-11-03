<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MemberEventUpdateRequest;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\Plan;
use App\Services\EntitlementService;
use App\Services\EventProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Provisioning event — admin satu-satunya yang membuat/menghapus event
 * (finalisasi prompt.txt). Pembuatan event + entitlement terjadi dalam satu
 * transaksi koheren lewat EventProvisioningService.
 */
class EventController extends Controller
{
    public function __construct(
        private EventProvisioningService $provisioning,
        private EntitlementService $entitlements,
    ) {}

    public function index(Request $request)
    {
        $query = Event::with(['organizer.user', 'entitlement'])->orderBy('starts_at');

        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->where(function ($qq) use ($q) {
                $qq->where('name', 'like', "%{$q}%")
                    ->orWhere('venue_name', 'like', "%{$q}%");
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('organizer_id')) {
            $query->where('organizer_id', $request->query('organizer_id'));
        }

        $events = $query->paginate(15)->withQueryString();
        $organizers = Organizer::with('user')->orderBy('name')->get();

        return view('admin.events.index', compact('events', 'organizers'));
    }

    public function create()
    {
        $organizers = Organizer::with('user')->orderBy('name')->get();
        $plans = Plan::available()->get();

        return view('admin.events.create', compact('organizers', 'plans'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'organizer_id' => 'required|integer|exists:organizers,id',
            'plan_id' => 'required|integer|exists:plans,id',
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:80',
            'description' => 'nullable|string',
            'starts_at' => 'required|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at',
            'venue_name' => 'nullable|string|max:255',
            'venue_address' => 'nullable|string',
            'allow_plus_one' => 'nullable|boolean',
            'status' => 'required|in:draft,upcoming,ongoing,completed,archived',
            'activated_at' => 'nullable|date',
            'post_event_access_duration_days' => 'nullable|integer|min:0|max:365',
            'grace_period_hours' => 'nullable|integer|min:0|max:8760',
            'payment_status' => 'required|in:unpaid,paid',
            'notes' => 'nullable|string|max:500',
        ]);

        $plan = Plan::findOrFail($data['plan_id']);

        $eventData = collect($data)->only([
            'name', 'category', 'description', 'starts_at', 'ends_at',
            'venue_name', 'venue_address', 'allow_plus_one', 'status',
        ])->toArray();
        $eventData['organizer_id'] = $data['organizer_id'];
        // RSVP adalah fitur default saat ini — tidak lagi dikonfigurasi lewat form.
        $eventData['rsvp_enabled'] = true;
        $eventData['allow_plus_one'] = $request->boolean('allow_plus_one');

        $allocation = array_filter([
            'payment_status' => $data['payment_status'],
            'notes' => $data['notes'] ?? null,
            'activated_at' => $data['activated_at'] ?? null,
            'post_event_access_duration_days' => $data['post_event_access_duration_days'] ?? null,
            'grace_period_hours' => $data['grace_period_hours'] ?? null,
        ], fn ($v) => $v !== null);

        $event = $this->provisioning->create($eventData, $plan, $allocation, $request->user()->id);

        return redirect()->route('admin.events.index')
            ->with('success', 'Event "'.$event->name.'" berhasil dibuat dan paket dialokasikan ke member terpilih.');
    }

    public function edit(Event $event)
    {
        $event->load(['organizer.user', 'entitlement']);
        $entitlement = $this->entitlements->current($event);

        return view('admin.events.edit', compact('event', 'entitlement'));
    }

    public function update(MemberEventUpdateRequest $request, Event $event)
    {
        $data = $request->validated();

        $entitlement = $this->entitlements->current($event);
        $newStarts = Carbon::parse($data['starts_at']);
        $newEnds = isset($data['ends_at']) && $data['ends_at'] !== null ? Carbon::parse($data['ends_at']) : null;

        if ($entitlement !== null) {
            $this->entitlements->validateEventSchedule($event, $entitlement, $newStarts, $newEnds);
        }

        $scheduleChanged = $entitlement !== null && (
            ! $event->starts_at?->equalTo($newStarts)
            || (string) $event->ends_at?->toDateTimeString() !== (string) $newEnds?->toDateTimeString()
        );

        $oldStatus = (string) $event->status;
        $event->update($data);

        // Panggil onStatusTransition selalu (termasuk saat entitlement null) agar
        // auto-provision baseline entitlement, deaktivasi staf, dan side-effect lain
        // tetap berjalan pada transisi status yang dipicu admin.
        $this->entitlements->onStatusTransition($event, $oldStatus, (string) $data['status']);

        $recalc = $scheduleChanged ? $this->entitlements->onScheduleChanged($event) : ['changed' => false];

        if ($recalc['changed'] ?? false) {
            $newExpires = $recalc['new_expires']
                ? Carbon::parse($recalc['new_expires'])->translatedFormat('d F Y H:i')
                : 'permanen';
            session()->flash('success', 'Event diperbarui. Masa akses entitlement dihitung ulang menjadi '.$newExpires.'.');

            if (! empty($recalc['expired'])) {
                session()->flash('warning', 'Perhatian: dengan jadwal baru, akses paket event ini berada di luar masa aktif.');
            }
        } else {
            session()->flash('success', 'Event berhasil diperbarui!');
        }

        return redirect()->route('admin.events.index');
    }

    public function destroy(Request $request, Event $event)
    {
        $event->load('organizer');

        $request->validate([
            'confirm_name' => 'required|string',
        ]);
        if ($request->input('confirm_name') !== $event->name) {
            return back()->withInput()
                ->with('error', 'Nama event tidak cocok — ketik persis "'.$event->name.'" untuk menghapus.');
        }

        $entitlement = $this->entitlements->current($event);
        if ($entitlement !== null) {
            $this->entitlements->cancel($entitlement, 'Event dihapus oleh admin.');
        }

        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event dan seluruh data terkait dihapus permanen.');
    }
}
