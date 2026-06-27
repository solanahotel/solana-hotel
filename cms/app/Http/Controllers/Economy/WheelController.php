<?php

namespace App\Http\Controllers\Economy;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EconomyService;
use App\Services\RconService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class WheelController extends Controller
{
    // ---- session (website) ----------------------------------------------

    public function index()
    {
        return view('wheel', [
            'spunToday' => $this->spunToday(Auth::id()),
            'rewards'   => config('economy.wheel.rewards'),
        ]);
    }

    public function spin(Request $request, EconomyService $economy): JsonResponse
    {
        $user = Auth::user();
        $result = $this->doSpin($economy, $user, $this->isAdmin($user), $request->ip());
        return response()->json($result['body'], $result['status']);
    }

    // ---- token-authed (in-client iframe) --------------------------------

    /** Chrome-less view for the in-client panel (token-authed, no CMS session needed). */
    public function embed(Request $request)
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403, 'Invalid token');

        return view('wheel-embed', [
            'spunToday' => $this->isAdmin($user) ? false : $this->spunToday($user->id),
            'rewards'   => config('economy.wheel.rewards'),
            'token'     => $request->query('token'),
            'isAdmin'   => $this->isAdmin($user),
            'boxTiers'  => config('economy.wheel.box_tiers'),
            'boxPool'   => $this->resolveBoxPoolNames(),
        ]);
    }

    /** Resolve item_name → public_name for each box pool entry. */
    private function resolveBoxPoolNames(): array
    {
        $pool = config('economy.wheel.box_pool', []);
        $allNames = array_merge(...array_values($pool));
        $names = DB::table('items_base')
            ->whereIn('item_name', $allNames)
            ->pluck('public_name', 'item_name');

        $fmt = fn ($n) => ucwords(str_replace(['rare_', '_'], ['', ' '], $n));

        return array_map(
            fn ($items) => array_map(function ($n) use ($names, $fmt) {
                $pub = $names[$n] ?? '';
                // Fall back to formatted item_name if public_name is missing or identical to item_name
                if (!$pub || $pub === $n) $pub = $fmt($n);
                return ['item_name' => $n, 'public_name' => $pub];
            }, $items),
            $pool
        );
    }

    public function embedSpin(Request $request, EconomyService $economy): JsonResponse
    {
        $user = $this->tokenUser($request);
        abort_unless($user, 403, 'Invalid token');

        $result = $this->doSpin($economy, $user, $this->isAdmin($user), $request->ip());
        return response()->json($result['body'], $result['status']);
    }

    // ---- core spin -------------------------------------------------------

    /** Returns ['status' => int, 'body' => array]. $unlimited bypasses the once-per-day lock (admins). */
    private function doSpin(EconomyService $economy, User $user, bool $unlimited, string $ip): array
    {
        $today = Carbon::now()->toDateString();

        if (! $unlimited) {
            // Atomically claim today's spin (unique user_id+spin_date prevents double-spin).
            try {
                DB::table('economy_wheel_spins')->insert([
                    'user_id' => $user->id, 'spin_date' => $today, 'reward_kind' => 'pending', 'created_at' => now(),
                ]);
            } catch (\Throwable $e) {
                return ['status' => 429, 'body' => ['message' => 'You have already spun the wheel today. Come back tomorrow!']];
            }
        }

        $rewards = config('economy.wheel.rewards');
        $index = $this->weightedPickIndex($rewards, $economy->isMember($user));
        $reward = $rewards[$index];

        if ($reward['kind'] === 'credits') {
            $granted = $economy->grantCredits($user, (int) $reward['value'], 'wheel', $ip);
            $this->recordSpin($user->id, $today, ['reward_kind' => 'credits', 'credits' => $granted]);

            return ['status' => 200, 'body' => [
                'kind' => 'credits', 'amount' => $granted, 'index' => $index,
                'message' => "You won {$granted} Credits!",
            ]];
        }

        // Rare Item Box
        $tier = $this->weightedPickAssoc(config('economy.wheel.box_tiers'));
        $pool = config("economy.wheel.box_pool.{$tier}", []);
        $itemName = $pool ? $pool[random_int(0, count($pool) - 1)] : null;
        $baseId = $itemName ? DB::table('items_base')->where('item_name', $itemName)->value('id') : null;

        $delivered = false;
        if ($baseId) {
            try { (new RconService())->sendGift($user, (int) $baseId, "Solana Hotel — Rare Item Box ({$tier})"); $delivered = true; }
            catch (\Throwable $e) { $delivered = false; }
        }

        $bonus = 0;
        if (! $delivered) {
            $bonus = $economy->grantCredits($user, 100, 'wheel_box_fallback', $ip);
        }

        $this->recordSpin($user->id, $today, ['reward_kind' => 'box', 'box_tier' => $tier, 'box_item' => $itemName, 'credits' => $bonus]);

        return ['status' => 200, 'body' => [
            'kind' => 'box', 'tier' => $tier, 'item' => $itemName, 'delivered' => $delivered, 'index' => $index,
            'message' => $delivered
                ? "Rare Item Box: you won a {$tier} item ({$itemName})! Check your inventory."
                : "Rare Item Box ({$tier})! Item delivery pending — {$bonus} Credits awarded instead.",
        ]];
    }

    /** Upsert so admin re-spins (no lock row) and normal spins (pending row) both record cleanly. */
    private function recordSpin(int $userId, string $today, array $data): void
    {
        DB::table('economy_wheel_spins')->upsert(
            [array_merge(['user_id' => $userId, 'spin_date' => $today, 'created_at' => now()], $data)],
            ['user_id', 'spin_date'],
            array_keys($data)
        );
    }

    private function spunToday(int $userId): bool
    {
        return DB::table('economy_wheel_spins')
            ->where('user_id', $userId)->where('spin_date', Carbon::now()->toDateString())
            ->where('reward_kind', '!=', 'pending')->exists();
    }

    private function isAdmin(User $user): bool
    {
        return (int) $user->rank >= (int) (setting('min_staff_rank') ?: 4);
    }

    private function tokenUser(Request $request): ?User
    {
        $token = $request->input('token') ?: $request->query('token');
        // Guests resolve for VIEW; the BlockGuestActions middleware blocks embedSpin.
        return $token ? User::where('web_token', $token)->first() : null;
    }

    /** Weighted pick → returns the chosen reward's index. */
    private function weightedPickIndex(array $rewards, bool $member): int
    {
        $key = $member ? 'member' : 'regular';
        $total = array_sum(array_column($rewards, $key));
        $roll = random_int(1, max(1, $total));
        $acc = 0;
        foreach ($rewards as $i => $r) {
            $acc += $r[$key];
            if ($roll <= $acc) {
                return $i;
            }
        }
        return 0;
    }

    private function weightedPickAssoc(array $map): string
    {
        $total = array_sum($map);
        $roll = random_int(1, max(1, $total));
        $acc = 0;
        foreach ($map as $name => $weight) {
            $acc += $weight;
            if ($roll <= $acc) {
                return $name;
            }
        }
        return array_key_first($map);
    }
}
