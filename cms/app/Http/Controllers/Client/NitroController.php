<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\SolanaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class NitroController extends Controller
{
    public function __invoke(SolanaService $solana): View
    {
        $user = Auth::user();

        // Reuse the existing token so iframe panels (quests, wheel) keep working after
        // the user revisits /game/nitro without breaking already-open embed tabs.
        // Guests DO get a token so they can VIEW the economy panels; the
        // BlockGuestActions middleware blocks every guest write (spin/claim/buy/...).
        $webToken = $user->web_token ?: Str::random(64);

        $user->update([
            'ip_current' => request()->ip(),
            'web_token'  => $webToken,
        ]);

        // Freshen the SOL/$HOTEL snapshot in users_currency so the emulator sends
        // the current on-chain balance as soon as the client connects.
        // Guests are view-only with hard-zero balances — never sync a wallet for them.
        if (! $user->is_guest) {
            $solana->syncBalancesToCurrency($user);
        }

        // First time entering the client? Auto-open the Help & Support guide once.
        // Guests don't get the first-login guide (they're just looking around).
        $firstHelp = (! $user->is_guest) && ! $user->seen_guide;
        if ($firstHelp) {
            $user->update(['seen_guide' => 1]);
        }

        return view('client.nitro', [
            'sso'       => $user->ssoTicket(),
            'webToken'  => $webToken,
            'firstHelp' => $firstHelp,
        ]);
    }
}
