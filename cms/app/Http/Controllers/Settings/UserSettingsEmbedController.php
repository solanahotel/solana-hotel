<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Economy\EmbedController;
use App\Services\RconService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * In-client user privacy settings that aren't part of the Nitro me-menu protocol.
 * The emulator already supports & enforces users_settings.block_friendrequests
 * (FriendRequestEvent rejects requests to a user who has it on); this just exposes
 * a read/write endpoint so the settings menu can toggle it.
 *
 * Writes go to the DB (immediate read consistency + offline persistence) AND via the
 * updateuser RCON, which updates the in-memory HabboStats for online users so the
 * change takes effect immediately and isn't overwritten when they log out.
 */
class UserSettingsEmbedController extends EmbedController
{
    public function getFriendRequests(Request $request): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_if(! $user, 403, 'Not authenticated.');

        $value = DB::table('users_settings')->where('user_id', $user->id)->value('block_friendrequests');

        return response()->json(['blocked' => $value === '1']);
    }

    public function setFriendRequests(Request $request): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_if(! $user, 403, 'Not authenticated.');
        abort_if((bool) $user->is_guest, 403, 'Guests cannot change settings.');

        $blocked = $request->boolean('blocked');

        DB::table('users_settings')->where('user_id', $user->id)->update([
            'block_friendrequests' => $blocked ? '1' : '0',
        ]);

        try {
            (new RconService())->setBlockFriendRequests($user->id, $blocked);
        } catch (\Throwable $e) {
            // RCON down — the DB write above still persists it for the next login.
        }

        return response()->json(['ok' => true, 'blocked' => $blocked]);
    }

    /**
     * SC (rank 2) and KOL (rank 3) members can hide their chat name prefix.
     * Returns whether the toggle applies to this user, the label to show, and the
     * current state. The label is rank-driven so the client doesn't need rank logic.
     */
    public function getRankPrefix(Request $request): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_if(! $user, 403, 'Not authenticated.');

        [$applicable, $label] = $this->prefixToggleFor((int) $user->rank);
        $hidden = DB::table('users_settings')->where('user_id', $user->id)->value('hide_rank_prefix') === '1';

        return response()->json([
            'applicable' => $applicable,
            'label' => $label,
            'hidden' => $hidden,
        ]);
    }

    public function setRankPrefix(Request $request): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_if(! $user, 403, 'Not authenticated.');
        abort_if((bool) $user->is_guest, 403, 'Guests cannot change settings.');

        $hidden = $request->boolean('hidden');

        DB::table('users_settings')->where('user_id', $user->id)->update([
            'hide_rank_prefix' => $hidden ? '1' : '0',
        ]);

        try {
            (new RconService())->setHideRankPrefix($user->id, $hidden);
        } catch (\Throwable $e) {
            // RCON down — the DB write above still persists it for the next login/chat.
        }

        return response()->json(['ok' => true, 'hidden' => $hidden]);
    }

    /**
     * @return array{0: bool, 1: string} [applicable, label]
     */
    private function prefixToggleFor(int $rank): array
    {
        return match ($rank) {
            2 => [true, 'Disable SC prefix'],
            3 => [true, 'Disable KOL prefix'],
            default => [false, ''],
        };
    }
}
