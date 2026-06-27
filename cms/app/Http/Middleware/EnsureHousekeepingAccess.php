<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gate for the Housekeeping (Filament) panel.
 *
 * Housekeeping has NO login page of its own — it relies on the shared CMS web session (the
 * wallet login). This middleware runs on every Housekeeping request and lets through ONLY a
 * non-guest Administrator (rank 7) who has a wallet address. Everyone else — unauthenticated
 * visitors, guests, regular users, staff below admin, or admins without a wallet — is silently
 * redirected to the landing page (no login prompt, no hint the panel exists).
 *
 * This is the primary lock: Filament panels use their own middleware stack, so the global
 * GuestGate does not cover /housekeeping. canAccessPanel() on the User enforces the same rule
 * a second time as defense in depth.
 */
class EnsureHousekeepingAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user || ! $user->canAccessHousekeeping()) {
            return redirect()->route('welcome');
        }

        return $next($request);
    }
}
