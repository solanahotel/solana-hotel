<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class LandingLayout extends Component
{
    /**
     * Full-width landing shell. Reuses the existing nav + footer; the original
     * AppLayout / index are left untouched.
     *
     * Usage: <x-landing-layout> (with nav) or <x-landing-layout :header="false"> (bare).
     */
    public function __construct(public bool $header = true, public bool $footer = true)
    {
    }

    public function render(): View
    {
        return view('layouts.landing');
    }
}
