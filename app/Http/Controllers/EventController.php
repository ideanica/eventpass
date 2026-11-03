<?php

namespace App\Http\Controllers;

use App\Http\Requests\MemberEventUpdateRequest;
use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Guest;
use App\Models\Organizer;
use App\Models\Staff;
use App\Services\EntitlementService;
use App\Services\UsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public function __construct(
        private EntitlementService $entitlements,
        private UsageService $usage,
    ) {}

    private function organizer(): Organizer
    {
        $user = Auth::user();

        return Organizer::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $user->name.' Events', 'email' => $user->email, 'plan' => 'free']
        );
    }

    /** Baris staf (status aktif) milik user yang login pada event ini — null bila bukan staff. */
    private function staffRow(Event $event): ?Staff
    {
        $user = Auth::user();
        if ($user->role !== 'staff') {
            return null;
        }

        return Staff::where('event_id', $event->id)
            ->where('user_id', $user->id)
            ->where('status', Staff::STATUS_ACTIVE)
            ->first();
    }

    /** Scanner boleh diakses organizer pemilik event ATAU staf aktif event tersebut. */
    private function assertScannerAccess(Event $event): ?Staff
    {
        if ($row = $this->staffRow($event)) {
            return $row;
        }
        abort_unless($event->organizer_id === $this->organizer()->id, 404);

        return null;
    }

    public function index()
    {
        $events = Event::where('organizer_id', $this->organizer()->id)
            ->with('entitlement')
            ->withCount(['guests', 'guests as checked_in_count' => fn ($q) => $q->where('check_in_status', 'checked_in')])
            ->orderBy('starts_at')
            ->get();

        $usageBatch = $this->usage->remainingBatch($events);

        return view('events.index', compact('events', 'usageBatch'));
    }

    // Pembuatan event = provisioning admin (prompt.txt) — lihat Admin\EventController.

    public function show(Event $event)
    {
        abort_unless($event->organizer_id === $this->organizer()->id, 404);

        $entitlement = $this->entitlements->current($event);
        $remaining = $this->usage->remaining($event, $this->usage->usage($event));

        // Ensure $guests is always defined to avoid "Undefined variable $guests" errors in the view.
        $guests = $event->guests()->orderBy('id')->get();
        $stats = [
            'total' => $guests->count(),
            'checked_in' => $guests->where('check_in_status', 'checked_in')->count(),
            'not_checked_in' => $guests->where('check_in_status', 'not_checked_in')->count(),
        ];

        $ops = [
            'guest' => $this->entitlements->decide($event, 'guest'),
            'import' => $this->entitlements->decide($event, 'import'),
            'qr' => $this->entitlements->decide($event, 'qr'),
            'manual_checkin' => $this->entitlements->decide($event, 'manual_checkin'),
        ];

        return view('events.show', compact('event', 'guests', 'stats', 'entitlement', 'remaining', 'ops'));
    }

    public function edit(Event $event)
    {
        abort_unless($event->organizer_id === $this->organizer()->id, 404);

        $entitlement = $this->entitlements->current($event);

        return view('events.edit', compact('event', 'entitlement'));
    }

    public function update(MemberEventUpdateRequest $request, Event $event)
    {
        $this->authorize('update', $event);

        $entitlement = $this->entitlements->assertReadable($event);
        $this->entitlements->assertConfigurable($event);

        $data = $request->validated();

        // Branding = fitur berbayar (custom_branding). Perubahan apa pun pada
        // warna/logo wajib lolos gerbang paket, bukan sekadar disembunyikan di UI.
        $brandingChanged = (array_key_exists('brand_color', $data) && $data['brand_color'] !== $event->brand_color)
            || (array_key_exists('brand_logo_url', $data) && $data['brand_logo_url'] !== $event->brand_logo_url);

        if ($brandingChanged) {
            $this->entitlements->assertFeature($event, 'custom_branding');
        }

        if (! Auth::user()->isAdmin() && ($data['status'] ?? null) !== $event->status) {
            $data['status'] = $event->status; // transisi status = hak admin (provisioning) / otomatis oleh scheduler
        }

        // Pastikan status selalu ada (fallback ke status saat ini jika tidak dikirim)
        $data['status'] = $data['status'] ?? $event->status;

        $newStarts = Carbon::parse($data['starts_at']);
        $newEnds = isset($data['ends_at']) && $data['ends_at'] !== null ? Carbon::parse($data['ends_at']) : null;
        $this->entitlements->validateEventSchedule($event, $entitlement, $newStarts, $newEnds);

        $scheduleChanged = ! $event->starts_at?->equalTo($newStarts)
            || (string) $event->ends_at?->toDateTimeString() !== (string) $newEnds?->toDateTimeString();

        $oldStatus = (string) $event->status;
        $event->update($data);

        // Panggil onStatusTransition hanya jika status benar-benar berubah,
        // agar side-effect (deactivate staff, activate entitlement) tidak terpicu sia-sia.
        if ((string) $data['status'] !== $oldStatus) {
            $this->entitlements->onStatusTransition($event, $oldStatus, (string) $data['status']);
        }

        $recalc = $scheduleChanged ? $this->entitlements->onScheduleChanged($event) : ['changed' => false];

        if ($recalc['changed'] ?? false) {
            $newExpires = $recalc['new_expires']
                ? Carbon::parse($recalc['new_expires'])->translatedFormat('d F Y H:i')
                : 'permanen';
            session()->flash('success', 'Event diperbarui. Masa akses entitlement ikut dihitung ulang menjadi '.$newExpires.'.');

            if (! empty($recalc['expired'])) {
                session()->flash('warning', 'Perhatian: dengan jadwal baru, akses paket event ini berada di luar masa aktif. Operasional tulis ditutup sampai jadwal/paket disesuaikan.');
            }
        } else {
            session()->flash('success', 'Event berhasil diperbarui!');
        }

        return redirect()->route('events.show', $event);
    }

    public function destroy(Event $event)
    {
        $this->authorize('delete', $event);

        $entitlement = $this->entitlements->current($event);
        if ($entitlement !== null) {
            $this->entitlements->cancel($entitlement, 'Event dihapus oleh admin.');
        }

        $event->delete();

        return redirect()->route('events.index')->with('success', 'Event berhasil dihapus!');
    }

    public function scanner(Event $event)
    {
        $actorStaff = $this->assertScannerAccess($event);

        $this->entitlements->assertReadable($event);
        $this->entitlements->assertFeature($event, 'qr_scanner');

        $decision = $this->entitlements->decide($event, 'scanner');
        $scannerNotice = $decision['allowed'] ? null : $decision['message'];

        $stats = $this->scannerStats($event);
        $recentCheckIns = CheckIn::whereIn('guest_id', $event->guests()->select('id'))
            ->with('guest:id,name,category')
            ->latest('checked_in_at')
            ->limit(10)
            ->get()
            ->map(fn (CheckIn $checkIn) => [
                'name' => $checkIn->guest?->name ?? 'Tamu',
                'category' => $checkIn->guest?->category ?? '-',
                'attendees' => $checkIn->attendees,
                'checked_in' => $checkIn->checked_in_at?->toIso8601String(),
            ])
            ->values();

        $scannerStaff = Staff::where('event_id', $event->id)
            ->where('status', Staff::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();

        return view('events.scanner', compact('event', 'stats', 'recentCheckIns', 'scannerNotice', 'scannerStaff', 'actorStaff'));
    }

    /**
     * Validate a scanned token without checking the guest in.
     * The staff member confirms the check-in in a second step.
     */
    public function scanResult(Request $request, Event $event)
    {
        $this->assertScannerAccess($event);

        $token = $this->extractToken($request->input('token'));
        if ($token === '') {
            return $this->scanError('invalid', 'Token QR kosong.', 422);
        }

        $guest = Guest::where('qr_token', $token)->first();
        if (! $guest) {
            return $this->scanError('invalid', 'QR code tidak valid atau tidak terdaftar.', 404);
        }

        if ((int) $guest->event_id !== (int) $event->id) {
            return $this->scanError(
                'wrong_event',
                'QR code ini milik event lain ('.($guest->event?->name ?? 'event tidak dikenal').').',
                409
            );
        }

        if ($event->status === 'archived') {
            return $this->scanError('event_closed', 'Check-in untuk event ini sudah ditutup.', 403);
        }

        // QR tidak dapat discan sebelum tanggal acara dimulai
        if ($event->starts_at && now()->lt($event->starts_at)) {
            return $this->scanError(
                'event_not_started',
                'Acara belum dimulai. Check-in baru dapat dilakukan mulai '.$event->starts_at->translatedFormat('d F Y, H:i').' WIB.',
                403
            );
        }

        // QR tidak dapat discan setelah event berakhir
        if ($event->ends_at && now()->gt($event->ends_at)) {
            return $this->scanError(
                'event_ended',
                'Acara sudah berakhir pada '.$event->ends_at->translatedFormat('d F Y, H:i').' WIB. Check-in tidak dapat dilakukan.',
                403
            );
        }

        $decision = $this->entitlements->decide($event, 'scanner');
        if (! $decision['allowed']) {
            return $this->scanError($decision['state'], $decision['message'], 403);
        }

        $payload = $this->guestPayload($guest);

        if ($guest->check_in_status === 'checked_in') {
            return response()->json([
                'success' => false,
                'state' => 'already_checked_in',
                'already' => true,
                'message' => 'Tamu ini sudah melakukan check-in.',
                'guest' => $payload,
                'stats' => $this->scannerStats($event),
            ], 409);
        }

        $state = $guest->rsvp_status === 'attending' ? 'valid' : 'pending_rsvp';

        $message = match ($guest->rsvp_status) {
            'attending' => 'QR valid. Konfirmasi kehadiran tamu.',
            'declined' => 'QR valid, tetapi tamu menyatakan tidak hadir (RSVP declined).',
            default => 'QR valid, tetapi tamu belum mengonfirmasi RSVP.',
        };

        return response()->json([
            'success' => true,
            'state' => $state,
            'message' => $message,
            'guest' => $payload,
            'stats' => $this->scannerStats($event),
        ]);
    }

    /**
     * Confirm check-in after the staff member has seen the guest details.
     */
    public function scanCheckIn(Request $request, Event $event)
    {
        $actorStaff = $this->assertScannerAccess($event);

        $token = $this->extractToken($request->input('token'));
        if ($token === '') {
            return $this->scanError('invalid', 'Token QR kosong.', 422);
        }

        $guest = Guest::where('qr_token', $token)->where('event_id', $event->id)->first();
        if (! $guest) {
            return $this->scanError('invalid', 'QR code tidak valid atau bukan milik event ini.', 404);
        }

        if ($event->status === 'archived') {
            return $this->scanError('event_closed', 'Check-in untuk event ini sudah ditutup.', 403);
        }

        // QR tidak dapat discan sebelum tanggal acara dimulai
        if ($event->starts_at && now()->lt($event->starts_at)) {
            return $this->scanError(
                'event_not_started',
                'Acara belum dimulai. Check-in baru dapat dilakukan mulai '.$event->starts_at->translatedFormat('d F Y, H:i').' WIB.',
                403
            );
        }

        // QR tidak dapat discan setelah event berakhir
        if ($event->ends_at && now()->gt($event->ends_at)) {
            return $this->scanError(
                'event_ended',
                'Acara sudah berakhir pada '.$event->ends_at->translatedFormat('d F Y, H:i').' WIB. Check-in tidak dapat dilakukan.',
                403
            );
        }

        $decision = $this->entitlements->decide($event, 'scanner');
        if (! $decision['allowed']) {
            return $this->scanError($decision['state'], $decision['message'], 403);
        }

        $quota = max(1, (int) $guest->quota);
        $data = $request->validate([
            'attendees' => "required|integer|min:1|max:{$quota}",
        ], [
            'attendees.max' => "Jumlah hadir tidak boleh melebihi kuota tamu ({$quota} orang).",
        ]);

        $staffId = null;
        if ($actorStaff !== null) {
            $staffId = $actorStaff->id;
        } elseif ($requested = (int) $request->input('staff_id')) {
            $staffId = Staff::where('event_id', $event->id)
                ->whereKey($requested)
                ->where('status', Staff::STATUS_ACTIVE)
                ->value('id');
        }

        $result = DB::transaction(function () use ($event, $guest, $data, $staffId) {
            $this->usage->lockEvent($event);
            $locked = Guest::whereKey($guest->id)->lockForUpdate()->first();

            if (! $locked || $locked->check_in_status === 'checked_in') {
                return ['conflict' => true, 'guest' => $locked];
            }

            $this->usage->validateCheckIn($event, $locked, (int) $data['attendees']);

            $locked->update(['check_in_status' => 'checked_in']);
            $locked->checkIns()->create([
                'staff_id' => $staffId,
                'attendees' => $data['attendees'],
                'checked_in_at' => now(),
            ]);

            return ['conflict' => false, 'guest' => $locked->fresh()];
        });

        if ($result['conflict']) {
            return response()->json([
                'success' => false,
                'state' => 'already_checked_in',
                'already' => true,
                'message' => 'Tamu ini sudah melakukan check-in.',
                'guest' => $result['guest'] ? $this->guestPayload($result['guest']) : null,
                'stats' => $this->scannerStats($event),
            ], 409);
        }

        return response()->json([
            'success' => true,
            'state' => 'checked_in',
            'message' => 'Check-in berhasil!',
            'guest' => $this->guestPayload($result['guest']),
            'stats' => $this->scannerStats($event),
        ]);
    }

    public function scanStats(Event $event)
    {
        $this->assertScannerAccess($event);
        $this->entitlements->checkFeatureAccess($event, 'qr_scanner');

        return response()->json($this->scannerStats($event));
    }

    private function scannerStats(Event $event): array
    {
        $total = $event->guests()->count();
        $checkedIn = $event->guests()->where('check_in_status', 'checked_in')->count();

        return [
            'total' => $total,
            'checked_in' => $checkedIn,
            'remaining' => max(0, $total - $checkedIn),
            'percent' => $total > 0 ? (int) round($checkedIn / $total * 100) : 0,
        ];
    }

    private function guestPayload(Guest $guest): array
    {
        $lastCheckIn = $guest->checkIns()->latest('checked_in_at')->first();

        return [
            'name' => $guest->name,
            'category' => $guest->category,
            'quota' => (int) $guest->quota,
            'rsvp_status' => $guest->rsvp_status,
            'check_in_status' => $guest->check_in_status,
            'checked_in_at' => $lastCheckIn?->checked_in_at?->toIso8601String(),
            'attendees_checked' => $lastCheckIn?->attendees,
        ];
    }

    /**
     * Accept a raw token, a full invitation URL, or a pasted path.
     */
    private function extractToken(?string $input): string
    {
        $input = trim((string) $input);
        if ($input === '') {
            return '';
        }

        if (preg_match('~/invitation/([^/?#]+)~i', $input, $matches)) {
            return urldecode($matches[1]);
        }

        if (str_contains($input, '/')) {
            $path = parse_url($input, PHP_URL_PATH) ?: $input;
            $parts = array_values(array_filter(explode('/', $path), fn ($part) => $part !== ''));

            return $parts ? urldecode(end($parts)) : '';
        }

        return $input;
    }

    private function scanError(string $state, string $message, int $status)
    {
        return response()->json([
            'success' => false,
            'state' => $state,
            'message' => $message,
        ], $status);
    }
}
