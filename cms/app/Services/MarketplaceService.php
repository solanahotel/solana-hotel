<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MarketplaceService
{
    private const LISTING_CAP = 20;
    private const FEE_RATE    = 0.05;

    public function isCreditFurni(int $baseItemId): bool
    {
        return (bool) DB::table('items_base')->where('id', $baseItemId)->value('is_credit_furni');
    }

    // Interaction types that are functional/paired furniture and must never be listed.
    private const NON_LISTABLE_INTERACTIONS = ['teleport', 'teleporttile'];

    /**
     * True only for placeable furniture (floor 's' / wall 'i'). Everything else — bot/badge/effect
     * base types and any non-furniture entity — is rejected from the marketplace and auction.
     * Teleports are excluded too: they are paired/functional items that shouldn't be traded.
     */
    public function isTradeableFurni(int $baseItemId): bool
    {
        $b = DB::table('items_base')->where('id', $baseItemId)->first(['type', 'interaction_type']);
        if (!$b) return false;
        if (!in_array($b->type, ['s', 'i'], true)) return false;
        if (in_array(strtolower((string) $b->interaction_type), self::NON_LISTABLE_INTERACTIONS, true)) return false;
        return true;
    }

    /**
     * Return the user's inventory grouped by base item type with quantity counts.
     * Only items sitting in inventory (room_id = 0, user_id = this user).
     */
    public function inventoryGrouped(User $user): array
    {
        $rows = DB::select(
            "SELECT ib.id AS base_item_id, ib.item_name, ib.public_name, ib.is_credit_furni,
                    COUNT(i.id) AS quantity, GROUP_CONCAT(i.id ORDER BY i.id) AS instance_ids
             FROM items i
             JOIN items_base ib ON ib.id = i.item_id
             WHERE i.user_id = ? AND i.room_id = 0
               AND ib.interaction_type NOT IN ('teleport','teleporttile')
             GROUP BY ib.id, ib.item_name, ib.public_name, ib.is_credit_furni
             ORDER BY quantity DESC",
            [$user->id]
        );

        return array_map(fn ($r) => [
            'base_item_id'   => (int) $r->base_item_id,
            'item_name'      => $r->item_name,
            'public_name'    => $r->public_name,
            'is_credit_furni'=> (bool) $r->is_credit_furni,
            'quantity'       => (int) $r->quantity,
            'instance_ids'   => array_map('intval', explode(',', $r->instance_ids)),
        ], $rows);
    }

    /**
     * Create a listing — escrows every selected item via RCON (user_id = -1) then inserts the row.
     */
    public function createListing(User $user, int $baseItemId, array $rawItemIds, string $currency, int $price, float $hotelPrice = 0): array
    {
        $itemIds = array_values(array_unique(array_map('intval', $rawItemIds)));
        if (empty($itemIds)) {
            return ['status' => 'error', 'message' => 'No items selected.'];
        }

        // Only real furniture (floor 's' / wall 'i') is tradeable here. Pets and bots live in
        // their own tables (never in `items`) and so can never reach this point, but reject any
        // non-furniture base item defensively so they can never be listed.
        if (!$this->isTradeableFurni($baseItemId)) {
            return ['status' => 'error', 'message' => 'Only furniture can be listed. Pets and bots cannot be sold here.'];
        }

        $isCreditFurni = $this->isCreditFurni($baseItemId);
        if ($currency === 'credits' && $isCreditFurni) {
            return ['status' => 'error', 'message' => 'Credit furni must be listed in the Credits ($HOTEL) market.'];
        }
        if ($currency === 'hotel' && !$isCreditFurni) {
            return ['status' => 'error', 'message' => 'Regular furni must be listed in the Items (credits) market.'];
        }
        if ($currency === 'credits' && $price < 1) {
            return ['status' => 'error', 'message' => 'Price must be at least 1 credit.'];
        }
        if ($currency === 'hotel' && $hotelPrice <= 0) {
            return ['status' => 'error', 'message' => '$HOTEL price must be greater than 0.'];
        }

        // Verify all supplied instance ids belong to this user, this base item, and are in inventory.
        $valid = DB::table('items')
            ->where('user_id', $user->id)
            ->where('item_id', $baseItemId)
            ->where('room_id', 0)
            ->whereIn('id', $itemIds)
            ->count();
        if ($valid !== count($itemIds)) {
            return ['status' => 'error', 'message' => 'Some selected items are not in your inventory.'];
        }

        // Dupe guard: never let an item instance sit in two active listings at once (item market or auction).
        foreach ($itemIds as $iid) {
            $alreadyListed = DB::table('marketplace_listings')->where('status', 'active')
                    ->whereRaw('JSON_CONTAINS(item_ids, ?)', [(string) $iid])->exists()
                || DB::table('auction_listings')->where('status', 'active')
                    ->whereRaw('JSON_CONTAINS(item_ids, ?)', [(string) $iid])->exists();
            if ($alreadyListed) {
                return ['status' => 'error', 'message' => 'One or more of these items is already listed.'];
            }
        }

        $activeCount = DB::table('marketplace_listings')
            ->where('seller_id', $user->id)
            ->where('status', 'active')
            ->count();
        if ($activeCount >= self::LISTING_CAP) {
            return ['status' => 'error', 'message' => 'You have reached the ' . self::LISTING_CAP . ' active listing limit.'];
        }

        // Connectivity check (cheap single connection).
        if (!(new RconService())->isConnected()) {
            return ['status' => 'error', 'message' => 'Marketplace is temporarily unavailable. Try again shortly.'];
        }

        // Escrow each item (user_id → -1). New RconService per call: the RCON server closes
        // the TCP channel after each message, so a single connection can only serve one command.
        foreach ($itemIds as $id) {
            (new RconService())->transferItem($id, -1);
        }

        DB::table('marketplace_listings')->insert([
            'seller_id'    => $user->id,
            'base_item_id' => $baseItemId,
            'item_ids'     => json_encode($itemIds),
            'quantity'     => count($itemIds),
            'currency'     => $currency,
            'price'        => $price,
            'hotel_price'  => $hotelPrice,
            'status'       => 'active',
            'seller_ip'    => request()->ip(),
            'created_at'   => now(),
        ]);

        MarketplaceLogger::log('list', 'item_market', [
            'seller_id'    => $user->id,
            'base_item_id' => $baseItemId,
            'credit_amount'=> $price,
            'seller_ip'    => request()->ip(),
            'status'       => 'active',
            'completed_at' => null,
        ]);

        return ['status' => 'ok', 'message' => 'Listing created. Items are now in escrow.'];
    }

    /**
     * Browse active listings for a currency, cheapest first, paginated.
     */
    public function getListings(string $currency, int $page = 1, ?string $search = null, ?string $category = null): array
    {
        $perPage = 20;

        $q = DB::table('marketplace_listings as ml')
            ->join('items_base as ib', 'ib.id', '=', 'ml.base_item_id')
            ->join('users as u', 'u.id', '=', 'ml.seller_id')
            ->where('ml.status', 'active')
            ->where('ml.currency', $currency);

        // Items-tab subcategory. Buckets match the in-client inventory split (classname prefix):
        // effects = fxbox*, clothing = clothing*, items = everything else.
        if ($category === 'effects') {
            $q->where('ib.item_name', 'like', 'fxbox%');
        } elseif ($category === 'clothing') {
            $q->where('ib.item_name', 'like', 'clothing%');
        } elseif ($category === 'items') {
            $q->where('ib.item_name', 'not like', 'fxbox%')
              ->where('ib.item_name', 'not like', 'clothing%');
        }

        if ($search) {
            $safe = str_replace(['%', '_'], ['\%', '\_'], $search);
            $q->where(function ($q2) use ($safe) {
                $q2->where('ib.public_name', 'like', "%{$safe}%")
                   ->orWhere('ib.item_name', 'like', "%{$safe}%");
            });
        }

        $total   = (clone $q)->count();
        $sortCol = $currency === 'hotel' ? 'ml.hotel_price' : 'ml.price';

        $rows = $q->selectRaw('ml.id, ml.base_item_id, ml.quantity, ml.price, ml.hotel_price, ml.created_at,
                               ib.item_name, ib.public_name, u.username as seller_name')
            ->orderBy($sortCol)
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        return [
            'listings' => $rows->map(fn ($r) => [
                'id'          => (int) $r->id,
                'base_item_id'=> (int) $r->base_item_id,
                'item_name'   => $r->item_name,
                'public_name' => $r->public_name,
                'quantity'    => (int) $r->quantity,
                'price'       => (int) $r->price,
                'hotel_price' => (float) $r->hotel_price,
                'seller'      => $r->seller_name,
                'created_at'  => $r->created_at,
            ])->all(),
            'total' => $total,
            'page'  => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    /**
     * Buy an active listing: deduct buyer credits, mark sold, deliver items, pay seller 95%.
     * Uses a DB transaction with a row lock to prevent double-buys.
     */
    public function buyListing(User $buyer, int $listingId, string $ip): array
    {
        $context = null;

        try {
            DB::transaction(function () use ($buyer, $listingId, $ip, &$context) {
                $listing = DB::table('marketplace_listings')
                    ->where('id', $listingId)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if (!$listing) {
                    throw new \RuntimeException('not_found');
                }
                if ((int) $listing->seller_id === $buyer->id) {
                    throw new \RuntimeException('own_listing');
                }
                if ($listing->currency === 'hotel') {
                    throw new \RuntimeException('hotel_pending');
                }

                $price     = (int) $listing->price;
                $fee       = (int) ceil($price * self::FEE_RATE);
                $sellerGets = $price - $fee;

                // Atomically deduct from buyer (WHERE credits >= price guards against overspend at DB level).
                $deducted = DB::table('users')
                    ->where('id', $buyer->id)
                    ->where('credits', '>=', $price)
                    ->decrement('credits', $price);

                if (!$deducted) {
                    throw new \RuntimeException('insufficient');
                }

                DB::table('economy_credit_log')->insert([
                    'user_id'    => $buyer->id,
                    'direction'  => 'burn',
                    'amount'     => $price,
                    'source'     => 'marketplace_buy',
                    'faucet'     => null,
                    'ip'         => $ip,
                    'created_at' => now(),
                ]);

                DB::table('marketplace_listings')->where('id', $listingId)->update([
                    'status'    => 'sold',
                    'buyer_id'  => $buyer->id,
                    'buyer_ip'  => $ip,
                    'sold_at'   => now(),
                ]);

                $context = ['listing' => $listing, 'sellerGets' => $sellerGets, 'fee' => $fee, 'price' => $price];
            });
        } catch (\RuntimeException $e) {
            return match ($e->getMessage()) {
                'not_found'     => ['status' => 'error', 'message' => 'Listing not found or already sold.'],
                'own_listing'   => ['status' => 'error', 'message' => "You can't buy your own listing."],
                'hotel_pending' => ['status' => 'error', 'message' => '$HOTEL purchases will be enabled once the token is configured.'],
                'insufficient'  => ['status' => 'error', 'message' => 'Not enough credits.'],
                default         => ['status' => 'error', 'message' => 'Purchase failed.'],
            };
        }

        // Post-transaction: sync buyer client display, deliver items, pay seller.
        $listing    = $context['listing'];
        $sellerGets = $context['sellerGets'];
        $price      = $context['price'];
        $itemIds    = json_decode($listing->item_ids, true) ?: [];
        $itemName   = $this->itemName((int) $listing->base_item_id);

        // Sync credit deduction to buyer's client if online (DB already decremented).
        (new RconService())->takeCredits($buyer, $price);

        foreach ($itemIds as $id) {
            (new RconService())->transferItem((int) $id, $buyer->id);
        }

        $seller = User::find($listing->seller_id);
        if ($seller) {
            $economy = new EconomyService();
            $economy->grantCredits($seller, $sellerGets, 'marketplace_sell', null);

            DB::table('economy_credit_log')->insert([
                'user_id'    => $seller->id,
                'direction'  => 'burn',
                'amount'     => $context['fee'],
                'source'     => 'marketplace_tax',
                'faucet'     => null,
                'ip'         => null,
                'created_at' => now(),
            ]);

            (new NotificationService())->queue($seller,
                "{$listing->quantity}x {$itemName} sold for {$price} credits! You received {$sellerGets} after the 5% fee.");
        }

        MarketplaceLogger::log('buy', 'item_market', [
            'seller_id'    => $listing->seller_id,
            'buyer_id'     => $buyer->id,
            'listing_id'   => $listingId,
            'base_item_id' => $listing->base_item_id,
            'credit_amount'=> $price,
            'fee_amount'   => $context['fee'],
            'fee_currency' => 'credits',
            'seller_ip'    => $listing->seller_ip,
            'buyer_ip'     => $ip,
            'status'       => 'completed',
            'completed_at' => now(),
        ]);

        return [
            'status'  => 'ok',
            'message' => "Purchased {$listing->quantity}x {$itemName}! Check your inventory.",
        ];
    }

    /**
     * Cancel an active listing — return items to seller via RCON.
     */
    public function cancelListing(User $user, int $listingId): array
    {
        $listing = DB::table('marketplace_listings')
            ->where('id', $listingId)
            ->where('seller_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (!$listing) {
            return ['status' => 'error', 'message' => 'Listing not found.'];
        }

        DB::table('marketplace_listings')->where('id', $listingId)->update(['status' => 'cancelled']);

        $itemIds = json_decode($listing->item_ids, true) ?: [];
        foreach ($itemIds as $id) {
            (new RconService())->transferItem((int) $id, $user->id);
        }

        MarketplaceLogger::log('cancel', 'item_market', [
            'seller_id' => $user->id,
            'listing_id'=> $listingId,
            'status'    => 'cancelled',
            'completed_at' => now(),
        ]);

        return ['status' => 'ok', 'message' => 'Listing cancelled. Items returned to your inventory.'];
    }

    /**
     * Admin: cancel ANY active listing (regardless of seller). The item(s) are returned to the
     * seller's inventory and the seller is notified (in-client popup now, or on next login if offline).
     * Rank is enforced in the controller.
     */
    public function adminCancelListing(int $listingId): array
    {
        $listing = DB::table('marketplace_listings')
            ->where('id', $listingId)
            ->where('status', 'active')
            ->first();

        if (!$listing) {
            return ['status' => 'error', 'message' => 'Listing not found or not active.'];
        }

        DB::table('marketplace_listings')->where('id', $listingId)->update(['status' => 'cancelled']);

        $itemIds = json_decode($listing->item_ids, true) ?: [];
        foreach ($itemIds as $id) {
            try { (new RconService())->transferItem((int) $id, (int) $listing->seller_id); } catch (\Throwable) {}
        }

        MarketplaceLogger::log('admin_cancel', 'item_market', [
            'seller_id'    => (int) $listing->seller_id,
            'listing_id'   => $listingId,
            'status'       => 'cancelled',
            'completed_at' => now(),
        ]);

        $seller = User::find($listing->seller_id);
        if ($seller) {
            $name = DB::table('items_base')->where('id', $listing->base_item_id)->value('public_name')
                ?: 'your item';
            (new NotificationService())->queue(
                $seller,
                "A staff member cancelled your marketplace listing of {$name} (x{$listing->quantity}). The item(s) have been returned to your inventory."
            );
        }

        return ['status' => 'ok', 'message' => 'Listing cancelled and returned to the seller.'];
    }

    /**
     * Get the user's own listings (all statuses), newest first.
     */
    public function myListings(User $user): array
    {
        $rows = DB::table('marketplace_listings as ml')
            ->join('items_base as ib', 'ib.id', '=', 'ml.base_item_id')
            ->where('ml.seller_id', $user->id)
            ->selectRaw('ml.id, ml.base_item_id, ml.quantity, ml.price, ml.hotel_price, ml.currency, ml.status, ml.created_at, ml.sold_at, ib.item_name, ib.public_name')
            ->orderByDesc('ml.created_at')
            ->limit(50)
            ->get();

        return $rows->map(fn ($r) => [
            'id'          => (int) $r->id,
            'item_name'   => $r->item_name,
            'public_name' => $r->public_name,
            'quantity'    => (int) $r->quantity,
            'price'       => (int) $r->price,
            'hotel_price' => (float) $r->hotel_price,
            'currency'    => $r->currency,
            'status'      => $r->status,
            'created_at'  => $r->created_at,
            'sold_at'     => $r->sold_at,
        ])->all();
    }

    private function itemName(int $baseItemId): string
    {
        // Prefer the friendly display name shown in the game client (public_name, e.g.
        // "Gold Coin (Worth 10 Credits)") over the raw internal item_name ("CF_10_coin_gold").
        $row = DB::table('items_base')->where('id', $baseItemId)->first(['item_name', 'public_name']);
        if (!$row) return 'item';
        $name = trim((string) ($row->public_name ?? ''));
        return $name !== '' ? $name : (string) ($row->item_name ?: 'item');
    }

    // ====================================================================================
    // On-chain $HOTEL marketplace purchase (Credit-furni market). Non-custodial: the buyer
    // signs a $HOTEL transfer with Phantom (95% → seller wallet, 5% → treasury); the server
    // validates the finalized tx and only then delivers the item + notifies both parties.
    // ====================================================================================

    /** human price → raw base units (string, bcmath). e.g. 100.000000 @ 6 decimals → "100000000". */
    private function toRaw($hotelPrice, int $decimals): string
    {
        return bcmul((string) $hotelPrice, bcpow('10', (string) $decimals), 0);
    }

    /**
     * Create a payment intent for a $HOTEL listing and reserve it against concurrent buyers.
     * Returns the recipients + raw split amounts + reference + blockhash for the client to build
     * the Phantom transaction. The listing row is locked while we check for a competing live intent.
     */
    public function createHotelIntent(User $buyer, int $listingId): array
    {
        $solana   = app(SolanaService::class);
        $mint     = config('solana.hotel_mint');
        $treasury = config('solana.club.treasury');               // reuse the Solana Club treasury
        $decimals = !empty($mint) ? $solana->getMintDecimals($mint) : (int) config('solana.hotel_decimals', 6); // on-chain, switch-safe

        if (empty($mint) || empty($treasury)) {
            return ['status' => 'error', 'message' => '$HOTEL is not configured yet.'];
        }
        if (empty($buyer->wallet_address) || !$solana->isValidPubkey($buyer->wallet_address)) {
            return ['status' => 'error', 'message' => 'Link your Solana wallet before buying with $HOTEL.'];
        }

        $out = DB::transaction(function () use ($buyer, $listingId, $mint, $treasury, $decimals, $solana) {
            // Lock the listing row → serialises concurrent intent creation for the same listing.
            $listing = DB::table('marketplace_listings')
                ->where('id', $listingId)->where('status', 'active')
                ->lockForUpdate()->first();

            if (!$listing)                                  return ['status' => 'error', 'message' => 'Listing not found or already sold.'];
            if ($listing->currency !== 'hotel')            return ['status' => 'error', 'message' => 'This listing is not a $HOTEL listing.'];
            if ((int) $listing->seller_id === $buyer->id)  return ['status' => 'error', 'message' => "You can't buy your own listing."];

            $seller = DB::table('users')->where('id', $listing->seller_id)->first();
            if (!$seller || empty($seller->wallet_address) || !$solana->isValidPubkey($seller->wallet_address)) {
                return ['status' => 'error', 'message' => 'The seller has no wallet linked to receive payment.'];
            }
            if ($seller->wallet_address === $buyer->wallet_address) {
                return ['status' => 'error', 'message' => 'Buyer and seller wallets must differ.'];
            }

            // Concurrency lock: block if another buyer has a live (pending, unexpired) intent.
            $contested = DB::table('solana_market_intents')
                ->where('listing_id', $listingId)->where('status', 'pending')
                ->where('user_id', '!=', $buyer->id)->where('expires_at', '>', now())
                ->exists();
            if ($contested) {
                return ['status' => 'error', 'message' => 'Someone is already buying this. Try again in a moment.'];
            }

            $amountRaw = $this->toRaw($listing->hotel_price, $decimals);
            $feeRaw    = bcdiv(bcadd(bcmul($amountRaw, '5'), '99'), '100', 0); // ceil(amount * 5%)
            $sellerRaw = bcsub($amountRaw, $feeRaw, 0);

            if (bccomp($amountRaw, '0', 0) <= 0 || bccomp($sellerRaw, '0', 0) <= 0) {
                return ['status' => 'error', 'message' => 'Listing price is invalid.'];
            }

            $ttl = (int) config('solana.club.intent_ttl', 900);

            // Retire any stale pending intent of this same buyer for this listing (idempotent restart).
            DB::table('solana_market_intents')
                ->where('listing_id', $listingId)->where('user_id', $buyer->id)->where('status', 'pending')
                ->update(['status' => 'expired', 'updated_at' => now()]);

            $reference = $solana->newReference();
            $intentId  = DB::table('solana_market_intents')->insertGetId([
                'user_id'        => $buyer->id,
                'listing_id'     => $listingId,
                'wallet_address' => $buyer->wallet_address,
                'seller_wallet'  => $seller->wallet_address,
                'treasury'       => $treasury,
                'mint'           => $mint,
                'hotel_price'    => $listing->hotel_price,
                'amount_raw'     => $amountRaw,
                'seller_raw'     => $sellerRaw,
                'fee_raw'        => $feeRaw,
                'reference'      => $reference,
                'status'         => 'pending',
                'expires_at'     => now()->addSeconds($ttl),
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);

            return [
                'status'        => 'ok',
                'intent_id'     => $intentId,
                'reference'     => $reference,
                'mint'          => $mint,
                'decimals'      => $decimals,
                'seller_wallet' => $seller->wallet_address,
                'treasury'      => $treasury,
                'amount_raw'    => $amountRaw,
                'seller_raw'    => $sellerRaw,
                'fee_raw'       => $feeRaw,
                'hotel_price'   => (float) $listing->hotel_price,
                'expires_in'    => $ttl,
            ];
        });

        if (($out['status'] ?? '') === 'ok') {
            $out['blockhash']     = $solana->getLatestBlockhash();
            $out['token_program'] = $solana->getTokenProgram($mint); // standard SPL or Token-2022
        }
        return $out;
    }

    /**
     * Validate the buyer's on-chain $HOTEL payment and, if valid, atomically claim the listing,
     * deliver the item(s) and notify both parties. Replay-safe (unique tx_signature) and the
     * active→sold update guarantees exactly one buyer wins.
     */
    public function confirmHotelPurchase(User $buyer, int $intentId, string $signature, string $ip): array
    {
        $intent = DB::table('solana_market_intents')->where('id', $intentId)->where('user_id', $buyer->id)->first();
        if (!$intent)                       return ['status' => 'error',   'message' => 'Purchase session not found.'];
        if ($intent->status === 'paid')     return ['status' => 'granted', 'message' => 'Already completed.'];

        $result = app(SolanaService::class)->verifyHotelMarketPayment($intent);
        if ($result['status'] === 'pending') return ['status' => 'pending'];
        if ($result['status'] !== 'valid')   return ['status' => 'invalid', 'message' => $result['reason'] ?? 'Payment could not be validated.'];

        $sig = $result['signature'];

        $context = null;
        $ok = DB::transaction(function () use ($intent, $buyer, $sig, $ip, &$context) {
            // 1) Claim the intent — UNIQUE(tx_signature) + status guard = replay protection.
            $claimed = DB::table('solana_market_intents')
                ->where('id', $intent->id)->where('status', '!=', 'paid')
                ->update(['status' => 'paid', 'tx_signature' => $sig, 'paid_at' => now(), 'updated_at' => now()]);
            if (!$claimed) { $context = 'already_paid'; return false; }

            // 2) Claim the listing — only one buyer can take it from active→sold.
            $listing = DB::table('marketplace_listings')->where('id', $intent->listing_id)->lockForUpdate()->first();
            if (!$listing || $listing->status !== 'active') { $context = 'listing_gone'; return false; }

            DB::table('marketplace_listings')->where('id', $intent->listing_id)->where('status', 'active')->update([
                'status' => 'sold', 'buyer_id' => $buyer->id, 'buyer_ip' => $ip,
                'tx_signature' => $sig, 'sold_at' => now(),
            ]);

            $context = $listing;
            return true;
        });

        if (!$ok) {
            if ($context === 'already_paid') return ['status' => 'granted', 'message' => 'Already completed.'];
            Log::error("Hotel purchase: paid on-chain ({$sig}) but listing {$intent->listing_id} was already gone.");
            return ['status' => 'error', 'message' => 'This listing was just sold to someone else. Your $HOTEL went on-chain to the seller — please contact staff.'];
        }

        $listing  = $context;
        $itemIds  = json_decode($listing->item_ids, true) ?: [];
        $itemName = $this->itemName((int) $listing->base_item_id);
        $price    = rtrim(rtrim(number_format((float) $listing->hotel_price, 6, '.', ''), '0'), '.');

        // 3) Deliver the item(s) to the buyer's inventory (same path as credit purchases).
        $rcon = new RconService();
        foreach ($itemIds as $id) {
            try { $rcon->transferItem((int) $id, $buyer->id); } catch (\Throwable $e) { Log::error("transferItem failed: ".$e->getMessage()); }
        }

        // 4) "Solana Hotel" popups — both buyer and seller, online instantly / offline on next login.
        $this->sendHotelPopup($buyer->id,
            "You bought {$listing->quantity}x {$itemName} for {$price} \$HOTEL. It's in your inventory!");
        $this->sendHotelPopup((int) $listing->seller_id,
            "Your {$listing->quantity}x {$itemName} sold for {$price} \$HOTEL — you received 95% on-chain (5% fee to treasury).");

        MarketplaceLogger::log('buy', 'credit_market', [
            'listing_id' => $listing->id, 'buyer_id' => $buyer->id, 'seller_id' => $listing->seller_id,
            'hotel_price' => $listing->hotel_price, 'tx' => $sig,
        ]);

        return ['status' => 'granted', 'message' => 'Purchase complete!', 'signature' => $sig];
    }

    /** Queue a "Solana Hotel" popup (DB = source of truth) and best-effort flush it if the user is online. */
    private function sendHotelPopup(int $userId, string $message): void
    {
        DB::table('marketplace_pending_popups')->insert([
            'user_id' => $userId, 'title' => 'Solana Hotel', 'message' => $message, 'created_at' => now(),
        ]);
        try { (new RconService())->flushHotelPopups($userId); } catch (\Throwable $e) { /* delivered on next login */ }
    }
}
