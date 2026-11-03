<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Organizer;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('plan')->orderBy('role')->orderBy('name')->get();
        $used = $this->guestsUsageByUser();
        $plans = Plan::orderBy('name')->get();

        return view('admin.users.index', compact('users', 'used', 'plans'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'required|in:user,admin',
            'plan_id' => 'nullable|exists:plans,id',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            // Admin tidak memakai plan; plan hanya untuk user biasa.
            'plan_id' => $data['role'] === 'admin' ? null : ($data['plan_id'] ?: null),
        ]);

        Organizer::firstOrCreate(
            ['user_id' => $user->id],
            ['name' => $user->name.' Events', 'email' => $user->email]
        );

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun '.$data['name'].' berhasil dibuat.')
            ->with('open_form', 'create');
    }

    public function update(Request $request, User $user)
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Akun admin adalah akun sistem — kredensialnya tidak dapat diubah dari halaman ini.');
        }

        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'password' => 'nullable|string|min:8',
            'plan_id' => 'nullable|exists:plans,id',
        ]);

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            'plan_id' => $data['plan_id'] ?: null,
        ]);
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun '.$user->name.' berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Akun admin adalah akun sistem — tidak dapat dihapus dari halaman ini.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'Akun '.$user->name.' berhasil dihapus.');
    }

    private function guestsUsageByUser(): array
    {
        $counts = Guest::query()
            ->join('events', 'events.id', '=', 'guests.event_id')
            ->groupBy('events.organizer_id')
            ->selectRaw('events.organizer_id, count(*) as c')
            ->pluck('c', 'organizer_id');

        $byUser = [];
        foreach (Organizer::all(['id', 'user_id']) as $org) {
            $byUser[$org->user_id] = (int) ($counts[$org->id] ?? 0);
        }

        return $byUser;
    }
}
