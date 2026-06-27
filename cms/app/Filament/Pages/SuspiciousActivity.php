<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SuspiciousActivity extends Page
{
    protected string $view = 'filament.pages.suspicious-activity';

    protected static string|\UnitEnum|null $navigationGroup = 'Economy';

    protected static ?string $navigationLabel = 'Suspicious Activity';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-exclamation';

    protected static ?int $navigationSort = 99;

    public static function canAccess(): bool
    {
        return auth()->check() && auth()->user()->rank >= 6;
    }

    public function getViewData(): array
    {
        $today     = Carbon::now()->toDateString();
        $weekAgo   = Carbon::now()->subDays(7)->toDateString();

        // ── High earners (top 15 by credits minted today) ────────────────
        $topEarners = DB::table('economy_credit_log as l')
            ->join('users as u', 'u.id', '=', 'l.user_id')
            ->where('l.direction', 'mint')
            ->whereDate('l.created_at', $today)
            ->groupBy('l.user_id', 'u.username')
            ->selectRaw('l.user_id, u.username, SUM(l.amount) as total_earned, COUNT(*) as tx_count')
            ->orderByDesc('total_earned')
            ->limit(15)
            ->get();

        // ── Multi-IP accounts (same user, different seller IPs in marketplace_logs) ─
        $multiIp = DB::table('marketplace_logs')
            ->whereNotNull('seller_ip')
            ->whereBetween('created_at', ["{$weekAgo} 00:00:00", now()])
            ->groupBy('seller_id')
            ->havingRaw('COUNT(DISTINCT seller_ip) > 1')
            ->selectRaw('seller_id, COUNT(DISTINCT seller_ip) as ip_count, COUNT(*) as tx_count')
            ->orderByDesc('ip_count')
            ->limit(15)
            ->get()
            ->map(function ($r) {
                $r->username = DB::table('users')->where('id', $r->seller_id)->value('username') ?? '?';
                return $r;
            });

        // ── Rapid new-account credit farming (accounts < 7 days old with high earnings) ─
        $newAccFarmers = DB::table('users as u')
            ->join('economy_credit_log as l', 'l.user_id', '=', 'u.id')
            ->where('l.direction', 'mint')
            ->whereRaw("DATE(u.account_created) >= ?", [$weekAgo])
            ->whereDate('l.created_at', '>=', $weekAgo)
            ->groupBy('u.id', 'u.username', 'u.account_created')
            ->selectRaw('u.id, u.username, u.account_created, SUM(l.amount) as total_earned')
            ->havingRaw('SUM(l.amount) > 500')
            ->orderByDesc('total_earned')
            ->limit(10)
            ->get();

        // ── Marketplace credit funneling (buyers who resell to the same seller) ─
        $circularTrades = DB::table('marketplace_logs as a')
            ->join('marketplace_logs as b', function ($j) {
                $j->on('a.buyer_id', '=', 'b.seller_id')
                  ->on('b.buyer_id', '=', 'a.seller_id');
            })
            ->where('a.event_type', 'buy')
            ->where('b.event_type', 'buy')
            ->where('a.section', 'item_market')
            ->where('b.section', 'item_market')
            ->where('a.created_at', '>=', "{$weekAgo} 00:00:00")
            ->selectRaw('a.seller_id, a.buyer_id, COUNT(*) as round_trips, SUM(a.credit_amount) as total_credits')
            ->groupBy('a.seller_id', 'a.buyer_id')
            ->havingRaw('COUNT(*) >= 2')
            ->orderByDesc('total_credits')
            ->limit(10)
            ->get()
            ->map(function ($r) {
                $r->seller = DB::table('users')->where('id', $r->seller_id)->value('username') ?? '?';
                $r->buyer  = DB::table('users')->where('id', $r->buyer_id)->value('username') ?? '?';
                return $r;
            });

        // ── Daily economy overview ─────────────────────────────────────────
        $todayStats = DB::table('credit_economy_stats')->where('stat_date', $today)->first();

        return compact('topEarners', 'multiIp', 'newAccFarmers', 'circularTrades', 'todayStats', 'today');
    }
}
