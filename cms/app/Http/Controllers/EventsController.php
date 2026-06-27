<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class EventsController extends Controller
{
    /**
     * Daily & weekly in-game events where players win Solana. The prize pool is funded by a share
     * of Solana Club + clothing/badge purchases plus the $HOTEL token creator rewards, accumulated
     * on a single public prize wallet.
     */
    public function index(): View
    {
        // TODO: paste the prize-pool wallet address here once provided by the user.
        // While null, the page shows a friendly "address coming soon" note instead of a link.
        $prizeWallet = setting('events_prize_wallet') ?: null;

        return view('events', [
            'prizeWallet' => $prizeWallet,
        ]);
    }
}
