<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventEntitlement;
use App\Models\Organizer;
use App\Models\Plan;
use App\Services\EntitlementService;
use App\Services\UsageService;
use App\Support\EntitlementStatus;
use Illuminate\Http\Request;

/**
 * Kelola entitlement — penuh di tangan admin (alokasi, suspend, reaktivasi,
 * perpanjangan, ganti paket). Member hanya bisa melihat (events.subscription).
 */
class EntitlementController extends Controller
{
    public function __construct(
        private EntitlementService $entitlements,
        private UsageService $usage,
    ) {}

    public function index(Request $request)
    {
        $query = EventEntitlement::with(['event', 'organizer', 'plan']);

        $mode = $request->query('mode', 'live');
        if ($mode === 'history') {
            $query->where('status', EntitlementStatus::CANCELLED)->history();
        } else {
            $query->whereIn('status', EntitlementStatus::ASSIGNED);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }
        if ($request->filled('plan_id')) {
            $query->where('plan_id', $request->query('plan_id'));
        }
        if ($request->filled('organizer_id')) {
            $query->where('organizer_id', $request->query('organizer_id'));
        }
        if ($request->filled('q')) {
            $q = $request->query('q');
            $query->whereHas('event', function ($qq) use ($q) {
                $qq->where('name', 'like', "%{$q}%");
            });
        }

        $entitlements = $query->orderBy('id')->paginate(15)->withQueryString();
        $plans = Plan::orderBy('display_order')->get(['id', 'name']);
        $organizers = Organizer::orderBy('name')->get(['id', 'name']);

        return view('admin.entitlements.index', compact(
            'entitlements', 'plans', 'organizers', 'mode'
        ));
    }

    public function show(EventEntitlement $entitlement)
    {
        $entitlement->load(['event', 'organizer', 'plan', 'assignedBy']);
        $event = $entitlement->event;

        $remaining = $event !== null
            ? $this->usage->remaining($event, $this->usage->usage($event))
            : [];
        $history = $event !== null
            ? EventEntitlement::where('event_id', $event->id)->orderBy('id')->get()
            : collect([$entitlement]);
        $plans = Plan::available()->get();

        return view('admin.entitlements.show', compact('entitlement', 'event', 'remaining', 'history', 'plans'));
    }

    public function assignForm(Request $request)
    {
        $events = Event::with(['organizer', 'entitlement'])->orderByDesc('starts_at')->get();
        $plans = Plan::available()->get();
        $preselectedEvent = $request->integer('event_id') ?: null;

        return view('admin.entitlements.assign', compact('events', 'plans', 'preselectedEvent'));
    }

    public function assign(Request $request)
    {
        $data = $request->validate([
            'event_id' => 'required|integer|exists:events,id',
            'plan_id' => 'required|integer|exists:plans,id',
            'activation_date' => 'nullable|date',
            'payment_status' => 'required|in:unpaid,paid',
            'post_event_access_duration_days' => 'nullable|integer|min:0|max:365',
            'grace_period_hours' => 'nullable|integer|min:0|max:8760',
            'notes' => 'nullable|string|max:500',
        ]);

        $event = Event::findOrFail($data['event_id']);
        $plan = Plan::findOrFail($data['plan_id']);

        $options = array_filter([
            'payment_status' => $data['payment_status'],
            'notes' => $data['notes'] ?? null,
            'post_event_access_duration_days' => $data['post_event_access_duration_days'] ?? null,
            'grace_period_hours' => $data['grace_period_hours'] ?? null,
        ], fn ($v) => $v !== null);

        if (! empty($data['activation_date'])) {
            $options['activated_at'] = $data['activation_date'];
        }

        $current = $this->entitlements->current($event);
        if ($current !== null) {
            $options['parent_id'] = $current->id;
        }

        $entitlement = $this->entitlements->allocate($event, $plan, array_merge([
            'source' => 'admin_provision',
            'activation_type' => 'admin_assigned',
            'user_id' => $request->user()->id,
        ], $options));

        return redirect()->route('admin.entitlements.show', $entitlement)
            ->with('success', 'Entitlement "'.$plan->name.'" dialokasikan ke event "'.$event->name.'".');
    }

    public function suspend(Request $request, EventEntitlement $entitlement)
    {
        $data = $request->validate([
            'reason' => 'required|string|max:255',
        ]);

        $this->entitlements->suspend($entitlement, $data['reason'], $request->user()->id);

        return back()->with('success', 'Entitlement ditangguhkan oleh admin: '.$data['reason']);
    }

    public function reactivate(Request $request, EventEntitlement $entitlement)
    {
        $this->entitlements->reactivate($entitlement, $request->user()->id);

        return back()->with('success', 'Entitlement diaktifkan kembali.');
    }

    public function extend(Request $request, EventEntitlement $entitlement)
    {
        $data = $request->validate([
            'days' => 'required|integer|min:1|max:365',
        ]);

        $event = $entitlement->event;
        if ($event === null) {
            return back()->with('error', 'Event dari entitlement ini sudah dihapus.');
        }

        $this->entitlements->extend($event, (int) $data['days'], $request->user()->id, ['force' => true]);

        return back()->with('success', 'Akses event "'.$event->name.'" diperpanjang '.$data['days'].' hari oleh admin.');
    }

    public function changePlan(Request $request, EventEntitlement $entitlement)
    {
        $data = $request->validate([
            'plan_id' => 'required|integer|exists:plans,id',
            'payment_status' => 'required|in:unpaid,paid',
        ]);

        $event = $entitlement->event;
        if ($event === null) {
            return back()->with('error', 'Event dari entitlement ini sudah dihapus.');
        }

        $plan = Plan::findOrFail($data['plan_id']);

        $new = $this->entitlements->upgrade($event, $plan, $request->user()->id, [
            'source' => 'admin_provision',
            'payment_status' => $data['payment_status'],
            'force_activate' => in_array((string) $event->status, ['upcoming', 'ongoing', 'completed'], true),
        ]);

        return redirect()->route('admin.entitlements.show', $new)
            ->with('success', 'Paket event "'.$event->name.'" diganti ke "'.$plan->name.'".');
    }
}
