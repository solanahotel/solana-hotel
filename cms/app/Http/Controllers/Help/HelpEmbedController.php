<?php

namespace App\Http\Controllers\Help;

use App\Http\Controllers\Economy\EmbedController;
use App\Support\GuideContent;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Help & Support embed (in-client window). Phase 1: the Guide + Commands.
 * Token-authed like the other embeds so we know who is viewing (used by the
 * Support Center in later phases). The Guide is readable by anyone (incl. guests).
 *
 * Guide + commands content lives in App\Support\GuideContent, shared with the CMS
 * Guide page (GuideController) so the in-client Guide and the website Guide stay in sync.
 */
class HelpEmbedController extends EmbedController
{
    public function embed(Request $request): View
    {
        $user = $this->tokenUser($request);

        return view('help-embed', [
            'tab'        => ($request->query('tab') === 'support' || $request->query('staff') === '1') ? 'support' : 'guide',
            'isGuest'    => (bool) ($user->is_guest ?? false),
            'isStaff'    => (bool) ($user && $user->isSupportStaff()),
            'staffStart' => $request->query('staff') === '1',
            'token'      => $request->query('token', ''),
            'categories' => GuideContent::categories(),
            'commands'   => GuideContent::commands(),
        ]);
    }
}
