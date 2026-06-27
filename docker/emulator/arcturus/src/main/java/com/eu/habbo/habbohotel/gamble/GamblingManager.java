package com.eu.habbo.habbohotel.gamble;

import com.eu.habbo.habbohotel.bots.Bot;
import com.eu.habbo.habbohotel.items.interactions.InteractionDice;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomLayout;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.messages.outgoing.generic.alerts.SimpleAlertWithTitleComposer;

import java.util.ArrayList;
import java.util.Comparator;
import java.util.List;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;

/**
 * Solana Hotel: tracks active "dice 21" gamble games. A bot can run one game at a time and a
 * player can be in one game at a time, so games can run on multiple bots simultaneously without
 * interfering. Games are keyed by bot id; the player->bot index lets the chat handler route a
 * player's "hit"/"stand" to the right game.
 */
public class GamblingManager {
    private static final GamblingManager INSTANCE = new GamblingManager();

    public static GamblingManager getInstance() {
        return INSTANCE;
    }

    private final Map<Integer, GambleGame> gamesByBot = new ConcurrentHashMap<>();
    private final Map<Integer, Integer> botByPlayer = new ConcurrentHashMap<>();

    private GamblingManager() {
    }

    public boolean isBotBusy(int botId) {
        return this.gamesByBot.containsKey(botId);
    }

    public boolean isPlayerBusy(int playerId) {
        return this.botByPlayer.containsKey(playerId);
    }

    /**
     * Validate a start request (proximity to 5 dice, locking, stake, balance), burn the stake and
     * begin the game. Sends a "Gamble" alert to the player on any failure. Authoritative entry
     * point regardless of how the request arrived (the client sends it as a suppressed sentinel
     * chat message).
     */
    public void attemptStart(Habbo player, Room room, int botId, int amount) {
        if (player == null || room == null) return;

        Bot bot = room.getBot(botId);
        if (bot == null || bot.getRoomUnit() == null || bot.getRoomUnit().getCurrentLocation() == null) {
            this.alert(player, "That bot isn't available right now.");
            return;
        }
        if (amount < 10) {
            this.alert(player, "The minimum stake is 10 credits.");
            return;
        }
        if (this.isPlayerBusy(player.getHabboInfo().getId())) {
            this.alert(player, "You're already in a game.");
            return;
        }
        if (this.isBotBusy(botId)) {
            this.alert(player, "This bot is already in a game with someone else.");
            return;
        }

        // NOTE: do NOT use roomSpecialTypes.getItemsOfType(InteractionDice.class) - dice are not
        // tracked there (Room's item categorization has no case for InteractionDice). Iterate the
        // room's floor items directly instead.
        RoomTile botTile = bot.getRoomUnit().getCurrentLocation();
        List<HabboItem> dice = new ArrayList<>();
        for (HabboItem item : room.getFloorItems()) {
            if (!(item instanceof InteractionDice)) continue;
            RoomTile diceTile = room.getLayout().getTile(item.getX(), item.getY());
            if (diceTile != null && RoomLayout.tilesAdjecent(botTile, diceTile)) {
                dice.add(item);
            }
        }
        if (dice.size() < 5) {
            this.alert(player, "This bot can't gamble here - it needs to stand next to 5 dice.");
            return;
        }
        dice.sort(Comparator.comparingInt(HabboItem::getId));
        List<HabboItem> five = new ArrayList<>(dice.subList(0, 5));

        if (player.getHabboInfo().getCredits() < amount) {
            this.alert(player, "You don't have enough credits to gamble " + amount + ".");
            return;
        }

        // Burn the stake (sends a UserCreditsComposer); payouts happen inside the game.
        player.giveCredits(-amount);
        this.startGame(player, room, bot, amount, five);
    }

    private void alert(Habbo player, String message) {
        if (player.getClient() != null) {
            player.getClient().sendResponse(new SimpleAlertWithTitleComposer(message, "Gamble"));
        }
    }

    public void startGame(Habbo player, Room room, Bot bot, int stake, List<HabboItem> dice) {
        GambleGame game = new GambleGame(this, player, room, bot, stake, dice);
        this.gamesByBot.put(bot.getId(), game);
        this.botByPlayer.put(player.getHabboInfo().getId(), bot.getId());
        game.begin();
    }

    /** Routes a player's chat to their active game (if any). Safe to call for every chat line. */
    public void onPlayerSay(Habbo player, Room room, String text) {
        if (player == null || room == null) return;
        Integer botId = this.botByPlayer.get(player.getHabboInfo().getId());
        if (botId == null) return;
        GambleGame game = this.gamesByBot.get(botId);
        if (game == null || game.getRoomId() != room.getId()) return;
        game.onPlayerSay(text);
    }

    /** Player left their room / disconnected: forfeit any active game. */
    public void forfeit(Habbo player) {
        if (player == null) return;
        Integer botId = this.botByPlayer.get(player.getHabboInfo().getId());
        if (botId == null) return;
        GambleGame game = this.gamesByBot.get(botId);
        if (game != null) game.forfeit();
    }

    /** Called by a game when it ends (win/lose/push/forfeit/timeout). */
    void endGame(GambleGame game) {
        this.gamesByBot.remove(game.getBotId());
        this.botByPlayer.remove(game.getPlayerId());
    }
}
