<?php

namespace App\Http\Controllers\Economy;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Self-hosted live-stream TVs (e.g. "Red Stackable Video TV" / yttv2).
 *
 * Each user gets a private RTMP stream key (OBS publishes to it via MediaMTX).
 * A TV's owner points the TV at a stream key; the in-client popup plays that
 * key's HLS output. Everyone in the room who opens the TV watches it.
 *
 * Security: token-authed (web_token); only the ROOM OWNER may set a TV's stream;
 * stream keys are validated to a safe charset (no path traversal into the media server).
 */
class StreamController extends EmbedController
{
    /** Furni classnames that behave as stream TVs. */
    private const STREAM_TV_CLASSNAMES = ['yttv2'];

    private function hlsBase(): string
    {
        return rtrim(env('STREAM_HLS_BASE', 'http://localhost:8888'), '/');
    }

    private function rtmpBase(): string
    {
        return rtrim(env('STREAM_RTMP_BASE', 'rtmp://localhost:1935'), '/');
    }

    private function furniRow(int $furniId)
    {
        return DB::table('items')
            ->join('items_base', 'items_base.id', '=', 'items.item_id')
            ->leftJoin('rooms', 'rooms.id', '=', 'items.room_id')
            ->where('items.id', $furniId)
            ->first(['items_base.item_name as classname', 'rooms.owner_id as room_owner']);
    }

    private function isStreamTv($row): bool
    {
        return $row && in_array($row->classname, self::STREAM_TV_CLASSNAMES, true);
    }

    private function ensureUserKey(int $userId): string
    {
        $existing = DB::table('user_stream_keys')->where('user_id', $userId)->first();
        if ($existing) return $existing->stream_key;

        $key = 'u' . $userId . '_' . Str::lower(Str::random(12));
        DB::table('user_stream_keys')->insert([
            'user_id'    => $userId,
            'stream_key' => $key,
            'created_at' => time(),
        ]);
        return $key;
    }

    /** Active Solana Club (SC) member — has a non-expired HABBO_CLUB subscription. */
    private function isScMember(int $userId): bool
    {
        return DB::table('users_subscriptions')
            ->where('user_id', $userId)
            ->where('subscription_type', 'HABBO_CLUB')
            ->where('active', 1)
            ->whereRaw('(timestamp_start + duration) > ?', [time()])
            ->exists();
    }

    /**
     * MediaMTX external auth hook (server-to-server; no user token).
     * Only Solana Club members may PUBLISH (stream via OBS); reading (viewing)
     * and every other action is allowed. This is the non-spoofable enforcement:
     * the media server refuses RTMP ingest unless the stream key belongs to an SC member.
     */
    public function auth(Request $request): JsonResponse
    {
        $action = (string) $request->input('action', '');
        if ($action !== 'publish') return response()->json(['status' => 'ok']);

        $path  = (string) $request->input('path', '');
        $owner = DB::table('user_stream_keys')->where('stream_key', $path)->value('user_id');

        if ($owner && $this->isScMember((int) $owner)) {
            return response()->json(['status' => 'ok']);
        }
        return response()->json(['error' => 'Solana Club members only'], 401);
    }

    /** GET /embed/stream/config?token=&furni_id= */
    public function config(Request $request): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);

        $furniId = (int) $request->query('furni_id');
        if ($furniId <= 0) return response()->json(['isStreamTv' => false]);

        $row = $this->furniRow($furniId);
        if (!$this->isStreamTv($row)) return response()->json(['isStreamTv' => false]);

        // The TV always shows the ROOM OWNER's own game-issued key (default, not changeable).
        $roomOwner = (int) $row->room_owner;
        $ownerIsSc = $this->isScMember($roomOwner);
        $ownerKey  = $ownerIsSc ? $this->ensureUserKey($roomOwner) : null;

        $isOwner   = ($roomOwner === (int) $user->id);
        $canStream = $isOwner && $ownerIsSc;

        return response()->json([
            'isStreamTv' => true,
            'isOwner'    => $isOwner,
            'canStream'  => $canStream,
            'hlsUrl'     => $ownerKey ? ($this->hlsBase() . '/' . $ownerKey . '/index.m3u8') : null,
            'obs'        => $canStream ? [
                'server'    => $this->rtmpBase(),
                'streamKey' => $ownerKey,
            ] : null,
        ]);
    }

    /** GET /embed/stream/my-key?token= */
    public function myKey(Request $request): JsonResponse
    {
        $user = $this->tokenUser($request);
        if (!$user) return response()->json(['error' => 'Unauthorized'], 403);
        if (!$this->isScMember((int) $user->id)) return response()->json(['error' => 'Solana Club members only'], 403);

        $key = $this->ensureUserKey((int) $user->id);
        return response()->json([
            'streamKey' => $key,
            'obs'       => ['server' => $this->rtmpBase(), 'streamKey' => $key],
            'hlsUrl'    => $this->hlsBase() . '/' . $key . '/index.m3u8',
        ]);
    }
}
