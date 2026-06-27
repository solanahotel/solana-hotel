<?php

namespace App\Http\Controllers;

use App\Support\GuideContent;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function index(): View
    {
        return view('guide', [
            'categories' => GuideContent::categories(),
            'commands'   => GuideContent::commands(),
        ]);
    }
}
