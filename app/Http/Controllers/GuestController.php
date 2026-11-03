<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Organizer;
use App\Services\EntitlementService;
use App\Services\QrGenerator;
use App\Services\UsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class GuestController extends Controller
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

    public function store(Request $request, Event $event)
    {
        abort_unless($event->organizer_id === $this->organizer()->id, 404);

        $this->entitlements->assertOperational($event);

        $allowPlusOne = (bool) ($event->allow_plus_one ?? false);

        // Validasi kuota dengan batasan yang tepat berdasarkan allow_plus_one.
        // Dengan cara ini, jika quota > 1 dikirim saat plus_one=false, validasi gagal
        // dengan pesan yang jelas — bukan silently di-clamp tanpa feedback.
        $maxQuota = $allowPlusOne ? 99 : 1;

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'category' => 'nullable|string|max:80',
            'quota' => "nullable|integer|min:1|max:{$maxQuota}",
            'rsvp_status' => 'nullable|in:pending,attending,declined',
            'notes' => 'nullable|string',
        ], [
            'quota.max' => $allowPlusOne
                ? 'Kuota tamu maksimal 99 orang.'
                : 'Event ini tidak mengizinkan plus one — kuota tamu hanya 1 orang.',
        ]);

        $quota = (int) ($data['quota'] ?? 1);

        $data['event_id'] = $event->id;
        $data['qr_token'] = Str::random(32);
        $data['category'] = $data['category'] ?? 'Regular';
        $data['quota'] = $quota;
        $data['rsvp_status'] = $data['rsvp_status'] ?? 'pending';

        DB::transaction(function () use ($event, $quota, $data) {
            $this->usage->lockEvent($event);
            $this->usage->validateInvitationCreate($event, 1, $quota);
            Guest::create($data);
        });

        return redirect()->route('events.show', $event)->with('success', 'Tamu berhasil ditambahkan!');
    }

    public function update(Request $request, Guest $guest)
    {
        abort_unless($guest->event->organizer_id === $this->organizer()->id, 404);
        $event = $guest->event;

        $this->entitlements->assertOperational($event);

        $allowPlusOne = (bool) ($event->allow_plus_one ?? false);
        $maxQuota = $allowPlusOne ? 99 : 1;

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'category' => 'nullable|string|max:80',
            'quota' => "nullable|integer|min:1|max:{$maxQuota}",
            'rsvp_status' => 'nullable|in:pending,attending,declined',
            'notes' => 'nullable|string',
        ], [
            'quota.max' => $allowPlusOne
                ? 'Kuota tamu maksimal 99 orang.'
                : 'Event ini tidak mengizinkan plus one — kuota tamu hanya 1 orang.',
        ]);

        $newQuota = (int) ($data['quota'] ?? $guest->quota);
        if (($data['rsvp_status'] ?? $guest->rsvp_status) !== $guest->rsvp_status) {
            $this->entitlements->assertFeature($event, 'rsvp');
        }

        DB::transaction(function () use ($event, $guest, $newQuota, $data) {
            $this->usage->lockEvent($event);
            if ($newQuota !== (int) $guest->quota) {
                $this->usage->validateQuotaChange($event, $guest, $newQuota);
            }
            $guest->update($data);
        });

        return redirect()->route('events.show', $event)->with('success', 'Data tamu berhasil diperbarui!');
    }

    public function destroy(Guest $guest)
    {
        abort_unless($guest->event->organizer_id === $this->organizer()->id, 404);

        $this->entitlements->assertOperational($guest->event);

        $event = $guest->event;
        $guest->delete();

        return redirect()->route('events.show', $event)->with('success', 'Tamu berhasil dihapus!');
    }

    public function checkIn(Request $request, Guest $guest)
    {
        abort_unless($guest->event->organizer_id === $this->organizer()->id, 404);
        $event = $guest->event;

        $attendees = max(1, (int) $guest->quota);

        // Cek fitur dan entitlement saja di luar transaksi (cepat, tanpa lock).
        // validateCheckIn (quota capacity) dijalankan di dalam transaksi pada row
        // yang sudah di-lock agar tidak ada race condition.
        $this->entitlements->assertFeature($event, 'manual_checkin');
        $decision = $this->entitlements->decide($event, 'manual_checkin');
        if (! $decision['allowed']) {
            throw new \App\Services\Exceptions\EntitlementBlockedException($decision['message'], $decision['state']);
        }

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => 'Check-in manual wajib disertai alasan yang jelas.',
            'reason.min' => 'Alasan check-in manual terlalu pendek (minimal 5 karakter).',
        ]);

        $result = DB::transaction(function () use ($guest, $event, $attendees, $data) {
            $this->usage->lockEvent($event);
            $locked = Guest::whereKey($guest->id)->lockForUpdate()->first();
            if (! $locked || $locked->check_in_status === 'checked_in') {
                return false;
            }
            $this->usage->validateCheckIn($event, $locked, $attendees);

            $locked->update(['check_in_status' => 'checked_in']);
            $locked->checkIns()->create([
                'attendees' => $attendees,
                'checked_in_at' => now(),
                'manual_reason' => $data['reason'],
            ]);

            return true;
        });

        if (! $result) {
            return redirect()->route('events.show', $event)->with('error', 'Tamu ini sudah check-in.');
        }

        return redirect()->route('events.show', $event)->with('success', 'Check-in berhasil untuk '.$guest->name.'!');
    }

    public function qrCode(Guest $guest)
    {
        abort_unless($guest->event->organizer_id === $this->organizer()->id, 404);

        $this->entitlements->validateQrGeneration($guest->event);

        $url = route('guest.public', $guest->qr_token);
        $qr = QrCode::format('svg')->size(300)->errorCorrection('H')->generate($url);

        return response($qr, 200)->header('Content-Type', 'image/svg+xml');
    }

    // Download QR as PNG for easy saving
    public function downloadQr(Guest $guest, QrGenerator $qrGenerator)
    {
        abort_unless($guest->event->organizer_id === $this->organizer()->id, 404);

        $this->entitlements->validateQrGeneration($guest->event);

        return $this->qrDownloadResponse($guest, $qrGenerator);
    }

    /**
     * Public QR download — used by the ticket page.
     */
    public function publicQrDownload(string $token, QrGenerator $qrGenerator)
    {
        $guest = Guest::where('qr_token', $token)->firstOrFail();
        $this->assertDigitalTicket($guest);

        return $this->qrDownloadResponse($guest, $qrGenerator);
    }

    private function qrDownloadResponse(Guest $guest, QrGenerator $qrGenerator)
    {
        $url = route('guest.public', $guest->qr_token);
        $baseName = 'qr_'.Str::slug($guest->name ?: 'guest').'_'.$guest->id;

        if (! function_exists('imagecreatetruecolor')) {
            // GD is unavailable: serve an SVG download instead of failing.
            $svg = QrCode::format('svg')->size(400)->errorCorrection('H')->generate($url);

            return response($svg, 200)
                ->header('Content-Type', 'image/svg+xml')
                ->header('Content-Disposition', "attachment; filename=\"{$baseName}.svg\"");
        }

        return response($qrGenerator->make($url, 400), 200)
            ->header('Content-Type', $qrGenerator->mime())
            ->header('Content-Disposition', "attachment; filename=\"{$baseName}.{$qrGenerator->extension()}\"");
    }

    /**
     * Public QR image — accessible without auth (used in public ticket page).
     */
    public function publicQrImage(string $token)
    {
        $guest = Guest::where('qr_token', $token)->firstOrFail();
        $this->assertDigitalTicket($guest);

        $url = route('guest.public', $token);
        $qr = QrCode::format('svg')->size(300)->errorCorrection('H')->generate($url);

        return response($qr, 200)->header('Content-Type', 'image/svg+xml');
    }

    public function publicGuest(string $token)
    {
        $guest = Guest::with('event')->where('qr_token', $token)->firstOrFail();
        $this->assertDigitalTicket($guest);

        $entitlement = $this->entitlements->current($guest->event);

        return view('guest.public', compact('guest', 'entitlement'));
    }

    /**
     * Tiket digital (halaman tiket + gambar QR publik) adalah fitur paket.
     * Tanpa gerbang ini, token tamu tetap bisa menarik QR walau fitur dimatikan.
     */
    private function assertDigitalTicket(Guest $guest): void
    {
        $event = $guest->event;
        if ($event === null) {
            abort(404);
        }

        $entitlement = $this->entitlements->current($event);

        if ($entitlement !== null && ! $entitlement->hasFeature('digital_ticket')) {
            abort(403, 'Tiket digital tidak termasuk paket event ini. Hubungi panitia.');
        }
    }

    public function importForm(Event $event)
    {
        abort_unless($event->organizer_id === $this->organizer()->id, 404);

        $this->entitlements->assertFeature($event, 'guest_import');
        $this->entitlements->assertOperational($event);

        $remaining = $this->usage->remaining($event);

        return view('guests.import', compact('event', 'remaining'));
    }

    /**
     * Import CSV — ATOMIC: kapasitas divalidasi untuk semua baris sebelum insert;
     * satu baris saja melebihi batas → seluruh import dibatalkan (rollback).
     */
    public function import(Request $request, Event $event)
    {
        abort_unless($event->organizer_id === $this->organizer()->id, 404);

        $this->entitlements->assertFeature($event, 'guest_import');
        $this->entitlements->assertOperational($event);

        $request->validate(['csv' => 'required|file|mimes:csv,txt|max:2048']);

        $file = $request->file('csv');
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return redirect()->route('events.show', $event)->with('error', 'File CSV tidak dapat dibaca.');
        }
        fgetcsv($handle); // header

        $allowPlusOne = (bool) ($event->allow_plus_one ?? false);
        $maxQuota = $allowPlusOne ? 99 : 1;

        $rows = [];
        $quotaErrors = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (empty($row[0])) {
                continue;
            }
            $rawQuota = max(1, (int) ($row[4] ?? 1));
            if ($rawQuota > $maxQuota) {
                $quotaErrors[] = 'Baris "'.trim((string) $row[0]).'" memiliki quota '.$rawQuota.' — event ini tidak mengizinkan pendamping (maks. 1).';
            }
            $rows[] = [
                'name' => trim((string) $row[0]),
                'phone' => $row[1] ?? null,
                'email' => $row[2] ?? null,
                'category' => ($row[3] ?? '') !== '' ? $row[3] : 'Regular',
                'quota' => min($rawQuota, $maxQuota),
                'notes' => $row[5] ?? null,
            ];
        }
        fclose($handle);

        if ($quotaErrors !== []) {
            return redirect()->route('guests.import.form', $event)
                ->with('error', 'Import ditolak — '.count($quotaErrors).' baris memiliki quota melebihi batas: '.implode('; ', array_slice($quotaErrors, 0, 3)).(count($quotaErrors) > 3 ? '...' : ''));
        }

        if ($rows === []) {
            return redirect()->route('events.show', $event)->with('error', 'CSV kosong atau tidak memiliki baris data (kolom pertama harus nama tamu).');
        }

        $count = DB::transaction(function () use ($event, $rows) {
            $this->usage->lockEvent($event);
            $this->usage->validateBulkInvitations($event, $rows);

            foreach ($rows as $row) {
                Guest::create($row + [
                    'event_id' => $event->id,
                    'qr_token' => Str::random(32),
                ]);
            }

            return count($rows);
        });

        return redirect()->route('events.show', $event)
            ->with('success', $count.' tamu berhasil diimport!');
    }

    /**
     * Ekspor daftar tamu ke CSV — fitur guest_export, tetap boleh saat akses expired.
     */
    public function export(Event $event)
    {
        abort_unless($event->organizer_id === $this->organizer()->id, 404);

        $this->entitlements->assertFeature($event, 'guest_export');
        $this->entitlements->assertReadable($event);

        $guests = $event->guests()->orderBy('id')->get();

        $filename = 'tamu_'.Str::slug($event->name).'_'.now()->format('Ymd_His').'.csv';

        $callback = function () use ($guests) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Nama', 'Telepon', 'Email', 'Kategori', 'Kuota', 'RSVP', 'Check-in', 'Catatan', 'Dibuat']);
            foreach ($guests as $guest) {
                fputcsv($out, [
                    $guest->name,
                    $guest->phone,
                    $guest->email,
                    $guest->category,
                    $guest->quota,
                    $guest->rsvp_status,
                    $guest->check_in_status,
                    $guest->notes,
                    $guest->created_at?->format('Y-m-d H:i'),
                ]);
            }
            fclose($out);
        };

        return Response::stream($callback, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
