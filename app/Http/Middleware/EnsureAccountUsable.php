<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every signed-in page:
 *  - an account switched off or locked while signed in is signed out at once
 *  - an account with a password set by someone else must choose its own first (mock "Choose your password")
 */
class EnsureAccountUsable
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        if (! $user->is_active || $user->isLocked() || $user->clientInactive()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['username' => 'This account is switched off or locked. Ask your System Admin.']);
        }

        if ($user->must_change_password && ! $request->routeIs('password.change', 'password.change.store', 'logout')) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Choose your own password first.'], 403)
                : redirect()->route('password.change');
        }

        // Global Settings › Must use 2FA: set it up before anything else (My profile › Two-factor authentication)
        if ($user->mustSetUpTwoFactor() && ! $request->routeIs(
            'profile.edit', 'security.edit', 'password.confirm', 'password.confirm.store', 'password.confirmation',
            'two-factor.*', 'logout', 'password.change', 'password.change.store',
        )) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Your role must use two-factor authentication. Set it up first.'], 403)
                : redirect()->route('security.edit')->with('twofa_required', true);
        }

        // ... and once set up, it cannot be turned off
        if ($request->routeIs('two-factor.disable') && ! $user->mayDisableTwoFactor()) {
            abort(403, 'Your role must use two-factor authentication, so it cannot be turned off.');
        }

        return $next($request);
    }
}
