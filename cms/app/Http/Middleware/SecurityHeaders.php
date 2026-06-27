<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds baseline security response headers.
 *
 * Referrer-Policy is the important one here: the in-client embed panels carry the per-user
 * web_token in the URL (?token=/?web=). Without this, that URL (and the token) can leak to
 * third-party hosts (asset CDNs, the Solana RPC) via the Referer header. "strict-origin-when-
 * cross-origin" sends only the bare origin cross-origin, never the path/query — so the token
 * never leaves in a Referer. (We deliberately do NOT set X-Frame-Options: the CMS is iframed
 * by the Nitro client, so framing must stay allowed.)
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin', false);
        $response->headers->set('X-Content-Type-Options', 'nosniff', false);

        return $response;
    }
}
