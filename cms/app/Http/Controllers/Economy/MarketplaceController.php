<?php

namespace App\Http\Controllers\Economy;

use App\Models\User;
use App\Services\MarketplaceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarketplaceController extends EmbedController
{

    // ── Embed view ─────────────────────────────────────────────────────

    public function embed(Request $request)
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403, 'Invalid token');

        // Derive furni icon base URL from the Nitro renderer config (single source of truth).
        // Falls back to the website_settings value if the file isn't readable.
        $furniIconUrl = $this->resolveFurniIconUrl();

        return view('marketplace-embed', [
            'token'        => $request->query('token'),
            'furniIconUrl' => $furniIconUrl,
            'isAdmin'      => (int) $user->rank >= 6,
            'wallet'       => $user->wallet_address ?? '',
        ]);
    }

    private function resolveFurniIconUrl(): string
    {
        try {
            $configPath = base_path('../nitro-docker/nitro/nitro-react/public/renderer-config.json');
            if (file_exists($configPath)) {
                $cfg = json_decode(file_get_contents($configPath), true);
                $hofUrl = $cfg['hof.furni.url'] ?? '';
                if ($hofUrl) return rtrim($hofUrl, '/') . '/icons';
            }
        } catch (\Throwable) {}

        // Fallback: use the stored setting path with asset server on port 8081
        return rtrim(setting('hof_furni_url') ?: 'http://127.0.0.1:8081/dcr/hof_furni', '/') . '/icons';
    }

    // ── JSON API (all token-authed) ────────────────────────────────────

    public function inventory(Request $request, MarketplaceService $svc): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);

        return response()->json($svc->inventoryGrouped($user));
    }

    public function listings(Request $request, MarketplaceService $svc): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);

        $currency = in_array($request->query('currency'), ['credits', 'hotel'])
            ? $request->query('currency')
            : 'credits';
        $page   = max(1, (int) $request->query('page', 1));
        $search = $request->query('search') ?: null;

        // Items-tab subcategory: items | clothing | effects (null = all). Only meaningful for the
        // credits (Items) market; the Credits ($HOTEL) market is credit-furni only and ignores it.
        $category = in_array($request->query('category'), ['items', 'clothing', 'effects'], true)
            ? $request->query('category')
            : null;

        return response()->json($svc->getListings($currency, $page, $search, $category));
    }

    public function list(Request $request, MarketplaceService $svc): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);

        $validated = $request->validate([
            'base_item_id' => 'required|integer|min:1',
            'item_ids'     => 'required|array|min:1|max:100',
            'item_ids.*'   => 'integer|min:1',
            'currency'     => 'required|in:credits,hotel',
            'price'        => 'nullable|integer|min:0',
            'hotel_price'  => 'nullable|numeric|min:0',
        ]);

        $result = $svc->createListing(
            $user,
            (int) $validated['base_item_id'],
            $validated['item_ids'],
            $validated['currency'],
            (int) ($validated['price'] ?? 0),
            (float) ($validated['hotel_price'] ?? 0),
        );

        return response()->json($result, $result['status'] === 'ok' ? 200 : 422);
    }

    public function buy(Request $request, MarketplaceService $svc): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);

        $listingId = (int) $request->input('listing_id');
        $result    = $svc->buyListing($user, $listingId, $request->ip());

        return response()->json($result, $result['status'] === 'ok' ? 200 : 422);
    }

    /** Start an on-chain $HOTEL purchase: reserve the listing + return payment details for Phantom. */
    public function hotelIntent(Request $request, MarketplaceService $svc): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);

        $result = $svc->createHotelIntent($user, (int) $request->input('listing_id'));

        return response()->json($result, ($result['status'] ?? '') === 'ok' ? 200 : 422);
    }

    /** Validate the on-chain $HOTEL payment and, if valid, deliver the item + notify both parties. */
    public function hotelConfirm(Request $request, MarketplaceService $svc): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);

        $result = $svc->confirmHotelPurchase(
            $user,
            (int) $request->input('intent_id'),
            (string) $request->input('signature'),
            $request->ip()
        );

        $code = in_array($result['status'] ?? '', ['granted', 'pending'], true) ? 200 : 422;
        return response()->json($result, $code);
    }

    public function cancel(Request $request, MarketplaceService $svc): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);

        $listingId = (int) $request->input('listing_id');
        $result    = $svc->cancelListing($user, $listingId);

        return response()->json($result, $result['status'] === 'ok' ? 200 : 422);
    }

    /** Admin only (rank >= 6): cancel any active listing and return the item(s) to the seller. */
    public function adminCancel(Request $request, MarketplaceService $svc): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);
        if ((int) $user->rank < 6) return response()->json(['error' => 'Forbidden'], 403);

        $result = $svc->adminCancelListing((int) $request->input('listing_id'));

        return response()->json($result, $result['status'] === 'ok' ? 200 : 422);
    }

    public function myListings(Request $request, MarketplaceService $svc): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);

        return response()->json($svc->myListings($user));
    }
}
