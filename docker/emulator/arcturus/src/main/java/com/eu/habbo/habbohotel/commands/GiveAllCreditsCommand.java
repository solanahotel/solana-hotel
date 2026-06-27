package com.eu.habbo.habbohotel.commands;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.rooms.RoomChatMessageBubbles;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.outgoing.generic.alerts.GenericAlertComposer;

/**
 * Solana Hotel: hidden, admin-only command.
 * :giveallcredits &lt;amount&gt; - grants credits to every user currently in the room.
 *
 * permission == null so it never appears in :commands. Execution is gated to rank 7 (Administrator)
 * inside handle(); non-admins get no response, so the command appears not to exist.
 */
public class GiveAllCreditsCommand extends Command {
    public GiveAllCreditsCommand() {
        super(null, new String[]{"giveallcredits"});
    }

    @Override
    public boolean handle(GameClient gameClient, String[] params) throws Exception {
        if (gameClient.getHabbo().getHabboInfo().getRank().getId() < 7)
            return false;

        if (gameClient.getHabbo().getHabboInfo().getCurrentRoom() == null) {
            gameClient.getHabbo().whisper("You must be in a room.", RoomChatMessageBubbles.ALERT);
            return true;
        }

        if (params.length != 2) {
            gameClient.getHabbo().whisper("Usage: :giveallcredits <amount>", RoomChatMessageBubbles.ALERT);
            return true;
        }

        int amount;
        try {
            amount = Integer.parseInt(params[1]);
        } catch (NumberFormatException e) {
            gameClient.getHabbo().whisper("Invalid amount.", RoomChatMessageBubbles.ALERT);
            return true;
        }

        if (amount == 0) {
            gameClient.getHabbo().whisper("Amount must not be zero.", RoomChatMessageBubbles.ALERT);
            return true;
        }

        final String popup = "You have received " + amount + " Credits from Solana Hotel!";
        int count = 0;
        for (Habbo habbo : gameClient.getHabbo().getHabboInfo().getCurrentRoom().getHabbos()) {
            habbo.giveCredits(amount); // updates in-memory + sends UserCreditsComposer (purse refresh)
            if (habbo.getClient() != null)
                habbo.getClient().sendResponse(new GenericAlertComposer(popup));
            count++;
        }

        gameClient.getHabbo().whisper("Gave " + amount + " Credits to " + count + " user(s) in the room.", RoomChatMessageBubbles.ALERT);
        return true;
    }
}
