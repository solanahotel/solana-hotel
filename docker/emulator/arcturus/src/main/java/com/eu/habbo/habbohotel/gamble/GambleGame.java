package com.eu.habbo.habbohotel.gamble;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.bots.Bot;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.threading.runnables.RandomDiceNumber;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.util.List;
import java.util.concurrent.ScheduledFuture;

/**
 * Solana Hotel: a single "dice 21" gamble game between a player and a casino bot, played on the
 * five dice furni the bot stands next to. The bot rolls the dice and narrates the game in room
 * chat; the player types "hit"/"stand" in chat to decide. See GamblingManager for lifecycle.
 *
 * Player turn: roll 3 dice; total <=15 auto-rolls the next die, 16-20 asks hit/stand, 21 = instant
 * win (2x), >21 = bust. The 5th die is always final. On stand (or 5 dice <=20) the bot plays.
 * Bot turn: rolls 3 dice then more as needed, trying to beat the player total without busting.
 */
public class GambleGame {
    private static final Logger LOGGER = LoggerFactory.getLogger(GambleGame.class);

    private static final int ROLL_ANIM_MS = 1500;   // dice spin duration (matches InteractionDice)
    private static final int AFTER_ROLL_MS = 2100;   // continue shortly after the dice settle
    private static final int BETWEEN_TURNS_MS = 2200; // pause after closing dice before the bot plays
    private static final int DECISION_TIMEOUT_MS = 45000;

    private final GamblingManager manager;
    private final int roomId;
    private final int playerId;
    private final String playerName;
    private final int botId;
    private final String botName;
    private final int stake;
    private final Room room;
    private final Bot bot;
    private final List<HabboItem> dice; // exactly 5, ordered

    private final int[] values = new int[5]; // last rolled value per die slot
    private int rolledCount = 0;
    private int playerTotal = 0;
    private int botTotal = 0;

    private boolean awaitingDecision = false;
    private boolean finished = false;
    private ScheduledFuture<?> timeoutTask;

    public GambleGame(GamblingManager manager, Habbo player, Room room, Bot bot, int stake, List<HabboItem> dice) {
        this.manager = manager;
        this.room = room;
        this.roomId = room.getId();
        this.playerId = player.getHabboInfo().getId();
        this.playerName = player.getHabboInfo().getUsername();
        this.bot = bot;
        this.botId = bot.getId();
        this.botName = bot.getName();
        this.stake = stake;
        this.dice = dice;
    }

    public int getBotId() { return this.botId; }
    public int getPlayerId() { return this.playerId; }
    public int getRoomId() { return this.roomId; }

    // ---- lifecycle -----------------------------------------------------------------------------

    public synchronized void begin() {
        if (this.finished) return;
        this.botTalk("Good luck, " + this.playerName + "! Rolling for you...");
        this.rollDice(3, this::evalPlayerTurn);
    }

    /** Called from the chat handler when the active player types something. */
    public synchronized void onPlayerSay(String text) {
        if (this.finished || !this.awaitingDecision) return;
        String t = text == null ? "" : text.trim().toLowerCase();
        if (t.equals("hit")) {
            this.awaitingDecision = false;
            this.cancelTimeout();
            this.rollDice(1, this::evalPlayerTurn);
        } else if (t.equals("stand")) {
            this.awaitingDecision = false;
            this.cancelTimeout();
            this.endPlayerTurn();
        }
    }

    /** Player left the room / disconnected mid-game: stake is forfeit, free the bot. */
    public synchronized void forfeit() {
        if (this.finished) return;
        this.closeAllDice();
        this.finish();
    }

    // ---- player turn ---------------------------------------------------------------------------

    private synchronized void evalPlayerTurn() {
        if (this.finished) return;
        this.playerTotal = this.sumRolled();

        if (this.playerTotal == 21) { this.playerHit21(); return; }
        if (this.playerTotal > 21) { this.playerBust(); return; }

        if (this.rolledCount >= 5) { this.endPlayerTurn(); return; } // 5th die is final, <=20 stands

        if (this.playerTotal <= 15) {
            this.rollDice(1, this::evalPlayerTurn); // too low, take another automatically
        } else {
            this.askHitStand(); // 16-20
        }
    }

    private synchronized void askHitStand() {
        this.awaitingDecision = true;
        this.botTalk(this.playerName + " rolled " + this.playerTotal + ", hit or stand?");
        this.timeoutTask = Emulator.getThreading().run(this::onTimeout, DECISION_TIMEOUT_MS);
    }

    private synchronized void onTimeout() {
        if (this.finished || !this.awaitingDecision) return;
        this.awaitingDecision = false;
        this.botTalk(this.playerName + " took too long - standing.");
        this.endPlayerTurn();
    }

    private synchronized void playerHit21() {
        int won = this.stake * 2;
        this.pay(won);
        this.botTalk(this.playerName + " hit 21 and won " + won + " credits!");
        this.closeAllDice();
        this.finish();
    }

    private synchronized void playerBust() {
        this.botTalk(this.playerName + " rolled " + this.playerTotal + " and lost " + this.stake + " credits!");
        this.closeAllDice();
        this.finish();
    }

    /** Player stood (or rolled all 5 with <=20). Close dice and hand over to the bot. */
    private synchronized void endPlayerTurn() {
        if (this.finished) return;
        this.botTalk(this.playerName + " rolled " + this.playerTotal + ", now it's my turn!");
        this.closeAllDice();
        Emulator.getThreading().run(this::startBotTurn, BETWEEN_TURNS_MS);
    }

    // ---- bot turn ------------------------------------------------------------------------------

    private synchronized void startBotTurn() {
        if (this.finished) return;
        this.rolledCount = 0;
        this.botTotal = 0;
        this.rollDice(3, this::evalBotTurn);
    }

    private synchronized void evalBotTurn() {
        if (this.finished) return;
        this.botTotal = this.sumRolled();

        if (this.botTotal > 21) { this.botBust(); return; }
        if (this.botTotal == this.playerTotal) { this.push(); return; }
        if (this.botTotal > this.playerTotal) { this.botWins(); return; }

        // bot total < player total
        if (this.rolledCount >= 5) { this.botCouldNotBeat(); return; }
        this.rollDice(1, this::evalBotTurn);
    }

    private synchronized void botBust() {
        int won = this.stake * 2;
        this.pay(won);
        this.botTalk(this.botName + " rolled " + this.botTotal + " and " + this.playerName + " won " + won + " credits!");
        this.closeAllDice();
        this.finish();
    }

    private synchronized void push() {
        this.pay(this.stake); // refund
        this.botTalk(this.botName + " rolled " + this.botTotal + ", same as " + this.playerName + "! " + this.playerName + " received his " + this.stake + " credits back!");
        this.closeAllDice();
        this.finish();
    }

    private synchronized void botWins() {
        this.botTalk(this.botName + " rolled " + this.botTotal + " and " + this.playerName + " lost " + this.stake + " credits!");
        this.closeAllDice();
        this.finish();
    }

    private synchronized void botCouldNotBeat() {
        int won = this.stake * 2;
        this.pay(won);
        this.botTalk(this.botName + " rolled " + this.botTotal + " and " + this.playerName + " won " + won + " credits!");
        this.closeAllDice();
        this.finish();
    }

    // ---- dice helpers --------------------------------------------------------------------------

    /** Roll `count` dice simultaneously (server RNG 1-6), then run `after` once they settle. */
    private synchronized void rollDice(int count, Runnable after) {
        if (this.finished) return;
        if (this.bot.getRoom() != this.room) { this.forfeit(); return; } // bot gone

        for (int i = 0; i < count && this.rolledCount < 5; i++) {
            int idx = this.rolledCount;
            int value = Emulator.getRandom().nextInt(6) + 1;
            this.values[idx] = value;
            this.rolledCount++;

            HabboItem die = this.dice.get(idx);
            die.setExtradata("-1");
            this.room.updateItemState(die); // broadcast the spin animation
            Emulator.getThreading().run(new RandomDiceNumber(this.room, die, value), ROLL_ANIM_MS);
        }

        Emulator.getThreading().run(() -> this.safe(after), AFTER_ROLL_MS);
    }

    private synchronized void closeAllDice() {
        for (HabboItem die : this.dice) {
            die.setExtradata("0");
            die.needsUpdate(true);
            this.room.updateItem(die);
            Emulator.getThreading().run(die);
        }
    }

    private int sumRolled() {
        int sum = 0;
        for (int i = 0; i < this.rolledCount; i++) sum += this.values[i];
        return sum;
    }

    // ---- util ----------------------------------------------------------------------------------

    private synchronized void safe(Runnable r) {
        if (this.finished) return;
        try {
            r.run();
        } catch (Exception e) {
            LOGGER.error("Gamble game error (bot " + this.botId + ")", e);
            this.closeAllDice();
            this.finish();
        }
    }

    private void botTalk(String message) {
        try {
            if (this.bot != null && this.bot.getRoom() == this.room) this.bot.talk(message);
        } catch (Exception e) {
            LOGGER.error("Gamble bot talk failed", e);
        }
    }

    /** Credit the (online) player. Stake was already burned at game start. */
    private void pay(int amount) {
        if (amount <= 0) return;
        Habbo player = Emulator.getGameEnvironment().getHabboManager().getHabbo(this.playerId);
        if (player != null) player.giveCredits(amount);
    }

    private void cancelTimeout() {
        if (this.timeoutTask != null) {
            this.timeoutTask.cancel(false);
            this.timeoutTask = null;
        }
    }

    private synchronized void finish() {
        if (this.finished) return;
        this.finished = true;
        this.cancelTimeout();
        this.manager.endGame(this);
    }
}
