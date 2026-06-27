<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Aggregates the credit ledger into one row per day (the net-change "central-bank lever").
 * Run on a daily schedule, or with --days=N to backfill recent days.
 */
class EconomyAggregateStats extends Command
{
    protected $signature = 'economy:aggregate-stats {--days=2 : How many recent days to (re)compute}';

    protected $description = 'Aggregate economy_credit_log into economy_daily_stats (minted/burned/net_change/active_players)';

    public function handle(): int
    {
        $days = max(1, (int) $this->option('days'));

        for ($i = 0; $i < $days; $i++) {
            $date = Carbon::now()->subDays($i)->toDateString();

            $row = DB::table('economy_credit_log')
                ->whereDate('created_at', $date)
                ->selectRaw("
                    COALESCE(SUM(CASE WHEN direction='mint' THEN amount END),0) AS minted,
                    COALESCE(SUM(CASE WHEN direction='burn' THEN amount END),0) AS burned,
                    COUNT(DISTINCT user_id) AS active_players
                ")->first();

            $minted = (int) $row->minted;
            $burned = (int) $row->burned;

            DB::table('economy_daily_stats')->upsert([
                ['stat_date' => $date, 'minted' => $minted, 'burned' => $burned,
                 'net_change' => $minted - $burned, 'active_players' => (int) $row->active_players,
                 'updated_at' => now()],
            ], ['stat_date'], ['minted', 'burned', 'net_change', 'active_players', 'updated_at']);

            $this->info("{$date}: minted={$minted} burned={$burned} net=".($minted - $burned)." players={$row->active_players}");
        }

        return self::SUCCESS;
    }
}
