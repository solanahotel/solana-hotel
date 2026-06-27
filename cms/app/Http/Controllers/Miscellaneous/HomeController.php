<?php

namespace App\Http\Controllers\Miscellaneous;

use App\Http\Controllers\Controller;
use App\Models\Articles\WebsiteArticle;
use App\Models\Miscellaneous\CameraWeb;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Request $request): View
    {
        $data = [
            'articles' => WebsiteArticle::latest('id')
                ->take(4)
                ->has('user')
                ->with('user:id,username,look')
                ->get(),
            'photos' => CameraWeb::latest('id')
                ->take(4)
                ->where('visible', true)
                ->with('user:id,username,look')
                ->get(),
        ];

        // --- Reversible landing toggle (see landing hand-off) ---
        // Preview anytime with ?landing=new | ?landing=clean | ?landing=old (no DB change).
        // Make one the default via website_settings key `landing_v2`:
        //   '1' = new (detailed)  ·  '2'/'clean' = clean (minimal)  ·  anything else = original
        $view = $this->landingView($request);

        if ($view === 'index') {
            return view('index', $data);
        }

        // Live "lobby" cast for the hero variants — real residents only (never guests).
        $online = User::where('online', true)->where('is_guest', false)
            ->whereNotNull('look')->where('look', '!=', '')
            ->take(10)->get(['id', 'username', 'look']);

        if ($online->isEmpty()) {
            $online = User::where('is_guest', false)
                ->whereNotNull('look')->where('look', '!=', '')
                ->latest('id')->take(8)->get(['id', 'username', 'look']);
        }

        $data['onlineCount'] = User::where('online', true)->where('is_guest', false)->count();
        $data['lobbyAvatars'] = $online;

        return view($view, $data);
    }

    private function landingView(Request $request): string
    {
        $map = ['new' => 'index-new', 'clean' => 'index-clean', 'old' => 'index'];

        $override = $request->query('landing');
        if (is_string($override) && isset($map[$override])) {
            return $map[$override];
        }

        return match ((string) setting('landing_v2', '0')) {
            '1'          => 'index-new',
            '2', 'clean' => 'index-clean',
            default      => 'index',
        };
    }
}
