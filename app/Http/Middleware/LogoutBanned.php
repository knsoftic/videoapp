<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Signs out a user as soon as an admin suspends the account. */
class LogoutBanned
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->is_banned) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Account suspended.'], 401)
                : redirect()->route('login')->withErrors(['login' => 'This account has been suspended.']);
        }

        return $next($request);
    }
}
