<?php

namespace App\Http\Controllers\Economy;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminFurniController extends EmbedController
{
    /**
     * Permanently delete a furniture item from the hotel.
     *
     * The Nitro client already triggered OBJECT_PICKUP before calling this endpoint,
     * so the emulator has already removed the item from the room and broadcast the
     * removal packet to all clients. We just need to hard-delete the DB row so the
     * item doesn't reappear in the admin's inventory.
     */
    public function deleteFurni(Request $request): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);
        if ((int) $user->rank < 6) return response()->json(['error' => 'Forbidden'], 403);

        $itemId = (int) $request->input('item_id');
        if ($itemId <= 0) return response()->json(['error' => 'Invalid item_id'], 422);

        $deleted = DB::table('items')->where('id', $itemId)->delete();
        if (!$deleted) return response()->json(['error' => 'Item not found'], 404);

        DB::table('economy_credit_log')->insert([
            'user_id'    => $user->id,
            'direction'  => 'burn',
            'amount'     => 0,
            'source'     => 'admin_delete',
            'faucet'     => null,
            'ip'         => $request->ip(),
            'created_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }
}
