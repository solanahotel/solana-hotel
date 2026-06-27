<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Solana Hotel — Credit economy.
 *
 * Credits are granted through RCON (the emulator owns users.credits in memory for
 * online players; RCON handles both online and offline). Every grant is logged to
 * economy_credit_log (the net-change ledger) and capped per faucet per day.
 */
class EconomyService
{
    public function isMember(User $user): bool
    {
        $expire = (int) DB::table('users_settings')
            ->where('user_id', $user->id)
            ->value('club_expire_timestamp');

        return $expire > time();
    }

    public function multiplier(User $user): float
    {
        return $this->isMember($user) ? (float) config('economy.member_multiplier', 1.5) : 1.0;
    }

    private function today(): string
    {
        return Carbon::now()->toDateString();
    }

    /** Credits already claimed from a faucet today. */
    public function claimedToday(User $user, string $faucet): int
    {
        return (int) DB::table('economy_faucet_claims')
            ->where('user_id', $user->id)->where('faucet', $faucet)->where('claim_date', $this->today())
            ->value('amount');
    }

    /**
     * Grant raw credits via RCON + log to the ledger. Returns amount granted (0 on failure).
     * Use for non-capped grants (wheel, one-time grant). Faucets should use grantFaucet().
     */
    public function grantCredits(User $user, int $amount, string $source, ?string $ip = null, ?string $faucet = null): int
    {
        if ($amount <= 0) {
            return 0;
        }

        try {
            $rcon = new RconService();
            if (! $rcon->isConnected()) {
                Log::warning("Economy: RCON not connected; skipped granting {$amount} to user {$user->id} ({$source})");
                return 0;
            }
            $rcon->giveCredits($user, $amount);
        } catch (\Throwable $e) {
            Log::error("Economy: RCON giveCredits failed for user {$user->id}: ".$e->getMessage());
            return 0;
        }

        DB::table('economy_credit_log')->insert([
            'user_id' => $user->id, 'direction' => 'mint', 'amount' => $amount,
            'source' => $source, 'faucet' => $faucet, 'ip' => $ip, 'created_at' => now(),
        ]);

        return $amount;
    }

    /**
     * Grant a capped, member-multiplied faucet reward for today. Returns amount granted.
     * Respects the daily cap (both earn and cap scale by the member multiplier).
     */
    public function grantFaucet(User $user, string $faucet, ?int $rawAmount = null, ?string $ip = null): int
    {
        $cfg = config("economy.faucets.{$faucet}");
        if (! $cfg) {
            return 0;
        }

        $mult   = $this->multiplier($user);
        $earn   = (int) floor((($rawAmount ?? $cfg['amount']) * $mult));
        $cap    = (int) floor($cfg['cap'] * $mult);
        $remain = max(0, $cap - $this->claimedToday($user, $faucet));
        $grant  = min($earn, $remain);

        if ($grant <= 0) {
            return 0;
        }

        $granted = $this->grantCredits($user, $grant, $faucet, $ip, $faucet);
        if ($granted <= 0) {
            return 0;
        }

        // accumulate today's claim (upsert)
        DB::table('economy_faucet_claims')->upsert(
            [['user_id' => $user->id, 'faucet' => $faucet, 'claim_date' => $this->today(),
              'amount' => $granted, 'created_at' => now(), 'updated_at' => now()]],
            ['user_id', 'faucet', 'claim_date'],
            ['amount' => DB::raw("amount + {$granted}"), 'updated_at' => now()]
        );

        return $granted;
    }

    /** Daily Tasks ("quests") — the 6 tasks with completed/claimed status for today. */
    public function dailyTasks(User $user): array
    {
        $claimed = array_flip(
            DB::table('economy_daily_task_claims')
                ->where('user_id', $user->id)->where('claim_date', $this->today())
                ->pluck('task_key')->all()
        );

        $tasks = [];
        foreach (config('economy.daily_tasks', []) as $t) {
            $tasks[] = [
                'key'       => $t['key'],
                'label'     => $t['label'],
                'reward'    => $t['reward'],
                'completed' => $this->taskCompleted($user, $t['key']),
                'claimed'   => isset($claimed[$t['key']]),
            ];
        }
        return $tasks;
    }

    /** Claim a completed daily task → grants daily_quests credits (capped, member-multiplied). */
    public function claimTask(User $user, string $key, ?string $ip = null): array
    {
        $def = collect(config('economy.daily_tasks', []))->firstWhere('key', $key);
        if (! $def) {
            return ['status' => 'invalid'];
        }
        if (! $this->taskCompleted($user, $key)) {
            return ['status' => 'incomplete'];
        }

        // Claim-once-per-day (the unique row blocks double-claim / races).
        try {
            DB::table('economy_daily_task_claims')->insert([
                'user_id' => $user->id, 'task_key' => $key, 'claim_date' => $this->today(), 'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            return ['status' => 'claimed_already'];
        }

        $granted = $this->grantFaucet($user, 'daily_quests', (int) $def['reward'], $ip);
        return ['status' => 'granted', 'amount' => $granted];
    }

    /** Whether a task's objective is met today — derived from already-tracked economy data. */
    public function taskCompleted(User $user, string $key): bool
    {
        $today = $this->today();
        $uid = $user->id;

        return match ($key) {
            'login'   => DB::table('economy_login_streak')->where('user_id', $uid)->where('last_login_date', $today)->exists(),
            'wheel'   => DB::table('economy_wheel_spins')->where('user_id', $uid)->where('spin_date', $today)->exists(),
            'explore' => DB::table('economy_room_visits')->where('user_id', $uid)->where('visit_date', $today)->count() >= 3,
            'active'  => $this->claimedToday($user, 'active_time') > 0,
            'shopper' => DB::table('economy_credit_log')->where('user_id', $uid)->where('direction', 'burn')
                            ->where('source', 'like', 'catalog%')->whereDate('created_at', $today)->exists(),
            'earner'  => (int) DB::table('economy_credit_log')->where('user_id', $uid)->where('direction', 'mint')
                            ->whereNotNull('faucet')->whereDate('created_at', $today)->sum('amount') >= 100,
            default   => false,
        };
    }

    /**
     * Daily-login + streak + (first-time) new-player grant. Call once per login.
     * Returns a breakdown of what was granted.
     */
    public function handleLogin(User $user, ?string $ip = null): array
    {
        $result = ['new_player' => 0, 'daily_login' => 0, 'streak' => 0, 'streak_days' => 0];

        // One-time new-player grant
        $alreadyGranted = DB::table('economy_credit_log')
            ->where('user_id', $user->id)->where('source', 'starting_grant')->exists();
        if (! $alreadyGranted) {
            $result['new_player'] = $this->grantCredits($user, (int) config('economy.new_player_grant', 100), 'starting_grant', $ip);
        }

        // Daily login (flat, capped at base so once/day)
        $result['daily_login'] = $this->grantFaucet($user, 'daily_login', null, $ip);

        // Streak — once per day (the daily bonus amount climbs with the streak length)
        $result['streak_days'] = $this->updateStreak($user);
        if ($this->claimedToday($user, 'streak') === 0) {
            $step = (int) config('economy.streak.step', 10);
            $max  = (int) config('economy.streak.max', 50);
            $streakRaw = min($result['streak_days'] * $step, $max);
            $result['streak'] = $this->grantFaucet($user, 'streak', $streakRaw, $ip);
        }

        return $result;
    }

    /** Advance/reset the login streak; returns the (capped 1..5) streak day count. */
    private function updateStreak(User $user): int
    {
        $today = Carbon::now()->toDateString();
        $row = DB::table('economy_login_streak')->where('user_id', $user->id)->first();

        if (! $row) {
            DB::table('economy_login_streak')->insert([
                'user_id' => $user->id, 'current_streak' => 1, 'best_streak' => 1, 'last_login_date' => $today,
            ]);
            return 1;
        }

        if ($row->last_login_date === $today) {
            return min((int) $row->current_streak, 5); // already counted today
        }

        $yesterday = Carbon::now()->subDay()->toDateString();
        $streak = ($row->last_login_date === $yesterday) ? ((int) $row->current_streak + 1) : 1;

        DB::table('economy_login_streak')->where('user_id', $user->id)->update([
            'current_streak'  => $streak,
            'best_streak'     => max((int) $row->best_streak, $streak),
            'last_login_date' => $today,
        ]);

        return min($streak, 5);
    }
}
