<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Organizer;
use App\Services\UsageService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(private UsageService $usage) {}

    private function organizer(): Organizer
    {
        $user = Auth::user();

        return Organizer::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $user->name.' Events', 'email' => $user->email, 'plan' => 'free']
        );
    }

    public function index()
    {
        $organizer = $this->organizer();
        $events = Event::where('organizer_id', $organizer->id)->with('entitlement')->get();
        $eventIds = $events->pluck('id');

        $stats = [
            'total_events' => $events->count(),
            'total_guests' => Guest::whereIn('event_id', $eventIds)->count(),
            'checked_in' => Guest::whereIn('event_id', $eventIds)->where('check_in_status', 'checked_in')->count(),
            'not_checked_in' => Guest::whereIn('event_id', $eventIds)->where('check_in_status', 'not_checked_in')->count(),
        ];

        $recentEvents = Event::where('organizer_id', $organizer->id)
            ->with('entitlement')
            ->withCount(['guests', 'guests as checked_in_count' => fn ($q) => $q->where('check_in_status', 'checked_in')])
            ->latest('starts_at')
            ->take(5)
            ->get();

        $usageBatch = $this->usage->remainingBatch($recentEvents);

        return view('dashboard', compact('stats', 'recentEvents', 'usageBatch'));
    }
}
