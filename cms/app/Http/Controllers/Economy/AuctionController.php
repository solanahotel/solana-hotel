<?php

namespace App\Http\Controllers\Economy;

use App\Models\User;
use App\Services\AuctionService;
use App\Services\MarketplaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuctionController extends EmbedController
{
    public function embed(Request $request)
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403, 'Invalid token');

        $furniIconUrl = $this->resolveFurniIconUrl();

        return view('auction-embed', [
            'token'        => $request->query('token'),
            'furniIconUrl' => $furniIconUrl,
            'isAdmin'      => (int) $user->rank >= 6,
        ]);
    }

    public function inventory(Request $request, MarketplaceService $market): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403);
        return response()->json($market->inventoryGrouped($user));
    }

    public function listings(Request $request, AuctionService $auction): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403);

        return response()->json($auction->getListings(
            (int) ($request->query('page', 1)),
            $request->query('q') ?: null
        ));
    }

    public function list(Request $request, AuctionService $auction): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403);

        $result = $auction->createListing(
            $user,
            (int) $request->input('base_item_id'),
            (array) $request->input('item_ids', []),
            (int) $request->input('start_bid'),
            (int) $request->input('duration_hours', 24)
        );

        return response()->json($result, $result['status'] === 'ok' ? 200 : 422);
    }

    public function bid(Request $request, AuctionService $auction): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403);

        $result = $auction->placeBid(
            $user,
            (int) $request->input('auction_id'),
            (int) $request->input('amount'),
            $request->ip()
        );

        return response()->json($result, $result['status'] === 'ok' ? 200 : 422);
    }

    public function cancel(Request $request, AuctionService $auction): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403);

        $result = $auction->cancelListing($user, (int) $request->input('auction_id'));

        return response()->json($result, $result['status'] === 'ok' ? 200 : 422);
    }

    public function mine(Request $request, AuctionService $auction): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403);

        return response()->json($auction->mine($user));
    }

    /** Admin only (rank >= 6): cancel any active auction, return items, refund the bid. */
    public function adminCancel(Request $request, AuctionService $auction): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);
        if ((int) $user->rank < 6) return response()->json(['error' => 'Forbidden'], 403);

        $result = $auction->adminCancelListing((int) $request->input('auction_id'));

        return response()->json($result, $result['status'] === 'ok' ? 200 : 422);
    }

    // ── Helpers ───────────────────────────────────────────────────────────

    private function resolveFurniIconUrl(): string
    {
        try {
            $configPath = base_path('../nitro-docker/nitro/nitro-react/public/renderer-config.json');
            if (file_exists($configPath)) {
                $cfg    = json_decode(file_get_contents($configPath), true);
                $hofUrl = $cfg['hof.furni.url'] ?? '';
                if ($hofUrl) return rtrim($hofUrl, '/') . '/icons';
            }
        } catch (\Throwable) {}
        return rtrim(setting('hof_furni_url') ?: 'http://127.0.0.1:8081/dcr/hof_furni', '/') . '/icons';
    }
}
