package com.eu.habbo.messages.incoming.rooms;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.messages.incoming.MessageHandler;
import com.eu.habbo.messages.outgoing.generic.alerts.SimpleAlertWithTitleComposer;
import com.eu.habbo.messages.outgoing.rooms.RoomHeightMapComposer;
import com.eu.habbo.messages.outgoing.rooms.RoomRelativeMapComposer;

public class RequestRoomHeightmapEvent extends MessageHandler {
    @Override
    public void handle() throws Exception {
        if (this.client.getHabbo().getHabboInfo().getLoadingRoom() > 0) {
            Room room = Emulator.getGameEnvironment().getRoomManager().loadRoom(this.client.getHabbo().getHabboInfo().getLoadingRoom());

            if (room != null && room.getLayout() != null) {
                this.client.sendResponse(new RoomRelativeMapComposer(room));

                this.client.sendResponse(new RoomHeightMapComposer(room));

                Emulator.getGameEnvironment().getRoomManager().enterRoom(this.client.getHabbo(), room);

                // Solana Hotel: welcome popup when a user loads into an Official Casino room
                // (matches "Official Casino", "Official Casino 2", etc. - public rooms only).
                if (room.isPublicRoom() && room.getName() != null && room.getName().trim().startsWith("Official Casino")) {
                    this.client.sendResponse(new SimpleAlertWithTitleComposer(
                            "<b>Welcome to the Official Casino of Solana Hotel</b>"
                            + "<br/><br/>"
                            + "<b>Slots Machine</b><br/>"
                            + "Take a seat, double-click the slot machine, and spin your way to the jackpot."
                            + "<br/><br/>"
                            + "<b>Dice</b><br/>"
                            + "Click on Frank to determine your stake. Whoever gets closest to 21 without going over (Busting) wins the bet. The user goes first.",
                            "Official Casino"));
                }
            }
        }
    }
}
