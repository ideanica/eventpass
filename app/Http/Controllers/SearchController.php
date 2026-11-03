<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Organizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SearchController extends Controller
{
    private function organizer(): Organizer
    {
        $user = Auth::user();

        return Organizer::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $user->name.' Events', 'email' => $user->email, 'plan' => 'free']
        );
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $events = collect();
        $guests = collect();

        if ($q !== '') {
            $like = '%'.$q.'%';
            $organizerId = $this->organizer()->id;

            $events = Event::where('organizer_id', $organizerId)
                ->with('entitlement')
                ->where(function ($w) use ($like) {
                    $w->where('name', 'like', $like)
                        ->orWhere('category', 'like', $like)
                        ->orWhere('venue_name', 'like', $like);
                })
                ->orderByDesc('starts_at')
                ->limit(20)
                ->get();

            $guests = Guest::whereHas('event', fn ($e) => $e->where('organizer_id', $organizerId))
                ->where(function ($w) use ($like) {
                    $w->where('name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like)
                        ->orWhere('category', 'like', $like);
                })
                ->with('event')
                ->orderBy('name')
                ->limit(30)
                ->get();
        }

        return view('search.index', compact('q', 'events', 'guests'));
    }
}
