<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Services\EntitlementService;
use App\Services\UsageService;
use App\Services\Exceptions\EventPassException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RsvpController extends Controller
{
    public function __construct(
        private EntitlementService $entitlements,
        private UsageService $usage,
    ) {}

    private function guest(string $token): Guest
    {
        return Guest::with('event')->where('qr_token', $token)->firstOrFail();
    }

    private function rsvpClosedReason(Guest $guest): ?string
    {
        $event = $guest->event;

        if (! $event->rsvpActive()) {
            return 'Event ini tidak membuka RSVP.';
        }
        if ($event->rsvp_deadline && now()->gt($event->rsvp_deadline)) {
            return 'Batas waktu RSVP untuk event ini sudah lewat ('
                .$event->rsvp_deadline->format('d M Y H.i').' WIB).';
        }

        $decision = $this->entitlements->decide($event, 'rsvp_public');
        if (! $decision['allowed']) {
            return $decision['message'];
        }

        return null;
    }

    public function form(string $token)
    {
        $guest = $this->guest($token);

        if ($reason = $this->rsvpClosedReason($guest)) {
            return redirect()->route('guest.public', $token)->with('error', $reason);
        }

        $entitlement = $this->entitlements->current($guest->event);

        return view('guests.rsvp', compact('guest', 'entitlement'));
    }

    public function submit(Request $request, string $token)
    {
        $guest = $this->guest($token);

        if ($reason = $this->rsvpClosedReason($guest)) {
            return redirect()->route('guest.public', $token)->with('error', $reason);
        }

        $event = $guest->event;
        // quota sudah mencerminkan total orang yang diizinkan (termasuk plus one jika diaktifkan).
        // Jangan tambahkan +1 lagi — itu double-count.
        $maxAttendees = (int) $guest->quota;

        $data = $request->validate([
            'status' => 'required|in:attending,declined',
            'attendees' => 'nullable|required_if:status,attending|integer|min:1|max:'.$maxAttendees,
            'message' => 'nullable|string|max:500',
        ]);

        $attendees = $data['status'] === 'attending'
            ? (int) ($data['attendees'] ?? $guest->quota)
            : 0;

        try {
            DB::transaction(function () use ($event, $guest, $data, $attendees) {
                $this->usage->lockEvent($event);
                $this->entitlements->validateRsvpSubmission($event, $guest, $data['status']);

                $guest->update(['rsvp_status' => $data['status']]);
                $guest->rsvps()->create([
                    'status' => $data['status'],
                    'attendees' => $attendees,
                    'message' => $data['message'] ?? null,
                    'responded_at' => now(),
                ]);
            });
        } catch (EventPassException $e) {
            return redirect()->route('guest.public', $token)->with('error', $e->publicMessage());
        }

        $message = $data['status'] === 'attending'
            ? 'Konfirmasi Kehadiran: '.$guest->name.' ('.$attendees.' orang) diterima'
            : 'Konfirmasi penolakan undangan diterima. Terima kasih atas responsnya.';

        return redirect()->route('guest.public', $token)->with('success', $message);
    }
}
