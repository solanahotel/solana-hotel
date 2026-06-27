<?php

namespace App\Http\Controllers\Badge;

use App\Http\Controllers\Controller;
use App\Models\WebsiteDrawBadge;
use App\Services\SettingsService;
use App\Services\SolanaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Draw-a-Badge — paid in real SOL (same on-chain intent/verify flow as Solana Club).
 * The drawn badge data rides on the payment intent and is only written/recorded after the
 * payment is verified finalized on-chain. The badge still goes through staff approval (publish)
 * before it lands in the user's inventory — identical moderation to the old credits flow.
 */
class BadgeController extends Controller
{
    private const BADGE_WIDTH = 40;

    private const BADGE_HEIGHT = 40;

    private const MAX_BADGE_SIZE_BYTES = 40960;

    public function show(SettingsService $settingsService, SolanaService $solana)
    {
        $badgesPath = $settingsService->getOrDefault('badge_path_filesystem');

        $folderError = false;
        $errorMessage = '';

        if (! $badgesPath || ! file_exists($badgesPath)) {
            $folderError = true;
            $errorMessage = 'Badges path not configured.';
        } elseif (! is_writable($badgesPath)) {
            $folderError = true;
            $errorMessage = 'Badges folder does not have write access.';
        }

        $user = Auth::user();

        return view('draw-badge', [
            'priceSol'     => (float) config('solana.badge.price_sol', 0.1),
            'treasury'     => config('solana.club.treasury'),
            'solPrice'     => $solana->getSolUsdPrice(),
            'wallet'       => $user?->wallet_address,
            'isAdmin'      => (bool) $user?->isAdmin(),
            'folderError'  => $folderError,
            'errorMessage' => $errorMessage,
        ]);
    }

    /** Admins create badges for free — no SOL payment. Still goes through staff approval like the paid flow. */
    public function free(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (! $user || ! $user->isAdmin()) {
            return response()->json(['error' => 'Only administrators can create free badges.'], 403);
        }

        if ($error = $this->validateBadgeInput($request)) {
            return response()->json(['error' => $error], 422);
        }

        $url = $this->persistBadge(
            (int) $user->id,
            (string) $request->input('badge_data'),
            (string) $request->input('badge_name'),
            (string) $request->input('badge_description'),
        );

        if ($url === false) {
            return response()->json(['status' => 'error', 'message' => 'Saving the badge failed - check the badges folder.'], 500);
        }

        return response()->json(['status' => 'granted', 'badge_url' => $url]);
    }

    /** Create a payment intent for a drawn badge (locks the SOL amount + stashes the badge). */
    public function intent(Request $request, SolanaService $solana): JsonResponse
    {
        $user = Auth::user();

        if (empty($user->wallet_address) || ! $solana->isValidPubkey($user->wallet_address)) {
            return response()->json(['error' => 'Your account has no linked Solana wallet.'], 422);
        }

        if ($error = $this->validateBadgeInput($request)) {
            return response()->json(['error' => $error], 422);
        }

        $lamports  = (int) round((float) config('solana.badge.price_sol', 0.1) * 1_000_000_000);
        $reference = $solana->newReference();
        $treasury  = config('solana.club.treasury');
        $ttl       = (int) config('solana.badge.intent_ttl', 900);

        $id = DB::table('solana_badge_intents')->insertGetId([
            'user_id'        => $user->id,
            'wallet_address' => $user->wallet_address,
            'sol_lamports'   => $lamports,
            'sol_price'      => $solana->getSolUsdPrice() ?? 0,
            'reference'      => $reference,
            'treasury'       => $treasury,
            'badge_data'     => $request->input('badge_data'),
            'badge_name'     => $request->input('badge_name'),
            'badge_desc'     => $request->input('badge_description'),
            'status'         => 'pending',
            'expires_at'     => Carbon::now()->addSeconds($ttl),
            'created_at'     => Carbon::now(),
            'updated_at'     => Carbon::now(),
        ]);

        return response()->json([
            'intent_id'  => $id,
            'reference'  => $reference,
            'treasury'   => $treasury,
            'lamports'   => $lamports,
            'sol'        => round($lamports / 1_000_000_000, 6),
            'blockhash'  => $solana->getLatestBlockhash(),
            'expires_in' => $ttl,
        ]);
    }

    /** Verify the on-chain payment and, once finalized, save the badge. Idempotent + safe to poll. */
    public function verify(Request $request, SolanaService $solana): JsonResponse
    {
        $user = Auth::user();

        $intent = DB::table('solana_badge_intents')
            ->where('id', (int) $request->input('intent_id'))
            ->where('user_id', $user->id)
            ->first();

        if (! $intent) return response()->json(['status' => 'error', 'message' => 'Intent not found'], 404);
        if ($intent->status === 'paid') return response()->json(['status' => 'granted']);

        $result = $solana->verifyClubPayment($intent);

        if ($result['status'] === 'pending') {
            if (Carbon::parse($intent->expires_at)->isPast()) {
                DB::table('solana_badge_intents')->where('id', $intent->id)->where('status', 'pending')
                    ->update(['status' => 'expired', 'updated_at' => Carbon::now()]);
                return response()->json(['status' => 'expired']);
            }
            return response()->json(['status' => 'pending']);
        }

        if ($result['status'] === 'invalid') {
            return response()->json(['status' => 'invalid', 'message' => $result['reason'] ?? 'invalid payment']);
        }

        // valid → claim the intent atomically (dedupe tx, one-time save), then write the badge.
        $outcome = DB::transaction(function () use ($intent, $result) {
            $locked = DB::table('solana_badge_intents')->where('id', $intent->id)->lockForUpdate()->first();
            if ($locked->status === 'paid') return ['already' => true];

            $affected = DB::table('solana_badge_intents')->where('id', $intent->id)->where('status', '!=', 'paid')
                ->update([
                    'status'       => 'paid',
                    'tx_signature' => $result['signature'],
                    'granted_at'   => Carbon::now(),
                    'updated_at'   => Carbon::now(),
                ]);
            if (! $affected) return ['already' => true];

            return ['saved' => $this->saveBadgeFromIntent($locked)];
        });

        if (isset($outcome['already'])) {
            return response()->json(['status' => 'granted']);
        }
        if ($outcome['saved'] === false) {
            return response()->json(['status' => 'error', 'message' => 'Payment confirmed but saving the badge failed - please contact staff.'], 500);
        }

        return response()->json(['status' => 'granted', 'badge_url' => $outcome['saved'], 'signature' => $result['signature']]);
    }

    /** Validates the incoming badge image + name/description. Returns an error string, or null when valid. */
    private function validateBadgeInput(Request $request): ?string
    {
        $badgeData = $request->input('badge_data');
        if (! $badgeData) return 'No badge data provided.';

        if (! trim((string) $request->input('badge_name')) || ! trim((string) $request->input('badge_description'))) {
            return 'Please provide a badge name and description.';
        }

        $decoded = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $badgeData), true);
        if ($decoded === false) return 'Invalid badge image data.';

        $info = @getimagesizefromstring($decoded);
        if ($info === false || $info['mime'] !== 'image/gif' || $info[0] !== self::BADGE_WIDTH || $info[1] !== self::BADGE_HEIGHT) {
            return 'Invalid GIF image or incorrect dimensions (must be 40x40).';
        }
        if (strlen($decoded) > self::MAX_BADGE_SIZE_BYTES) return 'Image file too large.';

        return null;
    }

    /** Decodes the badge stored on the intent, writes the GIF file, and records it (pending staff approval). */
    private function saveBadgeFromIntent(object $intent): string|false
    {
        return $this->persistBadge(
            (int) $intent->user_id,
            (string) $intent->badge_data,
            (string) $intent->badge_name,
            (string) $intent->badge_desc,
        );
    }

    /** Decodes a badge GIF, writes it to the badges folder, and records it (pending staff approval). Returns the URL or false. */
    private function persistBadge(int $userId, string $badgeData, string $name, string $desc): string|false
    {
        $settingsService = app(SettingsService::class);

        $decoded = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $badgeData), true);
        if ($decoded === false) return false;

        $image = @imagecreatefromstring($decoded);
        if ($image === false) return false;

        $badgesPath = $settingsService->getOrDefault('badge_path_filesystem');
        if (! $badgesPath) {
            imagedestroy($image);

            return false;
        }

        $filename = $userId . '_' . time() . '.gif';
        $fullPath = rtrim($badgesPath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;

        if (! imagegif($image, $fullPath)) {
            imagedestroy($image);

            return false;
        }
        imagedestroy($image);

        $baseUrl  = $settingsService->getOrDefault('badges_path', '/badges/');
        $badgeUrl = rtrim($baseUrl, '/') . '/' . $filename;

        // Published on creation — drawn badges skip approval and land in the user's inventory immediately
        // (the observer's created() hook grants it + registers its Nitro texts). Staff can still un-publish to revoke.
        WebsiteDrawBadge::create([
            'user_id'    => $userId,
            'badge_path' => $fullPath,
            'badge_url'  => $badgeUrl,
            'badge_name' => $name,
            'badge_desc' => $desc,
            'published'  => true,
        ]);

        return $badgeUrl;
    }
}
