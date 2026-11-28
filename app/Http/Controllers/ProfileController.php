<?php

namespace App\Http\Controllers;

use App\Models\User;

class ProfileController extends Controller
{
    public function show(string $username)
    {
        $user = User::where('username', $username)->firstOrFail();

        return view('profile', [
            'user' => $user,
            'videos' => $user->videos()->latest('id')->get(),
        ]);
    }

    public function me()
    {
        return redirect()->route('profile.show', auth()->user()->username);
    }
}
