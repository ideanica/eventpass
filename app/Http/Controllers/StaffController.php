<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Organizer;
use App\Models\Staff;
use App\Services\EntitlementService;
use App\Services\UsageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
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

    private function assertOwner(Event $event): void
    {
        abort_unless($event->organizer_id === $this->organizer()->id, 404);
    }

    public function store(Request $request, Event $event)
    {
        $this->assertOwner($event);
        $this->entitlements->validateStaffCreation($event);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'role' => 'nullable|string|max:80',
        ]);

        DB::transaction(function () use ($event, $data) {
            $this->usage->lockEvent($event);
            // validateStaffCreate sudah dipanggil di validateStaffCreation() di atas.
            // Di sini hanya lock + insert agar row yang sudah terhitung tidak berubah
            // di antara validasi dan insert (race-condition safe).
            $this->usage->validateStaffCreate($event);

            Staff::invite(
                $data['name'],
                $data['email'],
                $data['role'] ?? 'Panitia',
                $event->id
            );
        });

        return redirect()->route('events.subscription', $event)
            ->with('success', 'Staf diundang! Bagikan link undangannya lewat WhatsApp/email — staf membuat akun sendiri lewat link itu.');
    }

    public function update(Request $request, Staff $staff)
    {
        $event = $staff->event;
        $this->assertOwner($event);
        $this->entitlements->assertFeature($event, 'staff_management');
        $this->entitlements->assertOperational($event);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'role' => 'nullable|string|max:80',
            'status' => 'required|in:invited,active,inactive',
        ]);

        $staff->update($data);

        return redirect()->route('events.subscription', $event)->with('success', 'Data staf berhasil diperbarui!');
    }

    public function destroy(Staff $staff)
    {
        $event = $staff->event;
        $this->assertOwner($event);
        $this->entitlements->assertFeature($event, 'staff_management');
        $this->entitlements->assertOperational($event);

        $staff->delete();

        return redirect()->route('events.subscription', $event)->with('success', 'Staf berhasil dihapus!');
    }
}
