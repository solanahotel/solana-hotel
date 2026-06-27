<?php

// Solana Hotel — on-chain configuration.
// SOL balance reads work today (only need an RPC + the wallet address we already store).
// The $HOTEL pieces activate automatically once the owner provides the mint/treasury below.

return [
    // RPC endpoint. Public mainnet by default; owner should swap in a paid RPC for reliability.
    'rpc_url' => env('SOLANA_RPC_URL', 'https://api.mainnet-beta.solana.com'),
    'network' => env('SOLANA_NETWORK', 'mainnet-beta'),

    // ---- $HOTEL token (owner to provide; see SOLANA_HOTEL_TOKEN_AND_EXCHANGE_SPEC.md §0) ----
    'hotel_mint'      => env('HOTEL_MINT', null),         // SPL mint / contract address
    'hotel_decimals'  => (int) env('HOTEL_DECIMALS', 9),  // SPL tokens are commonly 6 or 9
    'treasury_wallet' => env('HOTEL_TREASURY', null),     // receives the 5% fee, later burned

    // Landing-page DISPLAY contract address. Lets us announce the real CA on the website BEFORE the
    // token is deployed on mainnet, without activating it across balances/gate/marketplace (which need
    // a live, on-chain mint). Falls back to the real mint once set. Display-only — never used on-chain.
    'display_ca'      => env('HOTEL_DISPLAY_CA', null),

    // Access gate — admin-configurable, default 1,000 $HOTEL (owner policy: keep at 1,000).
    'access_gate_min' => (int) env('HOTEL_ACCESS_GATE', 1000),

    // Brief cache so UI refreshes / gate checks don't hammer the RPC (seconds).
    'balance_cache_ttl' => (int) env('SOLANA_BALANCE_CACHE_TTL', 30),

    // Display scaling for the in-client currency bar (which is integer-only): on-chain balances
    // are stored as balance × this factor in users_currency, and the client divides to show decimals.
    'display_scale' => 100, // 2 decimals

    /*
    |--------------------------------------------------------------------------
    | Solana Hotel Club (SC) — pay-with-SOL membership
    |--------------------------------------------------------------------------
    | Users pay real SOL to the treasury; the server validates the on-chain
    | transfer (read-only — we never hold any private key) before granting club.
    | All RPC happens server-side via 'rpc_url' above, so the Helius key is never
    | exposed to the browser. To move the RPC behind a custom domain later, change
    | SOLANA_RPC_URL in .env and run `php artisan config:clear` — nothing else.
    */
    'club' => [
        // Wallet that RECEIVES payments. Test wallet now; change SOLANA_CLUB_TREASURY anytime.
        'treasury'    => env('SOLANA_CLUB_TREASURY', 'GsJK1QGbwfq2Em5ZmxDrDFsdAKEW7TpGKejDyQ1RLdNQ'),

        // Commitment required before granting. 'finalized' = irreversible (safest).
        'commitment'  => env('SOLANA_CLUB_COMMITMENT', 'finalized'),

        // How long a created payment intent (and its locked SOL price) stays valid.
        'intent_ttl'  => (int) env('SOLANA_CLUB_INTENT_TTL', 900), // seconds (15 min)

        // Plans: months of SC and the USD price (paid in SOL at the locked rate).
        // 'days' = membership length granted (Habbo HC convention = 31-day months).
        'plans' => [
            '1'  => ['months' => 1,  'usd' => 20,  'days' => 31],
            '3'  => ['months' => 3,  'usd' => 50,  'days' => 93],
            '6'  => ['months' => 6,  'usd' => 80,  'days' => 186],
            '12' => ['months' => 12, 'usd' => 100, 'days' => 372],
        ],

        // SOL→USD price feed (Jupiter, server-side + cached). Manual fallback if it fails.
        'price' => [
            'source'      => env('SOLANA_PRICE_SOURCE', 'jupiter'),
            'sol_mint'    => 'So11111111111111111111111111111111111111112',
            'jupiter_url' => env('SOLANA_PRICE_JUPITER_URL', 'https://lite-api.jup.ag/price/v3'),
            'cache_ttl'   => (int) env('SOLANA_PRICE_CACHE_TTL', 60), // seconds
            // If >0, this fixed USD/SOL rate is used as a fallback when the feed is unreachable.
            'manual_usd'  => (float) env('SOLANA_PRICE_MANUAL_USD', 0),
            // Sanity bounds — a feed result outside this range is rejected (uses fallback).
            'min' => (float) env('SOLANA_PRICE_MIN', 1),
            'max' => (float) env('SOLANA_PRICE_MAX', 100000),
        ],
    ],

    // Draw-a-Badge: pay a flat amount of SOL per badge (reuses the club treasury + the same
    // on-chain intent/verify flow). 0.1 SOL by default.
    'badge' => [
        'price_sol'  => (float) env('SOLANA_BADGE_PRICE_SOL', 0.1),
        'intent_ttl' => (int) env('SOLANA_BADGE_INTENT_TTL', 900),
    ],
];
