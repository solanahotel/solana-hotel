<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Solana Hotel — on-chain reads (non-custodial; read-only).
 *
 * Reads the wallet's native SOL balance and (once the $HOTEL mint is configured)
 * its $HOTEL SPL balance via JSON-RPC, with brief caching. Powers the access gate
 * and the SOL/$HOTEL currency display. No keys, no signing here.
 */
class SolanaService
{
    private function rpc(string $method, array $params): mixed
    {
        $url = config('solana.rpc_url');
        try {
            $res = Http::timeout(6)->acceptJson()->post($url, [
                'jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params,
            ]);
            if (! $res->ok()) {
                Log::warning("Solana RPC {$method} HTTP {$res->status()}");
                return null;
            }
            return $res->json('result');
        } catch (\Throwable $e) {
            Log::warning("Solana RPC {$method} failed: ".$e->getMessage());
            return null;
        }
    }

    /** Native SOL balance for a wallet (null on RPC failure). Cached briefly. */
    public function getSolBalance(string $wallet): ?float
    {
        if ($wallet === '') {
            return null;
        }
        return Cache::remember("sol_balance:{$wallet}", config('solana.balance_cache_ttl', 30), function () use ($wallet) {
            $result = $this->rpc('getBalance', [$wallet]);
            if (! isset($result['value'])) {
                return null;
            }
            return ((int) $result['value']) / 1_000_000_000; // lamports → SOL
        });
    }

    /** $HOTEL SPL balance for a wallet. Returns null if the mint isn't configured yet, or on failure. */
    public function getHotelBalance(string $wallet): ?float
    {
        $mint = config('solana.hotel_mint');
        if ($wallet === '' || empty($mint)) {
            return null; // mint not provided yet — activates automatically once set
        }
        return Cache::remember("hotel_balance:{$wallet}:{$mint}", config('solana.balance_cache_ttl', 30), function () use ($wallet, $mint) {
            $result = $this->rpc('getTokenAccountsByOwner', [
                $wallet,
                ['mint' => $mint],
                ['encoding' => 'jsonParsed'],
            ]);
            if (! isset($result['value']) || ! is_array($result['value'])) {
                return null;
            }
            $total = 0.0;
            foreach ($result['value'] as $acct) {
                $amount = $acct['account']['data']['parsed']['info']['tokenAmount']['uiAmount'] ?? 0;
                $total += (float) $amount;
            }
            return $total;
        });
    }

    /** Access gate: holds ≥ threshold $HOTEL. Inactive (always true) until the mint is configured. */
    public function meetsAccessGate(string $wallet): bool
    {
        if (empty(config('solana.hotel_mint'))) {
            return true; // gate not enforceable until $HOTEL exists
        }
        $balance = $this->getHotelBalance($wallet);
        return $balance !== null && $balance >= (float) config('solana.access_gate_min', 1000);
    }

    /**
     * Mirror the wallet's live SOL/$HOTEL balances into users_currency so the in-game client
     * shows them (type 0 = SOL, type 5 = $HOTEL), scaled by display_scale for decimal display.
     * Call on login (before the client connects). Skips writes the RPC couldn't resolve.
     */
    public function syncBalancesToCurrency(User $user): void
    {
        if (empty($user->wallet_address)) {
            return;
        }
        $scale = (int) config('solana.display_scale', 100);

        $sol = $this->getSolBalance($user->wallet_address);
        if ($sol !== null) {
            $this->setCurrency($user->id, 0, (int) round($sol * $scale));
        }

        $hotel = $this->getHotelBalance($user->wallet_address);
        if ($hotel !== null) {
            $this->setCurrency($user->id, 5, (int) round($hotel * $scale));
        }
    }

    private function setCurrency(int $userId, int $type, int $amount): void
    {
        // users_currency.amount is a signed INT, and the Habbo activity-points protocol that powers
        // the in-client currency bar is int32 — so a large holder (e.g. a treasury/whale wallet with
        // tens of millions of $HOTEL × display_scale) would overflow the column and 500 the login /
        // client-launch balance sync. Clamp to the int32 range. This only caps the DISPLAY mirror;
        // the on-chain balance stays the source of truth for all payment/gate logic (never read here).
        $amount = max(0, min($amount, 2147483647));

        DB::table('users_currency')->upsert(
            [['user_id' => $userId, 'type' => $type, 'amount' => $amount]],
            ['user_id', 'type'],
            ['amount' => $amount]
        );
    }

    /* ============================================================
     |  Solana Hotel Club (SC) — pay-with-SOL: price + verification
     |  All RPC is server-side here; the Helius key never leaves the server.
     * ============================================================ */

    /** Live SOL→USD price (cached). Falls back to a configured manual rate; null if neither works. */
    public function getSolUsdPrice(): ?float
    {
        $cfg = config('solana.club.price');
        $price = Cache::remember('sol_usd_price', (int) ($cfg['cache_ttl'] ?? 60), function () use ($cfg) {
            try {
                if (($cfg['source'] ?? 'jupiter') === 'jupiter') {
                    // Jupiter price v3 (lite-api): { "<mint>": { "usdPrice": <float>, ... } }
                    $res = Http::timeout(6)->acceptJson()->get($cfg['jupiter_url'], ['ids' => $cfg['sol_mint']]);
                    $p = $res->ok() ? (float) ($res->json("{$cfg['sol_mint']}.usdPrice") ?? 0) : 0;
                    if ($p > 0) return $p;
                }
            } catch (\Throwable $e) {
                Log::warning('SOL price feed failed: '.$e->getMessage());
            }
            return 0.0;
        });

        // Reject feed values outside sanity bounds, then fall back to the manual rate if set.
        if ($price >= (float) $cfg['min'] && $price <= (float) $cfg['max']) {
            return $price;
        }
        Cache::forget('sol_usd_price'); // don't cache a bad value
        // Apply the same sanity bounds to the manual fallback so a misconfigured tiny rate can't make
        // the required SOL ~0 (effectively free SC). An out-of-bounds manual rate yields no price.
        $manual = (float) ($cfg['manual_usd'] ?? 0);
        return ($manual >= (float) $cfg['min'] && $manual <= (float) $cfg['max']) ? $manual : null;
    }

    /** Convert a USD amount into lamports at the current SOL price. Returns null if no price. */
    public function usdToLamports(float $usd): ?array
    {
        $price = $this->getSolUsdPrice();
        if ($price === null || $price <= 0) {
            return null;
        }
        $sol = $usd / $price;
        $lamports = (int) ceil($sol * 1_000_000_000);
        return ['lamports' => $lamports, 'sol' => $sol, 'price' => $price];
    }

    /** A recent blockhash for the client to build its transfer (non-sensitive). */
    public function getLatestBlockhash(): ?string
    {
        $result = $this->rpc('getLatestBlockhash', [['commitment' => 'finalized']]);
        return $result['value']['blockhash'] ?? null;
    }

    /**
     * The token program that owns a mint — standard SPL Token (Tokenkeg...) or Token-2022 (TokenzQd...).
     * The client must build ATA + transfer instructions against the correct program or the tx fails.
     * Cached for an hour (a mint never changes its program). Falls back to standard SPL on RPC failure.
     */
    public function getTokenProgram(string $mint): string
    {
        if ($mint === '') {
            return 'TokenkegQfeZyiNwAJbNbGKPFXCWuBvf9Ss623VQ5DA';
        }
        return Cache::remember("token_program:{$mint}", 3600, function () use ($mint) {
            $result = $this->rpc('getAccountInfo', [$mint, ['encoding' => 'jsonParsed']]);
            $owner = $result['value']['owner'] ?? null;
            return $owner ?: 'TokenkegQfeZyiNwAJbNbGKPFXCWuBvf9Ss623VQ5DA';
        });
    }

    /**
     * The mint's on-chain decimals (cached). Used to convert human prices → raw base units, so a
     * token switch can't silently mis-scale amounts. Falls back to the configured value on failure.
     */
    public function getMintDecimals(string $mint): int
    {
        if ($mint === '') {
            return (int) config('solana.hotel_decimals', 6);
        }
        return Cache::remember("mint_decimals:{$mint}", 3600, function () use ($mint) {
            $result = $this->rpc('getTokenSupply', [$mint]);
            $decimals = $result['value']['decimals'] ?? null;
            return is_int($decimals) ? $decimals : (int) config('solana.hotel_decimals', 6);
        });
    }

    /**
     * STRICT mint validation (no fallbacks) — for the token-switch command. Returns
     * ['program'=>..., 'decimals'=>int] only for a real, initialized SPL/Token-2022 *mint* account;
     * null for anything else (a wallet, a token account, a non-existent or garbage address).
     */
    public function getMintInfo(string $mint): ?array
    {
        if ($mint === '' || !$this->isValidPubkey($mint)) {
            return null;
        }
        $result = $this->rpc('getAccountInfo', [$mint, ['encoding' => 'jsonParsed']]);
        $value = $result['value'] ?? null;
        if (!is_array($value)) {
            return null; // account does not exist on-chain
        }
        $owner = $value['owner'] ?? '';
        $tokenPrograms = ['TokenkegQfeZyiNwAJbNbGKPFXCWuBvf9Ss623VQ5DA', 'TokenzQdBNbLqP5VEhdkAS6EPFLC1PHnBqCXEpPxuEb'];
        if (!in_array($owner, $tokenPrograms, true)) {
            return null; // not owned by a token program (e.g. a wallet / system account)
        }
        $parsed = $value['data']['parsed'] ?? null;
        if (!is_array($parsed) || ($parsed['type'] ?? '') !== 'mint') {
            return null; // owned by a token program but not a mint (e.g. a token account)
        }
        $decimals = $parsed['info']['decimals'] ?? null;
        if (!is_int($decimals)) {
            return null;
        }
        return ['program' => $owner, 'decimals' => $decimals];
    }

    /** Signatures that reference a given account (Solana Pay style discovery). */
    private function getSignaturesForReference(string $reference): array
    {
        $result = $this->rpc('getSignaturesForAddress', [$reference, ['limit' => 10]]);
        return is_array($result) ? $result : [];
    }

    /** Fetch a parsed transaction at the configured commitment. Null if not yet visible/finalized. */
    private function getParsedTransaction(string $signature): ?array
    {
        $commitment = config('solana.club.commitment', 'finalized');
        $result = $this->rpc('getTransaction', [
            $signature,
            ['encoding' => 'jsonParsed', 'commitment' => $commitment, 'maxSupportedTransactionVersion' => 0],
        ]);
        return is_array($result) ? $result : null;
    }

    /**
     * Validate a club payment fully on-chain (read-only). Binds the payment to the intent via:
     *   - reference pubkey present in the tx (one intent ↔ one payment)
     *   - transfer to the exact treasury of ≥ required lamports
     *   - payer == the buyer's stored wallet
     *   - finalized + no error
     *
     * Returns: ['status' => 'pending'|'valid'|'invalid', 'signature' => ?, 'reason' => ?]
     *   'pending' = not yet found/finalized (client should keep polling).
     */
    public function verifyClubPayment(object $intent): array
    {
        $sigs = $this->getSignaturesForReference($intent->reference);
        if (empty($sigs)) {
            return ['status' => 'pending', 'reason' => 'no transaction referencing intent yet'];
        }

        foreach ($sigs as $entry) {
            $signature = $entry['signature'] ?? null;
            if (!$signature) continue;
            if (!empty($entry['err'])) continue; // failed tx on chain — ignore

            $tx = $this->getParsedTransaction($signature);
            if ($tx === null) {
                // Found a signature but it isn't finalized yet — keep waiting.
                return ['status' => 'pending', 'signature' => $signature, 'reason' => 'awaiting finalization'];
            }

            if (!empty($tx['meta']['err'])) {
                continue; // transaction errored
            }

            $message     = $tx['transaction']['message'] ?? [];
            $accountKeys = array_map(
                fn ($k) => is_array($k) ? ($k['pubkey'] ?? '') : $k,
                $message['accountKeys'] ?? []
            );

            // reference must be present (binds this tx to this intent)
            if (!in_array($intent->reference, $accountKeys, true)) {
                continue;
            }

            // find a System transfer to the treasury of >= required lamports, paid by the buyer
            $instructions = $message['instructions'] ?? [];
            foreach ($instructions as $ix) {
                if (($ix['program'] ?? '') !== 'system') continue;
                $info = $ix['parsed']['info'] ?? null;
                $type = $ix['parsed']['type'] ?? '';
                if ($type !== 'transfer' || !$info) continue;

                $dest    = $info['destination'] ?? '';
                $source  = $info['source'] ?? '';
                $lamports = (int) ($info['lamports'] ?? 0);

                if ($dest === $intent->treasury
                    && $source === $intent->wallet_address
                    && $lamports >= (int) $intent->sol_lamports) {
                    return ['status' => 'valid', 'signature' => $signature];
                }
            }
            // tx referenced our intent but didn't contain a valid transfer → reject this one
            return ['status' => 'invalid', 'signature' => $signature, 'reason' => 'no matching transfer (amount/dest/payer)'];
        }

        return ['status' => 'pending', 'reason' => 'no finalized matching transaction yet'];
    }

    /**
     * Validate an on-chain $HOTEL marketplace payment fully on-chain (read-only). Binds to the intent:
     *   - reference pubkey present in the tx (one intent ↔ one payment)
     *   - seller's $HOTEL balance increased by ≥ seller_raw (owner = seller_wallet, mint = $HOTEL)
     *   - treasury's $HOTEL balance increased by ≥ fee_raw  (owner = treasury,     mint = $HOTEL)
     *   - finalized + no error
     *
     * Owner + mint + amount are all read from the transaction's own pre/postTokenBalances, so a
     * forged client cannot lie about recipients or amounts. The caller enforces replay protection
     * (unique tx_signature) and atomic listing state.
     *
     * Returns ['status' => 'pending'|'valid'|'invalid', 'signature' => ?, 'reason' => ?]
     */
    public function verifyHotelMarketPayment(object $intent): array
    {
        $sigs = $this->getSignaturesForReference($intent->reference);
        if (empty($sigs)) {
            return ['status' => 'pending', 'reason' => 'no transaction referencing intent yet'];
        }

        foreach ($sigs as $entry) {
            $signature = $entry['signature'] ?? null;
            if (!$signature) continue;
            if (!empty($entry['err'])) continue; // failed tx on chain — ignore

            $tx = $this->getParsedTransaction($signature);
            if ($tx === null) {
                return ['status' => 'pending', 'signature' => $signature, 'reason' => 'awaiting finalization'];
            }
            if (!empty($tx['meta']['err'])) {
                continue;
            }

            $message     = $tx['transaction']['message'] ?? [];
            $accountKeys = array_map(
                fn ($k) => is_array($k) ? ($k['pubkey'] ?? '') : $k,
                $message['accountKeys'] ?? []
            );

            // reference must be present (binds this tx to this intent)
            if (!in_array($intent->reference, $accountKeys, true)) {
                continue;
            }

            // Verify the on-chain balance deltas: seller got ≥95%, treasury got ≥5%, of the $HOTEL mint.
            $sellerDelta   = $this->tokenDelta($tx, $intent->seller_wallet, $intent->mint);
            $treasuryDelta = $this->tokenDelta($tx, $intent->treasury, $intent->mint);

            if (bccomp($sellerDelta, (string) $intent->seller_raw, 0) >= 0
                && bccomp($treasuryDelta, (string) $intent->fee_raw, 0) >= 0) {
                return ['status' => 'valid', 'signature' => $signature];
            }

            // tx referenced our intent but didn't pay the right recipients/amounts → reject this one
            return ['status' => 'invalid', 'signature' => $signature, 'reason' => 'payment amounts/recipients do not match the listing'];
        }

        return ['status' => 'pending', 'reason' => 'no finalized matching transaction yet'];
    }

    /**
     * Net raw token-amount increase for (owner, mint) within a parsed tx, computed from the tx's
     * own pre/postTokenBalances (base units, as strings via bcmath). A freshly-created ATA simply
     * has no pre entry (counts as 0). Returns a decimal string.
     */
    private function tokenDelta(array $tx, string $owner, string $mint): string
    {
        $sum = function (array $balances) use ($owner, $mint): string {
            $total = '0';
            foreach ($balances as $b) {
                if (($b['owner'] ?? '') !== $owner) continue;
                if (($b['mint'] ?? '') !== $mint) continue;
                $total = bcadd($total, (string) ($b['uiTokenAmount']['amount'] ?? '0'), 0);
            }
            return $total;
        };
        $pre  = $sum($tx['meta']['preTokenBalances'] ?? []);
        $post = $sum($tx['meta']['postTokenBalances'] ?? []);
        return bcsub($post, $pre, 0);
    }

    /** Generate a unique Solana Pay reference (random 32-byte pubkey, base58). Never signs anything. */
    public function newReference(): string
    {
        return $this->base58Encode(random_bytes(32));
    }

    /** Strict base58 (Bitcoin alphabet) validity check for an address. */
    public function isValidPubkey(string $input): bool
    {
        $decoded = $this->base58Decode($input);
        return $decoded !== null && strlen($decoded) === 32;
    }

    private function base58Encode(string $bytes): string
    {
        $alphabet = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
        $num = array_values(unpack('C*', $bytes));
        $zeros = 0;
        while ($zeros < count($num) && $num[$zeros] === 0) $zeros++;

        $digits = [0];
        foreach ($num as $b) {
            $carry = $b;
            for ($i = 0; $i < count($digits); $i++) {
                $carry += $digits[$i] << 8;
                $digits[$i] = $carry % 58;
                $carry = intdiv($carry, 58);
            }
            while ($carry > 0) {
                $digits[] = $carry % 58;
                $carry = intdiv($carry, 58);
            }
        }
        $out = str_repeat('1', $zeros);
        for ($i = count($digits) - 1; $i >= 0; $i--) {
            $out .= $alphabet[$digits[$i]];
        }
        return $out;
    }

    private function base58Decode(string $input): ?string
    {
        $alphabet = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
        $base = strlen($alphabet);
        $indexes = array_flip(str_split($alphabet));
        if ($input === '') return null;

        $bytes = [0];
        foreach (str_split($input) as $char) {
            if (!isset($indexes[$char])) return null;
            $carry = $indexes[$char];
            for ($i = 0; $i < count($bytes); $i++) {
                $carry += $bytes[$i] * $base;
                $bytes[$i] = $carry & 0xff;
                $carry >>= 8;
            }
            while ($carry > 0) {
                $bytes[] = $carry & 0xff;
                $carry >>= 8;
            }
        }
        for ($i = 0; $i < strlen($input) && $input[$i] === '1'; $i++) {
            $bytes[] = 0;
        }
        return pack('C*', ...array_reverse($bytes));
    }
}
