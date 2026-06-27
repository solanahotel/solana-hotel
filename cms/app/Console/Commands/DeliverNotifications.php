<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Solana Hotel: push queued marketplace / auction notifications to players as soon as they are
 * online, instead of waiting for them to open an embed (the shop, etc.).
 *
 * When an item or auction sells while the seller is OFFLINE, the "sold" notification is parked in
 * economy_notifications. Previously it only flushed on the seller's next embed/token-auth request
 * (i.e. when they opened the shop). Run every minute by the scheduler, this command delivers those
 * parked notifications the moment the seller is back online — so the sale alert (and the credits,
 * which are already granted) appear automatically without any action from the player.
 */
class DeliverNotifications extends Command
{
    protected $signature = 'notifications:deliver';

    protected $description = 'Deliver queued marketplace/auction sale notifications to online players.';

    public function handle(NotificationService $notifications): int
    {
        $userIds = DB::table('economy_notifications')
            ->where('delivered', false)
            ->distinct()
            ->pluck('user_id');

        $delivered = 0;

        foreach ($userIds as $userId) {
            $user = User::find($userId);

            // deliverPending() itself no-ops for offline users; skip the lookup work too.
            if (! $user || (int) $user->online !== 1) {
                continue;
            }

            $before = DB::table('economy_notifications')
                ->where('user_id', $userId)->where('delivered', false)->count();

            $notifications->deliverPending($user);

            $after = DB::table('economy_notifications')
                ->where('user_id', $userId)->where('delivered', false)->count();

            $delivered += max(0, $before - $after);
        }

        if ($delivered > 0) {
            $this->info("Delivered {$delivered} pending notification(s).");
        }

        return self::SUCCESS;
    }
}
