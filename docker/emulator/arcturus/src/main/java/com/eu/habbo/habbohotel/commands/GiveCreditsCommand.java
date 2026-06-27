package com.eu.habbo.habbohotel.commands;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.rooms.RoomChatMessageBubbles;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboInfo;
import com.eu.habbo.habbohotel.users.HabboManager;
import com.eu.habbo.messages.outgoing.generic.alerts.GenericAlertComposer;

/**
 * Solana Hotel: hidden, admin-only command.
 * :givecredits &lt;username&gt; &lt;amount&gt; - grants credits to a single user (online or offline).
 *
 * permission == null so it never appears in :commands (CommandHandler.getCommandsForRank only
 * lists commands whose permission column the rank has). Execution is gated to rank 7 (Administrator)
 * inside handle(); non-admins get no response, so the command appears not to exist.
 */
public class GiveCreditsCommand extends Command {
    public GiveCreditsCommand() {
        super(null, new String[]{"givecredits"});
    }

    @Override
    public boolean handle(GameClient gameClient, String[] params) throws Exception {
        if (gameClient.getHabbo().getHabboInfo().getRank().getId() < 7)
            return false;

        if (params.length != 3) {
            gameClient.getHabbo().whisper("Usage: :givecredits <username> <amount>", RoomChatMessageBubbles.ALERT);
            return true;
        }

        int amount;
        try {
            amount = Integer.parseInt(params[2]);
        } catch (NumberFormatException e) {
            gameClient.getHabbo().whisper("Invalid amount.", RoomChatMessageBubbles.ALERT);
            return true;
        }

        if (amount == 0) {
            gameClient.getHabbo().whisper("Amount must not be zero.", RoomChatMessageBubbles.ALERT);
            return true;
        }

        Habbo target = Emulator.getGameServer().getGameClientManager().getHabbo(params[1]);
        String username;

        if (target != null) {
            target.giveCredits(amount); // updates in-memory + sends UserCreditsComposer (purse refresh)
            target.getClient().sendResponse(new GenericAlertComposer("You have received " + amount + " Credits from Solana Hotel!"));
            username = target.getHabboInfo().getUsername();
        } else {
            HabboInfo info = HabboManager.getOfflineHabboInfo(params[1]);
            if (info == null) {
                gameClient.getHabbo().whisper("User '" + params[1] + "' was not found.", RoomChatMessageBubbles.ALERT);
                return true;
            }
            Emulator.getGameEnvironment().getHabboManager().giveCredits(info.getId(), amount);
            username = info.getUsername();
        }

        gameClient.getHabbo().whisper("Gave " + amount + " Credits to " + username + ".", RoomChatMessageBubbles.ALERT);
        return true;
    }
}
