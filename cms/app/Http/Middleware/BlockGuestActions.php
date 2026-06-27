<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guests (is_guest) may VIEW economy panels (wheel / daily tasks / marketplace /
 * auction / faucet / club) but never perform actions. Read methods (GET/HEAD) pass;
 * any write (POST/PUT/PATCH/DELETE) by a guest is rejected server-side, so the
 * restriction can't be bypassed from the client.
 *
 * The acting user is resolved from the session first, then the web_token (embed
 * panels are token-authenticated, not session-authenticated).
 */
class BlockGuestActions
{
    public function handle(Request $request, Closure $next): Response
    {
        // Viewing is always allowed.
        if ($request->isMethodSafe()) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user) {
            $token = $request->input('token') ?: $request->query('token');
            if ($token) {
                $user = User::where('web_token', $token)->first();
            }
        }

        if ($user && $user->is_guest) {
            return response()->json([
                'message' => 'Guests can look around, but connect your wallet to play.',
            ], 403);
        }

        return $next($request);
    }
}
