<?php

namespace App\Http\Controllers\Economy;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Serves the live per-model room mint stock to the in-client "Create room" popup.
 * Each model is a limited mint of config('economy.room_stock.limit') (default 20); `sold` is the
 * permanent counter in room_model_stock (incremented by the emulator on every successful create).
 *
 * Response: { "limit": 20, "sold": { "a": 8, "i": 2, ... } } keyed by the SHORT model name the
 * client uses (the "model_" prefix is stripped). A model with no row is simply absent (0 sold).
 */
class RoomStockController extends EmbedController
{
    public function stock(Request $request): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) {
            return response()->json(['message' => 'Invalid token'], 403);
        }

        $limit = (int) config('economy.room_stock.limit', 20);

        $sold = [];
        foreach (DB::table('room_model_stock')->get(['model', 'sold']) as $row) {
            $name = str_starts_with($row->model, 'model_') ? substr($row->model, 6) : $row->model;
            $sold[$name] = (int) $row->sold;
        }

        return response()->json([
            'limit' => $limit,
            'sold'  => (object) $sold, // force a JSON object even when empty
        ]);
    }
}
