<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ForceStaffTwoFactorMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Two-factor authentication settings have been removed, so staff can no longer be forced
        // to set it up. This middleware is now a no-op (kept so the 'force.staff.2fa' alias still
        // resolves on routes that reference it) and never redirects to the deleted 2FA route.
        return $next($request);
    }
}
