<?php

namespace App\Http\Middleware;

use App\Models\Miscellaneous\WebsiteLanguage;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class LocalizationMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // Solana Hotel: the site is locked to English. Language switching is disabled,
        // so always force 'en' regardless of session, geo (CF country) or Accept-Language.
        App::setLocale('en');
        Session::put('locale', 'en');

        return $next($request);
    }
}
