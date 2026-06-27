<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WalletAuthController extends Controller
{
    private const NONCE_TTL = 300; // seconds

    /**
     * Step 1 — issue a one-time message for the wallet to sign.
     */
    public function challenge(Request $request): JsonResponse
    {
        $request->validate([
            'public_key' => ['required', 'string', 'min:32', 'max:64'],
        ]);

        $publicKey = $request->input('public_key');

        if ($this->base58Decode($publicKey) === null) {
            return response()->json(['message' => 'Invalid wallet address.'], 422);
        }

        $nonce = Str::random(36);
        $message = "Sign in to ".(setting('hotel_name') ?: 'the hotel').
            "\n\nWallet: {$publicKey}\nNonce: {$nonce}\n\nThis request will not trigger a blockchain transaction or cost any fees.";

        Cache::put($this->cacheKey($publicKey), $message, self::NONCE_TTL);

        return response()->json(['message' => $message]);
    }

    /**
     * Step 2 — verify the signature. If the wallet is known, log in.
     * Otherwise, tell the client to collect a username.
     */
    public function authenticate(Request $request): JsonResponse
    {
        $request->validate([
            'public_key' => ['required', 'string'],
            'signature'  => ['required', 'string'],
        ]);

        $publicKey = $request->input('public_key');

        if (! $this->verifySignature($publicKey, $request->input('signature'))) {
            return response()->json(['message' => 'Signature verification failed.'], 401);
        }

        $user = User::where('wallet_address', $publicKey)->first();

        if ($user) {
            Cache::forget($this->cacheKey($publicKey)); // consume nonce
            Auth::login($user);
            $user->update(['last_login' => time(), 'ip_current' => $request->ip()]);
            // Credit grants (welcome/daily/streak) happen on CLIENT entry, not here — see EconomyLog.handleClientLogin.
            app(\App\Services\SolanaService::class)->syncBalancesToCurrency($user); // live SOL/$HOTEL into the currency bar

            return response()->json(['status' => 'authenticated', 'redirect' => route('me.show')]);
        }

        // New wallet — keep the nonce valid so the register step can re-verify.
        return response()->json(['status' => 'register']);
    }

    /**
     * Step 3 — first-time wallet: create an account tied to the wallet.
     */
    public function register(Request $request): JsonResponse
    {
        $publicKey = (string) $request->input('public_key');

        if (! $this->verifySignature($publicKey, (string) $request->input('signature'))) {
            return response()->json(['message' => 'Signature verification failed.'], 401);
        }

        if (User::where('wallet_address', $publicKey)->exists()) {
            return response()->json(['message' => 'This wallet is already registered.'], 422);
        }

        $usernameRegex = setting('username_regex') ?: '/^[a-zA-Z0-9_.-]+$/u';

        $validated = $request->validate([
            'username' => [
                'required', 'string', 'min:3', 'max:25',
                "regex:{$usernameRegex}",
                Rule::unique('users', 'username'),
            ],
        ], [
            'username.unique'   => 'That username is already taken.',
            'username.regex'    => 'That username contains invalid characters.',
        ]);

        $ip = $request->ip();

        $user = User::create([
            'username'        => $validated['username'],
            'mail'            => Str::lower($publicKey).'@phantom.wallet',
            'wallet_address'  => $publicKey,
            'password'        => Hash::make(Str::random(48)), // unused; wallet is the credential
            'account_created' => time(),
            'last_login'      => time(),
            'motto'           => setting('start_motto') ?: 'Welcome to the hotel!',
            'look'            => setting('start_look') ?: 'hr-100-61.hd-180-1.ch-210-66.lg-270-110.sh-305-62',
            'credits'         => (int) setting('start_credits'), // 0 — the gated new-player grant handles starting credits
            'pixels'          => (int) (setting('start_duckets') ?: 0),
            'points'          => (int) (setting('start_diamonds') ?: 0),
            'ip_register'     => $ip,
            'ip_current'      => $ip,
            'auth_ticket'     => '',
            'home_room'       => (int) (setting('hotel_home_room') ?: 0),
        ]);

        $user->update(['referral_code' => sprintf('%s%s', $user->id, Str::random(8))]);

        Cache::forget($this->cacheKey($publicKey)); // consume nonce
        Auth::login($user);
        // Credit grants (welcome/daily/streak) happen on CLIENT entry, not here — see EconomyLog.handleClientLogin.
        app(\App\Services\SolanaService::class)->syncBalancesToCurrency($user); // live SOL/$HOTEL into the currency bar

        return response()->json(['status' => 'authenticated', 'redirect' => route('me.show')]);
    }

    private function cacheKey(string $publicKey): string
    {
        return 'wallet_challenge:'.$publicKey;
    }

    /**
     * Verify an Ed25519 signature produced by a Solana wallet over the cached message.
     */
    private function verifySignature(string $publicKey, string $signatureBase64): bool
    {
        $message = Cache::get($this->cacheKey($publicKey));
        if (! $message) {
            return false; // expired or never issued
        }

        $publicKeyBytes = $this->base58Decode($publicKey);
        $signatureBytes = base64_decode($signatureBase64, true);

        if ($publicKeyBytes === null || strlen($publicKeyBytes) !== 32) {
            return false;
        }
        if ($signatureBytes === false || strlen($signatureBytes) !== 64) {
            return false;
        }

        try {
            return sodium_crypto_sign_verify_detached($signatureBytes, $message, $publicKeyBytes);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Base58 (Bitcoin alphabet) decode. Returns raw bytes or null on invalid input.
     */
    private function base58Decode(string $input): ?string
    {
        $alphabet = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';
        $base = strlen($alphabet);
        $indexes = array_flip(str_split($alphabet));

        if ($input === '') {
            return null;
        }

        $bytes = [0];
        foreach (str_split($input) as $char) {
            if (! isset($indexes[$char])) {
                return null;
            }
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

        // leading '1's => leading zero bytes
        for ($i = 0; $i < strlen($input) && $input[$i] === '1'; $i++) {
            $bytes[] = 0;
        }

        return pack('C*', ...array_reverse($bytes));
    }
}
