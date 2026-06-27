<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hard lockdown for "Log in as guest" accounts (users.is_guest).
 *
 * A guest may ONLY reach the landing page and the in-client experience. Every other
 * CMS page (profile/me, leaderboards, settings, shop, housekeeping, anything) is
 * denied and the guest is redirected back to the landing. This runs in the global
 * `web` group, so it holds even if individual routes/controllers change later.
 *
 * The in-client economy panels (Daily Wheel / Daily Tasks / Marketplace) stay
 * VIEW-only: their GET embeds are allowed here, while every write is rejected by
 * BlockGuestActions. See memory "solana-hotel-landing" for the standing rule.
 */
class GuestGate
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->is_guest && ! $this->allowedForGuest($request)) {
            return redirect()->route('welcome');
        }

        return $next($request);
    }

    private function allowedForGuest(Request $request): bool
    {
        $path = $request->path(); // no leading slash; '/' is reported as ''

        // Landing page
        if ($path === '' || $path === '/') {
            return true;
        }

        // The game client launcher
        if ($path === 'game/nitro') {
            return true;
        }

        // In-client economy panels — VIEW only (writes blocked by BlockGuestActions)
        if (str_starts_with($path, 'embed/')) {
            return true;
        }

        // Connect-wallet flow on the landing (lets a guest upgrade to a real account)
        if (str_starts_with($path, 'wallet/')) {
            return true;
        }

        // Re-enter the client / leave
        if ($path === 'guest' || $path === 'logout') {
            return true;
        }

        return false;
    }
}
