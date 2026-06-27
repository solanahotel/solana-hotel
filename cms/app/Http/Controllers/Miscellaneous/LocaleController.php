<?php

namespace App\Http\Controllers\Miscellaneous;

use App\Http\Controllers\Controller;
use App\Models\Miscellaneous\WebsiteLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class LocaleController extends Controller
{
    public function __invoke(string $locale): RedirectResponse
    {
        // Solana Hotel: language switching is disabled — the site is always English.
        // This endpoint is a no-op; LocalizationMiddleware forces 'en' regardless.
        Session::put('locale', 'en');
        App::setLocale('en');

        return redirect()->back();
    }
}
