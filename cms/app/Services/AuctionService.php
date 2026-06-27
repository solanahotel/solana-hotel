<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AuctionService
{
    private const FEE_RATE       = 0.05;
    private const LISTING_CAP   = 10;
    private const PER_PAGE      = 15;
    private const DURATIONS     = [6, 12, 24, 48];   // hours — per spec
    private const MIN_INCREMENT = 5;                  // credits — overbid step once a bid reaches the threshold
    private const INCREMENT_THRESHOLD = 100;          // below this a bid steps by 1 credit; at/above, by MIN_INCREMENT
    private const SNIPE_WINDOW  = 300;                // seconds before end = anti-snipe zone
    private const SNIPE_EXTEND  = 300;                // seconds added when sniped

    // ── Create listing ────────────────────────────────────────────────────

    public function createListing(User $user, int $baseItemId, array $rawItemIds, int $startBid, int $durationHours): array
    {
        $itemIds = array_values(array_unique(array_map('intval', $rawItemIds)));

        if (!in_array($durationHours, self::DURATIONS, true)) {
            return ['status' => 'error', 'message' => 'Invalid duration.'];
        }
        if ($startBid < 1) {
            return ['status' => 'error', 'message' => 'Starting bid must be at least 1 credit.'];
        }
        if (empty($itemIds)) {
            return ['status' => 'error', 'message' => 'No items selected.'];
        }

        $base = DB::table('items_base')->where('id', $baseItemId)->value('item_name');
        if ($base && str_starts_with(strtoupper((string) $base), 'CF_')) {
            return ['status' => 'error', 'message' => 'Credit items cannot be auctioned.'];
        }

        // Only real furniture (floor/wall) is auctionable. Pets and bots are not `items` and can
        // never reach here; reject any non-furniture base item defensively all the same.
        if (!(new MarketplaceService())->isTradeableFurni($baseItemId)) {
            return ['status' => 'error', 'message' => 'Only furniture can be auctioned. Pets and bots cannot be sold here.'];
        }

        $owned = DB::table('items')
            ->where('user_id', $user->id)
            ->where('item_id', $baseItemId)
            ->where('room_id', 0)
            ->whereIn('id', $itemIds)
            ->count();

        if ($owned !== count($itemIds)) {
            return ['status' => 'error', 'message' => 'Some items are not in your inventory.'];
        }

        // Dupe guard: never let an item instance sit in two active listings at once (auction or item market).
        foreach ($itemIds as $iid) {
            $alreadyListed = DB::table('auction_listings')->where('status', 'active')
                    ->whereRaw('JSON_CONTAINS(item_ids, ?)', [(string) $iid])->exists()
                || DB::table('marketplace_listings')->where('status', 'active')
                    ->whereRaw('JSON_CONTAINS(item_ids, ?)', [(string) $iid])->exists();
            if ($alreadyListed) {
                return ['status' => 'error', 'message' => 'One or more of these items is already listed.'];
            }
        }

        $activeCount = DB::table('auction_listings')
            ->where('seller_id', $user->id)
            ->where('status', 'active')
            ->count();

        if ($activeCount >= self::LISTING_CAP) {
            return ['status' => 'error', 'message' => 'You can only have ' . self::LISTING_CAP . ' active auctions at once.'];
        }

        if (!(new RconService())->isConnected()) {
            return ['status' => 'error', 'message' => 'Auction house is temporarily unavailable.'];
        }

        foreach ($itemIds as $id) {
            (new RconService())->transferItem($id, -1);
        }

        DB::table('auction_listings')->insert([
            'seller_id'    => $user->id,
            'base_item_id' => $baseItemId,
            'item_ids'     => json_encode($itemIds),
            'quantity'     => count($itemIds),
            'start_bid'    => $startBid,
            'current_bid'  => 0,
            'duration_hours' => $durationHours,
            'ends_at'      => now()->addHours($durationHours),
            'status'       => 'active',
            'seller_ip'    => request()->ip(),
            'created_at'   => now(),
        ]);

        return ['status' => 'ok', 'message' => 'Auction created! Items are in escrow until it ends.'];
    }

    // ── Browse ────────────────────────────────────────────────────────────

    public function getListings(int $page = 1, ?string $search = null): array
    {
        $this->processExpired();

        $q = DB::table('auction_listings as al')
            ->join('items_base as ib', 'ib.id', '=', 'al.base_item_id')
            ->join('users as u', 'u.id', '=', 'al.seller_id')
            ->where('al.status', 'active');

        if ($search) {
            $safe = str_replace(['%', '_'], ['\%', '\_'], $search);
            $q->where(function ($q2) use ($safe) {
                $q2->where('ib.public_name', 'like', "%{$safe}%")
                   ->orWhere('ib.item_name', 'like', "%{$safe}%");
            });
        }

        $total = (clone $q)->count();

        $rows = $q->selectRaw('al.id, al.base_item_id, al.quantity, al.start_bid,
                               al.current_bid, al.current_bidder_id, al.ends_at,
                               ib.item_name, ib.public_name, u.username as seller_name')
            ->orderBy('al.ends_at')
            ->skip(($page - 1) * self::PER_PAGE)
            ->take(self::PER_PAGE)
            ->get();

        return [
            'listings' => $rows->map(fn ($r) => [
                'id'           => (int) $r->id,
                'base_item_id' => (int) $r->base_item_id,
                'item_name'    => $r->item_name,
                'public_name'  => $r->public_name ?: ucwords(str_replace('_', ' ', $r->item_name)),
                'quantity'     => (int) $r->quantity,
                'start_bid'    => (int) $r->start_bid,
                'current_bid'  => (int) $r->current_bid,
                'has_bids'     => $r->current_bidder_id !== null,
                'ends_at'      => $r->ends_at,
                'seller'       => $r->seller_name,
            ])->all(),
            'total' => $total,
            'page'  => $page,
            'pages' => max(1, (int) ceil($total / self::PER_PAGE)),
        ];
    }

    // ── Place bid ─────────────────────────────────────────────────────────

    public function placeBid(User $bidder, int $auctionId, int $amount, string $ip): array
    {
        $context = null;

        try {
            DB::transaction(function () use ($bidder, $auctionId, $amount, $ip, &$context) {
                $auction = DB::table('auction_listings')
                    ->where('id', $auctionId)
                    ->where('status', 'active')
                    ->lockForUpdate()
                    ->first();

                if (!$auction) throw new \RuntimeException('not_found');
                if ($auction->ends_at <= now()) throw new \RuntimeException('ended');
                if ((int) $auction->seller_id === $bidder->id) throw new \RuntimeException('own_auction');
                if ((int) $auction->current_bidder_id === $bidder->id) throw new \RuntimeException('already_leading');

                // Overbid step: +1 credit while the bid is under 100, +5 once it reaches 100.
                $current = (int) $auction->current_bid;
                $minBid = $auction->current_bidder_id
                    ? $current + ($current >= self::INCREMENT_THRESHOLD ? self::MIN_INCREMENT : 1)
                    : (int) $auction->start_bid;
                if ($amount < $minBid) throw new \RuntimeException("min:{$minBid}");

                $deducted = DB::table('users')
                    ->where('id', $bidder->id)
                    ->where('credits', '>=', $amount)
                    ->decrement('credits', $amount);

                if (!$deducted) throw new \RuntimeException('insufficient');

                DB::table('economy_credit_log')->insert([
                    'user_id' => $bidder->id, 'direction' => 'burn', 'amount' => $amount,
                    'source' => 'auction_bid', 'faucet' => null, 'ip' => $ip, 'created_at' => now(),
                ]);

                $prevBidderId  = $auction->current_bidder_id ? (int) $auction->current_bidder_id : null;
                $prevBidAmount = (int) $auction->current_bid;

                if ($prevBidderId) {
                    DB::table('users')->where('id', $prevBidderId)->increment('credits', $prevBidAmount);
                    DB::table('economy_credit_log')->insert([
                        'user_id' => $prevBidderId, 'direction' => 'mint', 'amount' => $prevBidAmount,
                        'source' => 'auction_bid_refund', 'faucet' => null, 'ip' => null, 'created_at' => now(),
                    ]);
                }

                DB::table('auction_bids')->insert([
                    'auction_id' => $auctionId, 'bidder_id' => $bidder->id,
                    'amount' => $amount, 'ip' => $ip, 'created_at' => now(),
                ]);

                // Anti-snipe: if bid lands inside the final SNIPE_WINDOW seconds, extend by SNIPE_EXTEND.
                $secondsLeft = now()->diffInSeconds($auction->ends_at, false);
                $newEndsAt   = $secondsLeft < self::SNIPE_WINDOW
                    ? now()->addSeconds(self::SNIPE_EXTEND)
                    : $auction->ends_at;

                DB::table('auction_listings')->where('id', $auctionId)->update([
                    'current_bid'       => $amount,
                    'current_bidder_id' => $bidder->id,
                    'ends_at'           => $newEndsAt,
                ]);

                $context = [
                    'prevBidderId'  => $prevBidderId,
                    'prevBidAmount' => $prevBidAmount,
                    'itemName'      => $this->itemPublicName((int) $auction->base_item_id),
                    'seller_id'     => (int) $auction->seller_id,
                    'sniped'        => $secondsLeft < self::SNIPE_WINDOW,
                ];
            });
        } catch (\RuntimeException $e) {
            $msg = $e->getMessage();
            if (str_starts_with($msg, 'min:')) {
                $min = (int) substr($msg, 4);
                return ['status' => 'error', 'message' => "Bid must be at least {$min} credits."];
            }
            return match ($msg) {
                'not_found'      => ['status' => 'error', 'message' => 'Auction not found or already ended.'],
                'ended'          => ['status' => 'error', 'message' => 'This auction has already ended.'],
                'own_auction'    => ['status' => 'error', 'message' => "You can't bid on your own auction."],
                'already_leading'=> ['status' => 'error', 'message' => "You're already the highest bidder."],
                'insufficient'   => ['status' => 'error', 'message' => 'Not enough credits.'],
                default          => ['status' => 'error', 'message' => 'Bid failed. Please try again.'],
            };
        }

        // Post-transaction RCON (sync displays, notify parties)
        try { (new RconService())->takeCredits($bidder, $amount); } catch (\Throwable) {}

        MarketplaceLogger::log('bid', 'auction', [
            'seller_id'    => $context['seller_id'],
            'buyer_id'     => $bidder->id,
            'listing_id'   => $auctionId,
            'credit_amount'=> $amount,
            'buyer_ip'     => $ip,
            'status'       => 'active',
        ]);

        if ($context['prevBidderId']) {
            $prevBidder = User::find($context['prevBidderId']);
            if ($prevBidder) {
                try { (new RconService())->giveCredits($prevBidder, $context['prevBidAmount']); } catch (\Throwable) {}
                MarketplaceLogger::log('outbid', 'auction', [
                    'buyer_id'     => $context['prevBidderId'],
                    'listing_id'   => $auctionId,
                    'credit_amount'=> $context['prevBidAmount'],
                    'status'       => 'completed',
                    'completed_at' => now(),
                ]);
                (new NotificationService())->queue($prevBidder,
                    "You've been outbid on {$context['itemName']}! Your {$context['prevBidAmount']} credits have been refunded.");
            }
        }

        $seller = User::find($context['seller_id']);
        if ($seller) {
            (new NotificationService())->queue($seller,
                "New bid of {$amount} credits on your {$context['itemName']}!");
        }

        $msg = "Bid placed! You're the highest bidder at {$amount} credits.";
        if ($context['sniped']) $msg .= ' ⏱ Auction extended +5 min (anti-snipe).';
        return ['status' => 'ok', 'message' => $msg];
    }

    // ── Cancel listing ────────────────────────────────────────────────────

    public function cancelListing(User $user, int $auctionId): array
    {
        $auction = DB::table('auction_listings')
            ->where('id', $auctionId)
            ->where('seller_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (!$auction) return ['status' => 'error', 'message' => 'Auction not found.'];
        if ($auction->current_bidder_id) return ['status' => 'error', 'message' => 'Cannot cancel — bids have already been placed.'];

        DB::table('auction_listings')->where('id', $auctionId)->update(['status' => 'cancelled']);

        $itemIds = json_decode($auction->item_ids, true) ?: [];
        foreach ($itemIds as $id) {
            try { (new RconService())->transferItem((int) $id, $user->id); } catch (\Throwable) {}
        }

        return ['status' => 'ok', 'message' => 'Auction cancelled. Items returned to your inventory.'];
    }

    /**
     * Admin: cancel ANY active auction at any time (even with bids). Items are returned to the
     * seller; any current bid is refunded to the bidder (DB + RCON, mirroring the outbid refund).
     * Both affected users are notified (popup now, or on next login if offline). Rank enforced in controller.
     */
    public function adminCancelListing(int $auctionId): array
    {
        $auction = DB::table('auction_listings')
            ->where('id', $auctionId)
            ->where('status', 'active')
            ->first();

        if (!$auction) return ['status' => 'error', 'message' => 'Auction not found or not active.'];

        DB::table('auction_listings')->where('id', $auctionId)->update(['status' => 'cancelled']);

        // Return escrowed items to the seller.
        $itemIds = json_decode($auction->item_ids, true) ?: [];
        foreach ($itemIds as $id) {
            try { (new RconService())->transferItem((int) $id, (int) $auction->seller_id); } catch (\Throwable) {}
        }

        $itemName = DB::table('items_base')->where('id', $auction->base_item_id)->value('public_name')
            ?: 'your item';

        // Refund the current (escrowed) bid to the bidder, if any - keep DB and in-memory in sync.
        if ($auction->current_bidder_id && (int) $auction->current_bid > 0) {
            $bidAmount = (int) $auction->current_bid;
            DB::table('users')->where('id', $auction->current_bidder_id)->increment('credits', $bidAmount);
            DB::table('economy_credit_log')->insert([
                'user_id' => (int) $auction->current_bidder_id, 'direction' => 'mint', 'amount' => $bidAmount,
                'source' => 'auction_admin_cancel_refund', 'faucet' => null, 'ip' => null, 'created_at' => now(),
            ]);
            $bidder = User::find($auction->current_bidder_id);
            if ($bidder) {
                try { (new RconService())->giveCredits($bidder, $bidAmount); } catch (\Throwable) {}
                (new NotificationService())->queue(
                    $bidder,
                    "A staff member cancelled an auction you were bidding on ({$itemName}). Your {$bidAmount} credit bid has been refunded."
                );
            }
        }

        $seller = User::find($auction->seller_id);
        if ($seller) {
            (new NotificationService())->queue(
                $seller,
                "A staff member cancelled your auction of {$itemName} (x{$auction->quantity}). The item(s) have been returned to your inventory."
            );
        }

        return ['status' => 'ok', 'message' => 'Auction cancelled. Items returned to seller; bid refunded.'];
    }

    // ── My activity ───────────────────────────────────────────────────────

    public function mine(User $user): array
    {
        $selling = DB::table('auction_listings as al')
            ->join('items_base as ib', 'ib.id', '=', 'al.base_item_id')
            ->where('al.seller_id', $user->id)
            ->selectRaw('al.id, al.base_item_id, al.quantity, al.start_bid, al.current_bid,
                         al.current_bidder_id, al.ends_at, al.status, al.created_at, al.sold_at,
                         ib.item_name, ib.public_name')
            ->orderByDesc('al.created_at')
            ->limit(50)
            ->get();

        $bidding = DB::table('auction_listings as al')
            ->join('items_base as ib', 'ib.id', '=', 'al.base_item_id')
            ->join('users as s', 's.id', '=', 'al.seller_id')
            ->where('al.current_bidder_id', $user->id)
            ->where('al.status', 'active')
            ->selectRaw('al.id, al.base_item_id, al.quantity, al.current_bid, al.ends_at,
                         ib.item_name, ib.public_name, s.username as seller_name')
            ->orderBy('al.ends_at')
            ->get();

        $mapRow = fn ($r) => [
            'id'           => (int) $r->id,
            'base_item_id' => (int) $r->base_item_id,
            'item_name'    => $r->item_name,
            'public_name'  => $r->public_name ?: ucwords(str_replace('_', ' ', $r->item_name)),
            'quantity'     => (int) $r->quantity,
        ];

        return [
            'selling' => $selling->map(fn ($r) => array_merge($mapRow($r), [
                'start_bid'   => (int) $r->start_bid,
                'current_bid' => (int) $r->current_bid,
                'has_bids'    => $r->current_bidder_id !== null,
                'ends_at'     => $r->ends_at,
                'status'      => $r->status,
                'created_at'  => $r->created_at,
                'sold_at'     => $r->sold_at,
            ]))->all(),
            'bidding' => $bidding->map(fn ($r) => array_merge($mapRow($r), [
                'current_bid' => (int) $r->current_bid,
                'ends_at'     => $r->ends_at,
                'seller'      => $r->seller_name,
            ]))->all(),
        ];
    }

    // ── Expiry processing ─────────────────────────────────────────────────

    public function processExpired(): void
    {
        $expired = DB::table('auction_listings')
            ->where('status', 'active')
            ->where('ends_at', '<', now())
            ->get();

        foreach ($expired as $auction) {
            $this->finalizeAuction($auction);
        }
    }

    private function finalizeAuction(object $auction): void
    {
        $result = DB::transaction(function () use ($auction) {
            $locked = DB::table('auction_listings')
                ->where('id', $auction->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->first();

            if (!$locked) return null;

            $itemIds  = json_decode($locked->item_ids, true) ?: [];
            $itemName = $this->itemPublicName((int) $locked->base_item_id);

            if ($locked->current_bidder_id) {
                DB::table('auction_listings')->where('id', $locked->id)->update([
                    'status'   => 'sold',
                    'buyer_id' => $locked->current_bidder_id,
                    'sold_at'  => now(),
                ]);
            } else {
                DB::table('auction_listings')->where('id', $locked->id)->update(['status' => 'expired']);
            }

            return ['locked' => $locked, 'itemIds' => $itemIds, 'itemName' => $itemName];
        });

        if (!$result) return;

        ['locked' => $locked, 'itemIds' => $itemIds, 'itemName' => $itemName] = $result;

        if ($locked->current_bidder_id) {
            foreach ($itemIds as $id) {
                try { (new RconService())->transferItem((int) $id, (int) $locked->current_bidder_id); } catch (\Throwable) {}
            }

            $fee        = (int) ceil($locked->current_bid * self::FEE_RATE);
            $sellerGets = (int) $locked->current_bid - $fee;

            $seller = User::find($locked->seller_id);
            if ($seller) {
                try { (new EconomyService())->grantCredits($seller, $sellerGets, 'auction_sell', null); } catch (\Throwable) {}
                DB::table('economy_credit_log')->insert([
                    'user_id' => $seller->id, 'direction' => 'burn', 'amount' => $fee,
                    'source' => 'auction_tax', 'faucet' => null, 'ip' => null, 'created_at' => now(),
                ]);
                MarketplaceLogger::log('auction_win', 'auction', [
                    'seller_id'    => $locked->seller_id,
                    'buyer_id'     => $locked->current_bidder_id,
                    'listing_id'   => $locked->id,
                    'base_item_id' => $locked->base_item_id,
                    'credit_amount'=> $locked->current_bid,
                    'fee_amount'   => $fee,
                    'fee_currency' => 'credits',
                    'seller_ip'    => $locked->seller_ip,
                    'status'       => 'completed',
                    'completed_at' => now(),
                ]);
                (new NotificationService())->queue($seller,
                    "Your {$itemName} auction sold for {$locked->current_bid} credits! You received {$sellerGets} cr (5% fee).");
            }

            $winner = User::find($locked->current_bidder_id);
            if ($winner) {
                (new NotificationService())->queue($winner,
                    "You won the {$itemName} auction! Check your inventory.");
            }
        } else {
            foreach ($itemIds as $id) {
                try { (new RconService())->transferItem((int) $id, (int) $locked->seller_id); } catch (\Throwable) {}
            }
            MarketplaceLogger::log('auction_expire', 'auction', [
                'seller_id'  => $locked->seller_id,
                'listing_id' => $locked->id,
                'status'     => 'expired',
                'completed_at' => now(),
            ]);
            $seller = User::find($locked->seller_id);
            if ($seller) {
                (new NotificationService())->queue($seller,
                    "Your {$itemName} auction ended with no bids. Items returned to inventory.");
            }
        }
    }

    private function itemPublicName(int $baseItemId): string
    {
        $row = DB::table('items_base')->where('id', $baseItemId)->first(['public_name', 'item_name']);
        if (!$row) return 'item';
        $pub = $row->public_name ?? '';
        return ($pub && $pub !== $row->item_name) ? $pub : ucwords(str_replace('_', ' ', $row->item_name));
    }
}
