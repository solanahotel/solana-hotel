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
 * :givesc &lt;username&gt; &lt;days&gt; - grants Solana Club (HABBO_CLUB subscription) days to a user.
 *
 * permission == null so it never appears in :commands. Execution is gated to rank 7 (Administrator)
 * inside handle(); non-admins get no response, so the command appears not to exist.
 * createSubscription writes users_subscriptions (durable online + offline); for online users we use
 * the live session so the membership applies in-memory and the client refreshes immediately.
 */
public class GiveScCommand extends Command {
    public GiveScCommand() {
        super(null, new String[]{"givesc"});
    }

    @Override
    public boolean handle(GameClient gameClient, String[] params) throws Exception {
        if (gameClient.getHabbo().getHabboInfo().getRank().getId() < 7)
            return false;

        if (params.length != 3) {
            gameClient.getHabbo().whisper("Usage: :givesc <username> <days>", RoomChatMessageBubbles.ALERT);
            return true;
        }

        int days;
        try {
            days = Integer.parseInt(params[2]);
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

        Habbo target = Emulator.getGameServer().getGameClientManager().getHabbo(params[1]);
        String username;

        if (target != null) {
            target.getHabboInfo().getHabboStats().createSubscription("HABBO_CLUB", duration);
            target.getClient().sendResponse(new GenericAlertComposer(popup));
            username = target.getHabboInfo().getUsername();
        } else {
            HabboInfo info = HabboManager.getOfflineHabboInfo(params[1]);
            if (info == null) {
                gameClient.getHabbo().whisper("User '" + params[1] + "' was not found.", RoomChatMessageBubbles.ALERT);
                return true;
            }
            info.getHabboStats().createSubscription("HABBO_CLUB", duration);
            username = info.getUsername();
        }

        gameClient.getHabbo().whisper("Gave " + days + " day(s) of Solana Club to " + username + ".", RoomChatMessageBubbles.ALERT);
        return true;
    }
}
