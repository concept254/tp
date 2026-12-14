<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json(['message' => 'Account deactivated.'], 403);
            }

            return redirect()->route('login')->withErrors(['email' => 'This account has been deactivated. Please contact your administrator.']);
        }

        // Presence: touch at most once a minute.
        if ($user && (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinute()))) {
            $user->forceFill(['last_seen_at' => now()])->saveQuietly();
        }

        // First login with a temporary password: go set a real one.
        if ($user && $user->must_change_password
            && ! $request->routeIs('profile.*', 'logout', 'pulse', 'profile.avatar')) {
            return redirect()->route('profile.edit')->with('error', 'Please choose a new password to continue.');
        }

        return $next($request);
    }
}
