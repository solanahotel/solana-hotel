<?php

namespace App\Services;

use App\Enums\CurrencyTypes;
use App\Exceptions\RconConnectionException;
use Illuminate\Support\Facades\Log;
use JsonException;
use Socket;

class RconService
{
    protected ?Socket $socket = null;

    public bool $isConnected = false;

    protected array $config = [];

    public function __construct()
    {
        $this->config = [
            'ip' => setting('rcon_ip'),
            'port' => (int) setting('rcon_port'),
        ];

        $this->initialize();
    }

    private function initialize(): void
    {
        $this->socket = @socket_create(AF_INET, SOCK_STREAM, SOL_TCP);

        if (! $this->socket) {
            $error = socket_strerror(socket_last_error());
            Log::error("RCON initialization failed: $error");

            $this->closeConnection();

            return;
        }

        if (! @socket_connect($this->socket, $this->config['ip'], $this->config['port'])) {
            $error = socket_strerror(socket_last_error());
            Log::error("RCON connection failed: $error");

            $this->closeConnection();

            return;
        }

        $this->isConnected = true;
    }

    private function closeConnection(): void
    {
        if ($this->socket) {
            socket_close($this->socket);
        }

        $this->socket = null;
        $this->isConnected = false;
    }

    public function isConnected(): bool
    {
        return $this->isConnected;
    }

    /**
     * @throws RconConnectionException
     * @throws JsonException
     */
    public function sendCommand(string $command, ?array $data = null)
    {
        if (! $this->isConnected) {
            $error = 'RCON command failed: Not connected';
            Log::error($error);

            $this->closeConnection();

            return $this->isConnected;
        }

        // Shared-secret RCON auth (verified by the emulator on top of the IP allowlist).
        $payload = json_encode(['key' => $command, 'secret' => (string) setting('rcon_secret'), 'data' => $data], JSON_THROW_ON_ERROR);

        if (! @socket_write($this->socket, $payload, strlen($payload))) {
            $error = socket_strerror(socket_last_error($this->socket));
            Log::error("RCON command ($command) failed: $error");

            $this->closeConnection();

            return $this->isConnected;
        }

        return $this->isConnected;
    }

    /**
     * @throws RconConnectionException|JsonException
     */
    public function sendGift($user, int $item_id, string $message = 'Here is a gift.'): void
    {
        $this->sendCommand('sendgift', [
            'user_id' => $user->id,
            'itemid' => $item_id,
            'message' => $message,
        ]);
    }

    /**
     * @throws RconConnectionException|JsonException
     */
    public function giveCredits($user, int $credits): void
    {
        $this->sendCommand('givecredits', [
            'user_id' => $user->id,
            'credits' => $credits,
        ]);
    }

    /**
     * Solana Hotel: sync a CMS-side credit deduction to an online player's client display.
     * The DB is already updated; this command updates the in-memory state + sends WalletComposer.
     */
    public function takeCredits($user, int $credits): void
    {
        $this->sendCommand('takecredits', [
            'user_id' => $user->id,
            'credits' => $credits,
        ]);
    }

    /**
     * Solana Hotel marketplace bridge: move an item instance to a user (online-safe).
     * to_user_id = -1 escrows it (removes from any inventory), a real id delivers/returns it.
     */
    public function transferItem(int $itemId, int $toUserId): void
    {
        $this->sendCommand('marketplacetransfer', [
            'item_id'    => $itemId,
            'to_user_id' => $toUserId,
        ]);
    }

    /**
     * Flush queued "Solana Hotel" marketplace popups for a user: if they're online the emulator
     * shows them immediately (and deletes the queued rows); offline users get them on next login.
     */
    public function flushHotelPopups(int $userId): void
    {
        $this->sendCommand('flushpopups', [
            'user_id' => $userId,
        ]);
    }

    /**
     * Add (or remove) subscription time, e.g. HABBO_CLUB for Solana Hotel Club.
     * Works for online AND offline users (the emulator loads offline HabboInfo) and
     * persists to users_subscriptions, so the grant is durable. duration is in seconds.
     */
    public function modifyUserSubscription(int $userId, string $type, int $durationSeconds, string $action = 'add'): bool
    {
        return (bool) $this->sendCommand('modifysubscription', [
            'user_id'  => $userId,
            'type'     => $type,
            'action'   => $action,
            'duration' => $durationSeconds,
        ]);
    }

    /**
     * @throws RconConnectionException|JsonException
     */
    public function giveBadge($user, string $badge): void
    {
        $this->sendCommand('givebadge', [
            'user_id' => $user->id,
            'badge' => $badge,
        ]);
    }

    /**
     * @throws RconConnectionException|JsonException
     */
    public function setMotto($user, string $motto): void
    {
        $this->sendCommand('setmotto', [
            'user_id' => $user->id,
            'motto' => $motto,
        ]);
    }

    /**
     * Toggle a user's "block incoming friend requests" setting. The updateuser RCON
     * updates the in-memory HabboStats AND persists to users_settings, so it works
     * whether the user is online or offline (no logout-overwrite of the DB value).
     */
    public function setBlockFriendRequests(int $userId, bool $blocked): void
    {
        $this->sendCommand('updateuser', [
            'user_id' => $userId,
            'block_friendrequests' => $blocked ? 1 : 0,
        ]);
    }

    /**
     * Toggle a user's "hide rank prefix" (SC / KOL) setting. The updateuser RCON updates the
     * in-memory HabboStats so the change takes effect on their next chat message; the CMS also
     * writes users_settings.hide_rank_prefix directly for offline persistence.
     */
    public function setHideRankPrefix(int $userId, bool $hidden): void
    {
        $this->sendCommand('updateuser', [
            'user_id' => $userId,
            'hide_rank_prefix' => $hidden ? 1 : 0,
        ]);
    }

    /**
     * @throws RconConnectionException|JsonException
     */
    public function updateWordFilter(): void
    {
        $this->sendCommand('updatewordfilter');
    }

    /**
     * @throws RconConnectionException|JsonException
     */
    public function disconnectUser($user): void
    {
        $this->sendCommand('disconnect', [
            'user_id' => $user->id,
            'username' => $user->username,
        ]);
    }

    /**
     * @throws RconConnectionException|JsonException
     */
    public function givePoints($user, CurrencyTypes $type, int $amount): void
    {
        $this->sendCommand('givepoints', [
            'user_id' => $user->id,
            'points' => $amount,
            'type' => $type,
        ]);
    }

    /**
     * @throws RconConnectionException
     * @throws JsonException
     */
    public function giveGotw($user, int $amount): void
    {
        $this->givePoints($user, CurrencyTypes::Points, $amount);
    }

    /**
     * @throws RconConnectionException
     * @throws JsonException
     */
    public function giveDiamonds($user, int $amount): void
    {
        $this->givePoints($user, CurrencyTypes::Diamonds, $amount);
    }

    /**
     * @throws RconConnectionException
     * @throws JsonException
     */
    public function giveDuckets($user, int $amount): void
    {
        $this->givePoints($user, CurrencyTypes::DUCKETS, $amount);
    }

    /**
     * @throws RconConnectionException
     * @throws JsonException
     */
    public function setRank($user, int $rank): void
    {
        $this->sendCommand('setrank', [
            'user_id' => $user->id,
            'rank' => $rank,
        ]);
    }

    /**
     * @throws RconConnectionException
     * @throws JsonException
     */
    public function updateCatalog(): void
    {
        $this->sendCommand('updatecatalog');
    }

    /**
     * @throws RconConnectionException
     * @throws JsonException
     */
    public function alertUser($user, string $message): void
    {
        $this->sendCommand('alertuser', [
            'user_id' => $user->id,
            'message' => $message,
        ]);
    }

    /**
     * Solana Hotel slot machine: announce a jackpot to the WHOLE room the winner is in.
     * The emulator spawns a short-lived bot named $name that shouts $message, then removes it.
     *
     * @throws RconConnectionException
     * @throws JsonException
     */
    public function slotAnnounce(int $userId, string $name, string $message): void
    {
        $this->sendCommand('slotannounce', [
            'user_id' => $userId,
            'name'    => $name,
            'message' => $message,
        ]);
    }

    /**
     * @throws RconConnectionException
     * @throws JsonException
     */
    public function forwardUser($user, int $roomId): void
    {
        $this->sendCommand('forwarduser', [
            'user_id' => $user->id,
            'room_id' => $roomId,
        ]);
    }

    /**
     * @throws RconConnectionException
     * @throws JsonException
     */
    public function updateConfig($user, string $command): void
    {
        $this->sendCommand('executecommand', [
            'user_id' => $user->id,
            'command' => $command,
        ]);
    }
}
