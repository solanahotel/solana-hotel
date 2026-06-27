<?php

namespace App\Http\Controllers\Economy;

use App\Services\EconomyService;
use App\Services\RconService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Server-authoritative slot machine (the room_gh15_cab1 arcade cabinet).
 * The client never decides the reels or the payout — it only animates to the
 * result this controller returns. House-favoured ~85% RTP (a credit sink).
 */
class SlotsController extends EmbedController
{
    /** Chrome-less view for the in-client iframe window (token-authed). */
    public function embed(Request $request)
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403, 'Invalid token');

        return view('slot-embed', [
            'token'   => $request->query('token'),
            'bets'    => config('economy.slots.bets'),
            'symbols' => config('economy.slots.symbols'),
            'credits' => (int) $user->credits,
        ]);
    }

    /** The authoritative spin: deduct bet, RNG reels server-side, pay out. */
    public function spin(Request $request, EconomyService $economy): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) {
            return response()->json(['message' => 'Invalid token'], 403);
        }

        $bets = config('economy.slots.bets');
        $bet  = (int) $request->input('bet');
        if (!in_array($bet, $bets, true)) {
            return response()->json(['message' => 'Invalid bet.'], 422);
        }

        $symbols = array_values(config('economy.slots.symbols'));
        $ip      = $request->ip();
        $before  = (int) $user->credits;

        // 1) Atomically take the bet (overspend-guarded at the DB level), same pattern as
        //    MarketplaceService::buyListing. If the user can't cover the bet, no spin happens.
        try {
            DB::transaction(function () use ($user, $bet, $ip) {
                $deducted = DB::table('users')
                    ->where('id', $user->id)
                    ->where('credits', '>=', $bet)
                    ->decrement('credits', $bet);

                if (!$deducted) {
                    throw new \RuntimeException('insufficient');
                }

                DB::table('economy_credit_log')->insert([
                    'user_id'    => $user->id,
                    'direction'  => 'burn',
                    'amount'     => $bet,
                    'source'     => 'slots_bet',
                    'faucet'     => null,
                    'ip'         => $ip,
                    'created_at' => now(),
                ]);
            });
        } catch (\RuntimeException $e) {
            return response()->json(['message' => 'Not enough credits for that bet.'], 422);
        }

        // Sync the deduction to the player's live client (DB already decremented).
        try { (new RconService())->takeCredits($user, $bet); } catch (\Throwable) {}

        // 2) Server-side RNG: three independent weighted reels.
        $reels = [$this->spinReel($symbols), $this->spinReel($symbols), $this->spinReel($symbols)];

        // 3) Evaluate the single payline.
        $win = $this->evaluate($reels, $symbols, $bet);

        // 4) Pay winnings (RCON givecredits + mint log).
        if ($win > 0) {
            $economy->grantCredits($user, $win, 'slots_win', $ip);
        }

        DB::table('economy_slot_spins')->insert([
            'user_id'    => $user->id,
            'bet'        => $bet,
            'win'        => $win,
            'reels'      => implode(',', array_map(fn ($i) => $symbols[$i]['key'], $reels)),
            'ip'         => $ip,
            'created_at' => now(),
        ]);

        // 5) Jackpot announcement: a "Slotmachine" bot shouts to the WHOLE room the winner is in.
        //    3x Throne (60x) = mini jackpot, 3x Trophy (300x) = jackpot.
        $this->announceJackpot($user, $reels, $symbols, $win);

        return response()->json([
            'reels'   => $reels,                              // symbol indices
            'win'     => $win,
            // Deterministic post-spin balance (avoids online emulator-persist lag on a DB re-read).
            'balance' => max(0, $before - $bet + $win),
        ]);
    }

    /**
     * Broadcast a room-wide "Slotmachine" bot shout when a player lands one of the two jackpots:
     *   - 3x Throne (60x)  -> "<user> hit the mini jackpot and won <credits> credits!"
     *   - 3x Trophy (300x) -> "<user> hit the jackpot and won <credits> credits!"
     * Only fires on a 3-of-a-kind of those two symbols; everything else is silent.
     * Best-effort: a failed RCON call must never break the spin response.
     */
    private function announceJackpot($user, array $reels, array $symbols, int $win): void
    {
        [$a, $b, $c] = $reels;
        if ($a !== $b || $b !== $c) {
            return; // not a 3-of-a-kind
        }

        $key = $symbols[$a]['key'] ?? null;

        if ($key === 'throne') {
            $message = "{$user->username} hit the mini jackpot and won {$win} credits!";
        } elseif ($key === 'trophy') {
            $message = "{$user->username} hit the jackpot and won {$win} credits!";
        } else {
            return; // other 3-of-a-kinds don't announce
        }

        try {
            (new RconService())->slotAnnounce((int) $user->id, 'Slotmachine', $message);
        } catch (\Throwable) {
            // ignore — announcement is non-critical
        }
    }

    /** Weighted pick of one symbol index using cryptographically-strong randomness. */
    private function spinReel(array $symbols): int
    {
        $total = array_sum(array_map(fn ($s) => (int) $s['weight'], $symbols));
        $roll  = random_int(1, $total);
        $acc   = 0;
        foreach ($symbols as $i => $s) {
            $acc += (int) $s['weight'];
            if ($roll <= $acc) {
                return $i;
            }
        }
        return count($symbols) - 1;
    }

    /** Payout in credits for the 3 reel symbols: 3-of-a-kind, else exactly-two, else 0. */
    private function evaluate(array $reels, array $symbols, int $bet): int
    {
        [$a, $b, $c] = $reels;

        if ($a === $b && $b === $c) {
            return (int) floor($bet * (float) $symbols[$a]['three']);
        }

        // Exactly one pair can exist on a 3-symbol line.
        $pair = ($a === $b || $a === $c) ? $a : (($b === $c) ? $b : null);
        if ($pair !== null) {
            return (int) floor($bet * (float) $symbols[$pair]['two']);
        }

        return 0;
    }
}
