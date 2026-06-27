<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Writes to the marketplace_logs unified audit table (spec §8).
 * All parameters beyond event_type and section are optional — pass only what's known.
 */
class MarketplaceLogger
{
    public static function log(
        string  $eventType,
        string  $section,
        array   $data = []
    ): void {
        try {
            DB::table('marketplace_logs')->insert(array_merge([
                'event_type'   => $eventType,
                'section'      => $section,
                'seller_id'    => null,
                'buyer_id'     => null,
                'listing_id'   => null,
                'base_item_id' => null,
                'credit_amount'=> 0,
                'hotel_amount' => 0,
                'fee_amount'   => 0,
                'fee_currency' => null,
                'seller_ip'    => null,
                'buyer_ip'     => null,
                'tx_signature' => null,
                'status'       => 'completed',
                'created_at'   => now(),
                'completed_at' => null,
            ], $data));
        } catch (\Throwable) {
            // Non-fatal — never let logging break a transaction
        }
    }
}
