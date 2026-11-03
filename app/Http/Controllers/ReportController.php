<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Organizer;
use App\Services\EntitlementService;
use App\Services\UsageService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(
        private EntitlementService $entitlements,
        private UsageService $usage
    ) {}

    private function organizer(): Organizer
    {
        $user = Auth::user();

        return Organizer::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $user->name.' Events', 'email' => $user->email, 'plan' => 'free']
        );
    }

    public function attendance(Event $event)
    {
        abort_unless($event->organizer_id === $this->organizer()->id, 404);

        $this->entitlements->assertFeature($event, 'attendance_reports');
        $entitlement = $this->entitlements->assertReadable($event);

        $usage = $this->usage->usage($event);

        $rsvpBreakdown = $event->guests()
            ->selectRaw('rsvp_status, COUNT(*) as total')->groupBy('rsvp_status')->pluck('total', 'rsvp_status');

        $checkInBreakdown = $event->guests()
            ->selectRaw('check_in_status, COUNT(*) as total')->groupBy('check_in_status')->pluck('total', 'check_in_status');

        $categoryStats = $event->guests()
            ->selectRaw('category, COUNT(*) as invitations, COALESCE(SUM(quota),0) as attendees')
            ->selectRaw("SUM(CASE WHEN check_in_status = 'checked_in' THEN 1 ELSE 0 END) as checked_in")
            ->groupBy('category')->orderByDesc('invitations')->get();

        $recentCheckIns = DB::table('check_ins')
            ->join('guests', 'guests.id', '=', 'check_ins.guest_id')
            ->where('guests.event_id', $event->id)
            ->orderByDesc('check_ins.checked_in_at')
            ->limit(20)
            ->get(['check_ins.id', 'guests.name as guest_name', 'check_ins.attendees', 'check_ins.checked_in_at']);

        $invitedAttendees = (int) $usage['attendees'];
        $attendanceRate = $invitedAttendees > 0
            ? min(100, round(($usage['checkin_attendees'] / $invitedAttendees) * 100, 1))
            : null; // null = belum ada tamu, tampilkan "N/A" di view

        return view('events.reports', compact(
            'event', 'entitlement', 'usage', 'rsvpBreakdown', 'checkInBreakdown',
            'categoryStats', 'recentCheckIns', 'attendanceRate'
        ));
    }
}
