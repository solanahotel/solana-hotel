<?php

namespace App\Http\Controllers\Economy;

use App\Models\User;
use App\Services\EconomyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class FaucetController extends EmbedController
{
    // ── Active-time heartbeat ─────────────────────────────────────────────
    // Nitro fires this every 30 min when genuine activity (mouse/keyboard) is detected.

    public function heartbeat(Request $request, EconomyService $economy): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403);

        $granted = $economy->grantFaucet($user, 'active_time', null, $request->ip());

        return response()->json([
            'granted' => $granted,
            'message' => $granted > 0 ? "+{$granted} Credits (active time)" : 'Daily active-time cap reached.',
        ]);
    }

    // ── Room visit ────────────────────────────────────────────────────────
    // Nitro fires this on room entry with the room_id.
    // Grants visit_rooms credits to the visitor. (The owner-side "room_visitors"
    // passive reward — credits for visitors in your room — was removed by request.)

    public function roomVisit(Request $request, EconomyService $economy): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403);

        $roomId = (int) $request->input('room_id');
        if ($roomId <= 0) return response()->json(['ok' => false]);

        $today = Carbon::now()->toDateString();

        // Look up room owner
        $room = DB::table('rooms')->where('id', $roomId)->first(['owner_id', 'owner_name']);
        if (!$room) return response()->json(['ok' => false]);

        $ownerId  = (int) $room->owner_id;
        $isOwnRoom = ($ownerId === $user->id);

        // ── Grant visit_rooms to visitor (if new unique room today) ───────
        $alreadyVisited = DB::table('economy_room_visits')
            ->where('user_id', $user->id)
            ->where('room_id', $roomId)
            ->where('visit_date', $today)
            ->exists();

        if (!$alreadyVisited) {
            DB::table('economy_room_visits')->insert([
                'user_id'    => $user->id,
                'room_id'    => $roomId,
                'visit_date' => $today,
                'created_at' => now(),
            ]);

            if (!$isOwnRoom) {
                $economy->grantFaucet($user, 'visit_rooms', null, $request->ip());
            }
        }

        return response()->json(['ok' => true]);
    }

    // ── Wallet balance ─────────────────────────────────────────────────────
    // Returns the SOL and $HOTEL balances for the user's connected wallet.
    // $HOTEL returns 0 until the token mint is configured.

    public function walletBalance(Request $request): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403);

        $walletAddress = DB::table('users')->where('id', $user->id)->value('wallet_address');

        if (!$walletAddress) {
            return response()->json(['sol' => 0, 'hotel' => 0]);
        }

        $sol   = $this->fetchSolBalance($walletAddress);
        $hotel = 0; // $HOTEL mint not yet created

        return response()->json(['sol' => $sol, 'hotel' => $hotel]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function fetchSolBalance(string $wallet): float
    {
        try {
            $rpc = config('services.solana.rpc_url', 'https://api.mainnet-beta.solana.com');
            $response = \Illuminate\Support\Facades\Http::timeout(4)->post($rpc, [
                'jsonrpc' => '2.0',
                'id'      => 1,
                'method'  => 'getBalance',
                'params'  => [$wallet],
            ]);
            $lamports = $response->json('result.value', 0);
            return round($lamports / 1_000_000_000, 4); // lamports → SOL
        } catch (\Throwable) {
            return 0;
        }
    }
}
