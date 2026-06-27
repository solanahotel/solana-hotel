<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class GuestController extends Controller
{
    /**
     * "Log in as guest" — spins up a throwaway, zero-balance guest account and drops
     * the visitor straight into the client. The account is flagged is_guest so the
     * emulator locks it to spectator mode (welcome room only, no walk/trade/buy,
     * balances forced to 0). See HomeController/landing + emulator guest guard.
     */
    public function login(): RedirectResponse
    {
        // Already signed in? Don't clobber a real session — just go to the client.
        if (Auth::check()) {
            return redirect()->route('nitro-client');
        }

        $ip = request()->ip();

        $user = User::create([
            'username'        => $this->uniqueGuestName(),
            'mail'            => 'guest-'.Str::lower(Str::random(16)).'@guest.local',
            'password'        => Hash::make(Str::random(48)), // unused — guests can't log back in
            'is_guest'        => true,
            'rank'            => 1,
            'account_created' => time(),
            'last_login'      => time(),
            'motto'           => 'Just looking around',
            'look'            => setting('start_look') ?: 'hr-100-61.hd-180-1.ch-210-66.lg-270-110.sh-305-62',
            'credits'         => 0,
            'pixels'          => 0,
            'points'          => 0,
            'ip_register'     => $ip,
            'ip_current'      => $ip,
            'auth_ticket'     => '',
            // Spawn in the configured welcome room; the login flow auto-enters home_room.
            'home_room'       => (int) (setting('hotel_home_room') ?: 0),
        ]);

        Auth::login($user);

        return redirect()->route('nitro-client');
    }

    private function uniqueGuestName(): string
    {
        do {
            $name = 'Guest-'.Str::upper(Str::random(6));
        } while (User::where('username', $name)->exists());

        return $name;
    }
}
