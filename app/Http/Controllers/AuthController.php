<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        if (setting('registration_open') === '0') {
            return back()->withErrors(['email' => 'New sign-ups are closed right now.'])->withInput();
        }

        $request->merge(['username' => strtolower(ltrim((string) $request->input('username'), '@'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'username' => ['required', 'alpha_dash:ascii', 'min:3', 'max:30', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], [
            'username.alpha_dash' => 'Username can only have letters, numbers, - and _.',
        ]);

        $user = User::create($data);

        Auth::login($user, true);
        $request->session()->regenerate();

        return redirect()->route('home')->with('toast', 'Welcome, '.$user->name.'! Your account is ready.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($request->input('login'));
        $field = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $value = $field === 'username' ? strtolower(ltrim($login, '@')) : $login;

        if (! Auth::attempt([$field => $value, 'password' => $request->input('password')], $request->boolean('remember'))) {
            return back()
                ->withErrors(['login' => 'Wrong email/username or password.'])
                ->onlyInput('login');
        }

        if (Auth::user()->is_banned) {
            Auth::logout();

            return back()->withErrors(['login' => 'This account has been suspended.'])->onlyInput('login');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('home'))->with('toast', 'Logged in successfully.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('toast', 'You have been logged out.');
    }
}
