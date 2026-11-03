<?php

namespace App\Http\Controllers;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class StaffPortalController extends Controller
{
    public function inviteForm(string $token)
    {
        $staff = Staff::where('invite_token', $token)->firstOrFail();

        if (in_array($staff->status, [Staff::STATUS_ACTIVE, Staff::STATUS_INACTIVE], true)) {
            return view('staff.invite', compact('staff'));
        }

        if ($user = Auth::user()) {
            if ($user->role === 'staff') {
                return view('staff.invite', compact('staff'));
            }

            abort(403, 'Akun ini bukan akun staff. Buka undangan ini dengan akun staff, atau daftar sebagai staff baru.');
        }

        return view('staff.invite', compact('staff'));
    }

    public function attach(string $token, Request $request)
    {
        $staff = Staff::where('invite_token', $token)->firstOrFail();
        $user = $request->user();

        abort_unless($user->role === 'staff', 403);
        abort_unless($staff->status === Staff::STATUS_INVITED, 403);

        $staff->join($user);

        return redirect()->route('staff.events.index')->with('success', 'Undangan diterima sebagai '.$user->name.'.');
    }

    public function register(string $token, Request $request)
    {
        $staff = Staff::where('invite_token', $token)->firstOrFail();
        abort_unless($staff->status === Staff::STATUS_INVITED, 403);

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if (User::where('email', $staff->email)->exists()) {
            return back()->withErrors(['email' => 'Email ini sudah punya akun event — buka undangan dengan akun staff lain atau hubungi panitia.']);
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $staff->email,
            'password' => Hash::make($data['password']),
            'role' => 'staff',
        ]);

        $staff->join($user);
        Auth::login($user);

        return redirect()->route('staff.events.index')->with('success', 'Akun staff aktif — silakan buka scanner event.');
    }

    public function events(Request $request)
    {
        $staffRows = Staff::with('event.entitlement')
            ->where('user_id', $request->user()->id)
            ->where('status', Staff::STATUS_ACTIVE)
            ->whereHas('event')
            ->orderBy('id')
            ->get();

        return view('staff.events', ['staffRows' => $staffRows]);
    }
}
