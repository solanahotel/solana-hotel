package com.eu.habbo.habbohotel.commands;

import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.rooms.RoomChatMessageBubbles;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.outgoing.generic.alerts.GenericAlertComposer;

/**
 * Solana Hotel: hidden, admin-only command.
 * :giveallsc &lt;days&gt; - grants Solana Club (HABBO_CLUB subscription) days to every user in the room.
 *
 * permission == null so it never appears in :commands. Execution is gated to rank 7 (Administrator)
 * inside handle(); non-admins get no response, so the command appears not to exist.
 */
public class GiveAllScCommand extends Command {
    public GiveAllScCommand() {
        super(null, new String[]{"giveallsc"});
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
            gameClient.getHabbo().whisper("Usage: :giveallsc <days>", RoomChatMessageBubbles.ALERT);
            return true;
        }

        int days;
        try {
            days = Integer.parseInt(params[1]);
        } catch (NumberFormatException e) {
            gameClient.getHabbo().whisper("Invalid number of days.", RoomChatMessageBubbles.ALERT);
            return true;
        }

        if (days <= 0) {
            gameClient.getHabbo().whisper("Days must be a positive number.", RoomChatMessageBubbles.ALERT);
            return true;
        }

        final int duration = days * 86400;
        final String popup = "You have received " + days + " day(s) of Solana Club membership!";
        int count = 0;
        for (Habbo habbo : gameClient.getHabbo().getHabboInfo().getCurrentRoom().getHabbos()) {
            habbo.getHabboInfo().getHabboStats().createSubscription("HABBO_CLUB", duration);
            if (habbo.getClient() != null)
                habbo.getClient().sendResponse(new GenericAlertComposer(popup));
            count++;
        }

        gameClient.getHabbo().whisper("Gave " + days + " day(s) of Solana Club to " + count + " user(s) in the room.", RoomChatMessageBubbles.ALERT);
        return true;
    }
}
