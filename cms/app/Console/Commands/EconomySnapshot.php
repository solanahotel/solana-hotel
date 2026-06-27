<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class EconomySnapshot extends Command
{
    protected $signature   = 'economy:snapshot {--date= : Date to snapshot (YYYY-MM-DD, defaults to today)}';
    protected $description = 'Write a daily credit-economy stats row (total supply, minted, burned, net change, active players)';

    public function handle(): int
    {
        $date  = $this->option('date') ?: Carbon::now()->toDateString();
        $start = "{$date} 00:00:00";
        $end   = "{$date} 23:59:59";

        $minted  = (int) DB::table('economy_credit_log')
            ->where('direction', 'mint')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount');

        $burned  = (int) DB::table('economy_credit_log')
            ->where('direction', 'burn')
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount');

        $totalSupply = (int) DB::table('users')->sum('credits');

        $activePlayers = (int) DB::table('economy_credit_log')
            ->whereBetween('created_at', [$start, $end])
            ->distinct('user_id')
            ->count('user_id');

        DB::table('credit_economy_stats')->upsert([
            [
                'stat_date'     => $date,
                'total_supply'  => $totalSupply,
                'minted_today'  => $minted,
                'burned_today'  => $burned,
                'net_change'    => $minted - $burned,
                'active_players'=> $activePlayers,
                'created_at'    => now(),
            ]
        ], ['stat_date'], ['total_supply','minted_today','burned_today','net_change','active_players']);

        $this->info("Economy snapshot for {$date}: supply={$totalSupply} minted={$minted} burned={$burned} net=" . ($minted - $burned) . " players={$activePlayers}");

        return self::SUCCESS;
    }
}
