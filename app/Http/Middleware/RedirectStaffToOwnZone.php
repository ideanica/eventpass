<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Zona organizer (dashboard, events, guests, staff, admin) — akun staff
 * diarahkan ke gerbang scanner-nya sendiri, bukan workspace organizer
 * (mencegah Organizer::firstOrCreate diam-diam membuatkan organizer row).
 */
class RedirectStaffToOwnZone
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role === 'staff') {
            return redirect()->route('staff.events.index');
        }

        return $next($request);
    }
}
