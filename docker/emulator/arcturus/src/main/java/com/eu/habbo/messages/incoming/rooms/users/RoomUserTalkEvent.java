package com.eu.habbo.messages.incoming.rooms.users;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gamble.GamblingManager;
import com.eu.habbo.habbohotel.modtool.ScripterManager;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomChatMessage;
import com.eu.habbo.habbohotel.rooms.RoomChatType;
import com.eu.habbo.messages.incoming.MessageHandler;
import com.eu.habbo.plugin.events.users.UserTalkEvent;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

public class RoomUserTalkEvent extends MessageHandler {
    private static final Logger LOGGER = LoggerFactory.getLogger(RoomUserTalkEvent.class);


    @Override
    public void handle() throws Exception {
        Room room = this.client.getHabbo().getHabboInfo().getCurrentRoom();
        if (room == null)
            return;

        if (!this.client.getHabbo().getHabboStats().allowTalk())
            return;

        RoomChatMessage message = new RoomChatMessage(this);

        // Solana Hotel: the casino Gamble popup starts a game via a suppressed sentinel chat
        // message "__solgamble__ <botId> <amount>". Intercept it here so it never broadcasts.
        String rawMessage = message.getMessage();
        if (rawMessage != null && rawMessage.startsWith("__solgamble__")) {
            String[] parts = rawMessage.trim().split("\\s+");
            if (parts.length == 3) {
                try {
                    int botId = Integer.parseInt(parts[1]);
                    int amount = Integer.parseInt(parts[2]);
                    GamblingManager.getInstance().attemptStart(this.client.getHabbo(), room, botId, amount);
                } catch (NumberFormatException ignored) {
                }
            }
            return;
        }

        if (message.getMessage().length() <= RoomChatMessage.MAXIMUM_LENGTH) {
            if (Emulator.getPluginManager().fireEvent(new UserTalkEvent(this.client.getHabbo(), message, RoomChatType.TALK)).isCancelled()) {
                return;
            }

            room.talk(this.client.getHabbo(), message, RoomChatType.TALK);

            // Solana Hotel: route "hit"/"stand" to an active casino gamble game (if any).
            GamblingManager.getInstance().onPlayerSay(this.client.getHabbo(), room, message.getMessage());

            if (!message.isCommand) {
                if (RoomChatMessage.SAVE_ROOM_CHATS) {
                    Emulator.getThreading().run(message);
                }
            }
        } else {
            String reportMessage = Emulator.getTexts().getValue("scripter.warning.chat.length").replace("%username%", this.client.getHabbo().getHabboInfo().getUsername()).replace("%length%", message.getMessage().length() + "");
            ScripterManager.scripterDetected(this.client, reportMessage);
            LOGGER.info(reportMessage);
        }
    }
}
