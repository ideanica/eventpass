<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show()
    {
        return view('profile.show', ['user' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email,'.$user->id,
            'language' => 'required|in:id,en',
        ];

        // Only validate password fields if user is filling them in
        if ($request->filled('password')) {
            $rules['current_password'] = ['required', function ($attribute, $value, $fail) use ($user) {
                if (! Hash::check($value, $user->password)) {
                    $fail(__('app.profile.current_password').' '.($this->locale() === 'id' ? 'tidak sesuai.' : 'is incorrect.'));
                }
            }];
            $rules['password'] = ['required', 'confirmed', Password::min(8)];
        }

        $data = $request->validate($rules);

        $user->name  = $data['name'];
        $user->email = $data['email'];

        if ($request->filled('password')) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        // Persist language preference in session
        session(['locale' => $data['language']]);
        app()->setLocale($data['language']);

        return redirect()->route('profile.show')
            ->with('success', __('app.profile.saved'));
    }

    public function switchLanguage(Request $request)
    {
        $lang = $request->validate(['lang' => 'required|in:id,en'])['lang'];
        session(['locale' => $lang]);

        return redirect()->back();
    }

    private function locale(): string
    {
        return session('locale', config('app.locale', 'id'));
    }
}
