<?php

// Solana Hotel — Credit economy configuration.
// All amounts are tunable starting points (per the Economy spec). Caps reset daily
// (calendar day). Membership multiplier applies to BOTH earned amount and cap.

return [
    'member_multiplier' => 1.5,

    // One-time grant for a brand-new account (replaces start_credits, which is now 0).
    // NOTE: spec wants this gated on "verified wallet meeting the access gate". The
    // access gate is crypto-blocked (no $HOTEL mint yet), so for now it fires on first
    // login. When the gate goes live, guard this with the gate check.
    'new_player_grant' => 100,

    // Faucets: base earn + base daily cap (member values are these × member_multiplier).
    'faucets' => [
        'daily_login' => ['amount' => 50, 'cap' => 50],   // flat, once/day
        'streak'       => ['amount' => 10, 'cap' => 50],   // +10/day, climbs to +50 on a 5-day streak
        'daily_quests' => ['amount' => 10, 'cap' => 60],   // 6 daily tasks × 10 (claimed on the Quests page)
        'active_time'   => ['amount' => 10, 'cap' => 30],  // 10cr per 30-min active window (Nitro heartbeat)
        'visit_rooms'   => ['amount' => 4,  'cap' => 20],  // 4cr per unique room visited/day
        // 'room_visitors' removed by request — owners no longer earn passive credits for visitors.
    ],

    // Daily Tasks ("quests") — 6/day, +10 each. Objectives auto-complete from data the economy
    // already tracks; each is claimed once/day (the overall daily_quests cap bounds the total).
    'daily_tasks' => [
        ['key' => 'login',   'label' => 'Log in to the hotel today',            'reward' => 10],
        ['key' => 'wheel',   'label' => 'Spin the Daily Wheel',                 'reward' => 10],
        ['key' => 'explore', 'label' => 'Visit 3 different rooms',              'reward' => 10],
        ['key' => 'active',  'label' => 'Stay active in a room for 30 minutes', 'reward' => 10],
        ['key' => 'shopper', 'label' => 'Buy an item from the catalog',         'reward' => 10],
        ['key' => 'earner',  'label' => 'Earn 100 Credits from activities',     'reward' => 10],
    ],

    'streak' => [
        'step' => 10,   // +10 per consecutive day
        'max'  => 50,   // caps at +50 (5-day streak), maintained while unbroken
    ],

    // Daily Wheel — one free spin/day. Weighted odds; members get better odds.
    'wheel' => [
        'rewards' => [
            // kind, value, regular weight, member weight
            ['kind' => 'credits', 'value' => 10,  'regular' => 35, 'member' => 25],
            ['kind' => 'credits', 'value' => 25,  'regular' => 30, 'member' => 28],
            ['kind' => 'credits', 'value' => 50,  'regular' => 20, 'member' => 25],
            ['kind' => 'credits', 'value' => 100, 'regular' => 12, 'member' => 17],
            ['kind' => 'box',     'value' => 0,   'regular' => 3,  'member' => 5],
        ],
        // Rare Item Box internal table (tier => weight).
        'box_tiers' => [
            'uncommon'  => 60,
            'rare'      => 30,
            'very_rare' => 9,
            'legendary' => 1,
        ],
        // Rotating pool of catalog item_base ids per tier (rotated seasonally).
        // Seeded with safe defaults that exist in items_base; tune freely.
        'box_pool' => [
            'uncommon'  => ['rare_dragonlamp', 'rare_fan', 'rare_icecream'],
            'rare'      => ['rare_fountain', 'rare_elephant_statue', 'rare_parasol'],
            'very_rare' => ['rare_daffodil_rug', 'rare_snowrug', 'rare_moonrug'],
            'legendary' => ['throne'],
        ],
    ],

    /*
    | Slot machine (the room_gh15_cab1 arcade cabinet).
    | Server-authoritative 3-reel slot, single payline (the 3 centre symbols).
    | Win on 3-of-a-kind, plus a smaller payout on exactly-two-of-a-kind.
    | payout (credits) = floor(bet * multiplier). House-favoured ~85% RTP (a credit sink).
    | RTP is driven entirely by `weight` (per-reel pick weight) + the multipliers, so
    | retuning is data-only. Each reel is independent and uses the same weighted strip.
    */
    'slots' => [
        'bets' => [5, 10, 50, 100],

        // Ordered low -> high. `icon` = furni icon basename served from the icon host
        // (also copied to public/assets/slots/<icon>.png for stability).
        'symbols' => [
            ['key' => 'duck',       'label' => 'Duck',        'icon' => 'duck',              'weight' => 30, 'two' => 0.5,  'three' => 3],
            ['key' => 'coin',       'label' => 'Gold Coin',   'icon' => 'CF_10_coin_gold',   'weight' => 24, 'two' => 0.75, 'three' => 5],
            ['key' => 'goldbar',    'label' => 'Gold Bar',    'icon' => 'CF_50_goldbar',     'weight' => 18, 'two' => 1,    'three' => 10],
            ['key' => 'dragonlamp', 'label' => 'Dragon Lamp', 'icon' => 'rare_dragonlamp_0', 'weight' => 14, 'two' => 2,    'three' => 22],
            ['key' => 'throne',     'label' => 'Throne',      'icon' => 'throne',            'weight' => 9,  'two' => 3.5,  'three' => 60],
            ['key' => 'trophy',     'label' => 'Trophy',      'icon' => 'prizetrophy7_1',    'weight' => 5,  'two' => 7,    'three' => 300],
        ],
    ],

    // Room layouts are a limited mint: only this many of each model may EVER be created
    // (permanent — deleting a room does not free a slot). The authoritative counter lives in
    // room_model_stock.sold; the emulator (RequestCreateRoomEvent.MODEL_STOCK_LIMIT) enforces it
    // and MUST be kept in sync with this value.
    'room_stock' => [
        'limit' => 20,
    ],
];
