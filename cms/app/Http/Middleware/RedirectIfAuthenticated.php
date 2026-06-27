<?php

namespace App\Http\Middleware;

use App\Providers\RouteServiceProvider;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request):((\Illuminate\Http\Response|RedirectResponse))  $next
     */
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                // Guests have no "home" — let them view guest-only pages (the landing)
                // instead of bouncing to HOME. GuestGate keeps them on landing/client.
                if (Auth::guard($guard)->user()?->is_guest) {
                    return $next($request);
                }

                if ($request->expectsJson()) {
                    return response()->json();
                }

                return redirect(RouteServiceProvider::HOME);
            }
        }

        return $next($request);
    }
}
