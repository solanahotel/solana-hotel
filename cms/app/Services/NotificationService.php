<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Queues RCON alert messages so offline users receive them when they next come online.
 *
 * queue()        — tries RCON immediately if the user is online; stores in DB otherwise.
 * deliverPending() — call on every embed/token-auth request to flush the queue for
 *                    users who are now online. Safe to call frequently; early-exits if
 *                    the user is offline or has no pending rows.
 */
class NotificationService
{
    public function queue(User $user, string $message): void
    {
        if ((int) $user->online === 1) {
            try {
                (new RconService())->alertUser($user, $message);
                return;
            } catch (\Throwable) {
                // RCON failed despite online flag — fall through to DB queue
            }
        }

        DB::table('economy_notifications')->insert([
            'user_id'    => $user->id,
            'message'    => $message,
            'delivered'  => false,
            'created_at' => now(),
        ]);
    }

    public function deliverPending(User $user): void
    {
        if ((int) $user->online !== 1) return;

        $pending = DB::table('economy_notifications')
            ->where('user_id', $user->id)
            ->where('delivered', false)
            ->orderBy('created_at')
            ->limit(20)
            ->get();

        if ($pending->isEmpty()) return;

        foreach ($pending as $n) {
            try {
                (new RconService())->alertUser($user, $n->message);
                DB::table('economy_notifications')->where('id', $n->id)->update([
                    'delivered'    => true,
                    'delivered_at' => now(),
                ]);
            } catch (\Throwable) {
                break; // RCON down — stop and retry next request
            }
        }
    }
}
