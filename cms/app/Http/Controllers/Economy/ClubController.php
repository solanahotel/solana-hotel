<?php

namespace App\Http\Controllers\Economy;

use App\Services\RconService;
use App\Services\SolanaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Solana Hotel Club (SC) — pay with real SOL.
 *
 * Security model (no private keys anywhere — we only RECEIVE and read on-chain):
 *  - USD prices are server-side; the client never sends a price.
 *  - Each purchase = an intent with a unique Solana Pay reference + locked SOL amount.
 *  - The grant happens only after the payment is verified finalized on-chain, transferring
 *    >= the required lamports to the treasury, referencing this intent, paid by the buyer.
 *  - tx signatures are deduped; intents are idempotent → no replay / no double-grant.
 *  - All RPC is server-side (Helius key never reaches the browser).
 */
class ClubController extends EmbedController
{
    private const SUBSCRIPTION_TYPE = 'HABBO_CLUB';

    /** Top-level payment page (popup). Phantom only injects into top-level pages, not iframes. */
    public function page(Request $request, SolanaService $solana): View
    {
        $user  = $this->tokenUser($request);
        $token = $request->query('token', '');

        return view('club', [
            'user'     => $user,                       // null => view shows "open from the game" notice
            'token'    => $token,
            'plans'    => config('solana.club.plans'),
            'treasury' => config('solana.club.treasury'),
            'solPrice' => $user ? $solana->getSolUsdPrice() : null,
        ]);
    }

    /** Create a payment intent for a plan. Returns public params for the client to build the tx. */
    public function intent(Request $request, SolanaService $solana): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);
        if (empty($user->wallet_address) || !$solana->isValidPubkey($user->wallet_address)) {
            return response()->json(['error' => 'Your account has no linked Solana wallet.'], 422);
        }

        $planKey = (string) $request->input('plan');
        $plans   = config('solana.club.plans');
        if (!isset($plans[$planKey])) {
            return response()->json(['error' => 'Invalid plan'], 422);
        }
        $plan = $plans[$planKey];

        $conv = $solana->usdToLamports((float) $plan['usd']);
        if ($conv === null) {
            return response()->json(['error' => 'Price feed unavailable, please try again shortly.'], 503);
        }

        $reference = $solana->newReference();
        $treasury  = config('solana.club.treasury');
        $ttl       = (int) config('solana.club.intent_ttl', 900);

        $id = DB::table('solana_club_intents')->insertGetId([
            'user_id'        => $user->id,
            'wallet_address' => $user->wallet_address,
            'plan'           => $planKey,
            'plan_months'    => $plan['months'],
            'plan_days'      => $plan['days'],
            'usd_cents'      => (int) round($plan['usd'] * 100),
            'sol_lamports'   => $conv['lamports'],
            'sol_price'      => $conv['price'],
            'reference'      => $reference,
            'treasury'       => $treasury,
            'status'         => 'pending',
            'expires_at'     => Carbon::now()->addSeconds($ttl),
            'created_at'     => Carbon::now(),
            'updated_at'     => Carbon::now(),
        ]);

        return response()->json([
            'intent_id'  => $id,
            'reference'  => $reference,
            'treasury'   => $treasury,
            'lamports'   => $conv['lamports'],
            'sol'        => round($conv['lamports'] / 1_000_000_000, 6),
            'usd'        => $plan['usd'],
            'months'     => $plan['months'],
            'sol_price'  => round($conv['price'], 2),
            'blockhash'  => $solana->getLatestBlockhash(),
            'expires_in' => $ttl,
        ]);
    }

    /** Fresh blockhash (non-sensitive) so the client never needs its own RPC. */
    public function blockhash(Request $request, SolanaService $solana): JsonResponse
    {
        if (!$this->tokenUser($request)) return response()->json(['error' => 'Unauthorized'], 403);
        $bh = $solana->getLatestBlockhash();
        return $bh ? response()->json(['blockhash' => $bh])
                   : response()->json(['error' => 'rpc unavailable'], 503);
    }

    /**
     * Verify the payment on-chain and grant SC if valid. Idempotent + safe to poll.
     * Returns: granted | pending | invalid | expired | error
     */
    public function verify(Request $request, SolanaService $solana, RconService $rcon): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);

        $intent = DB::table('solana_club_intents')
            ->where('id', (int) $request->input('intent_id'))
            ->where('user_id', $user->id)
            ->first();

        if (!$intent) return response()->json(['status' => 'error', 'message' => 'Intent not found'], 404);
        if ($intent->status === 'paid') {
            return response()->json(['status' => 'granted', 'months' => $intent->plan_months]);
        }

        $result = $solana->verifyClubPayment($intent);

        if ($result['status'] === 'pending') {
            // mark expired only if the window passed and nothing landed (UX cleanup; doesn't block a real payment)
            if (Carbon::parse($intent->expires_at)->isPast()) {
                DB::table('solana_club_intents')->where('id', $intent->id)
                    ->where('status', 'pending')->update(['status' => 'expired', 'updated_at' => Carbon::now()]);
                return response()->json(['status' => 'expired']);
            }
            return response()->json(['status' => 'pending']);
        }

        if ($result['status'] === 'invalid') {
            return response()->json(['status' => 'invalid', 'message' => $result['reason'] ?? 'invalid payment']);
        }

        // status === 'valid' → claim the intent atomically (dedup tx + one-time grant), then grant SC.
        // Returns true only when THIS request performed the grant (so we alert exactly once).
        $freshGrant = DB::transaction(function () use ($intent, $result, $rcon) {
            $locked = DB::table('solana_club_intents')->where('id', $intent->id)->lockForUpdate()->first();
            if ($locked->status === 'paid') {
                return false; // already granted by a concurrent/earlier request
            }
            // Unique tx_signature guards against the same tx ever being credited twice.
            $affected = DB::table('solana_club_intents')
                ->where('id', $intent->id)
                ->where('status', '!=', 'paid')
                ->update([
                    'status'       => 'paid',
                    'tx_signature' => $result['signature'],
                    'granted_at'   => Carbon::now(),
                    'updated_at'   => Carbon::now(),
                ]);
            if (!$affected) {
                return false;
            }

            // Grant SC. Prefer RCON (writes the subscription AND refreshes online clients live).
            // If RCON is unreachable, write the subscription directly to the DB so the user NEVER
            // pays without receiving SC — the emulator picks it up on the next login.
            $seconds = (int) $intent->plan_days * 86400;
            $rconOk  = false;
            try {
                $rconOk = $rcon->modifyUserSubscription((int) $intent->user_id, self::SUBSCRIPTION_TYPE, $seconds);
            } catch (\Throwable $e) {
                $rconOk = false;
            }
            if (!$rconOk) {
                $this->grantClubInDb((int) $intent->user_id, $seconds);
            }
            return true;
        });

        // In-client confirmation popup (once), now that SC is active.
        if ($freshGrant) {
            try { $rcon->alertUser($user, $this->confirmationMessage($intent)); } catch (\Throwable $e) {}
        }

        return response()->json([
            'status'    => 'granted',
            'months'    => $intent->plan_months,
            'signature' => $result['signature'],
        ]);
    }

    /** Builds the in-client confirmation popup text shown after a successful SC purchase. */
    public function confirmationMessage(object $intent): string
    {
        $months = (int) $intent->plan_months;
        $days   = (int) $intent->plan_days;
        $label  = $months === 1 ? '1 month' : "{$months} months";

        return "Solana Hotel Club activated!\n\n"
             . "Your Solana payment was confirmed on-chain.\n"
             . "{$label} ({$days} days) of SC has been added to your account.\n\n"
             . "Enjoy your member perks - thank you for supporting Solana Hotel!";
    }

    /**
     * Fallback grant when RCON is unreachable: write the subscription straight to the DB,
     * mirroring the emulator's own createSubscription (extend an active sub, else insert).
     * The emulator reflects it on the user's next login.
     */
    private function grantClubInDb(int $userId, int $seconds): void
    {
        $now = time();

        $active = DB::table('users_subscriptions')
            ->where('user_id', $userId)
            ->where('subscription_type', self::SUBSCRIPTION_TYPE)
            ->where('active', 1)
            ->whereRaw('(timestamp_start + duration) > ?', [$now])
            ->orderByDesc('id')
            ->first();

        if ($active) {
            DB::table('users_subscriptions')->where('id', $active->id)
                ->update(['duration' => $active->duration + $seconds]);
            $expiry = $active->timestamp_start + $active->duration + $seconds;
        } else {
            DB::table('users_subscriptions')->insert([
                'user_id'           => $userId,
                'subscription_type' => self::SUBSCRIPTION_TYPE,
                'timestamp_start'   => $now,
                'duration'          => $seconds,
                'active'            => 1,
            ]);
            $expiry = $now + $seconds;
        }

        DB::table('users_settings')->where('user_id', $userId)
            ->update(['club_expire_timestamp' => $expiry]);
    }
}
