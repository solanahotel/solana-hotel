package com.eu.habbo.messages.rcon;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.bots.Bot;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.habbohotel.rooms.RoomUnitType;
import com.eu.habbo.habbohotel.rooms.RoomUserRotation;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboGender;
import com.eu.habbo.messages.outgoing.rooms.users.RoomUserStatusComposer;
import com.eu.habbo.messages.outgoing.rooms.users.RoomUsersComposer;
import com.google.gson.Gson;

import java.util.concurrent.atomic.AtomicInteger;

/**
 * Solana Hotel slot-machine jackpot announcer.
 *
 * Spawns a SHORT-LIVED in-memory bot (named e.g. "Slotmachine") in the room the winner is
 * currently in, has it shout a public message so EVERYONE in the room sees it, then removes
 * the bot a few seconds later. The bot is never persisted to the `bots` table (the in-memory
 * Bot(int, ...) constructor + never flagging needsUpdate), so no DB rows are created/leaked and
 * no placement rights are required — it is purely a room-wide announcement avatar.
 *
 * Called from the CMS SlotsController when a player lands the mini jackpot (3x Throne, 60x) or
 * the jackpot (3x Trophy, 300x).
 */
public class SlotAnnounce extends RCONMessage<SlotAnnounce.JSON> {

    /** How long the announcer avatar stays in the room before it is removed (ms). */
    private static final int LIFETIME_MS = 6000;

    /** A neutral, always-valid figure for the announcer avatar. */
    private static final String FIGURE = "hd-180-1.ch-255-66.lg-280-110.sh-305-62";

    /**
     * Unique, high, positive ids so the client webID (0 - id) is a large negative that never
     * collides with a real bot (small positive ids) or a real user (positive webID).
     */
    private static final AtomicInteger ANNOUNCE_ID = new AtomicInteger(900_000_000);

    public SlotAnnounce() {
        super(JSON.class);
    }

    @Override
    public void handle(Gson gson, JSON json) {
        Habbo habbo = Emulator.getGameEnvironment().getHabboManager().getHabbo(json.user_id);

        if (habbo == null || habbo.getHabboInfo().getCurrentRoom() == null || habbo.getRoomUnit() == null) {
            this.status = RCONMessage.HABBO_NOT_FOUND;
            this.message = "Winner is not online in a room";
            return;
        }

        final Room room = habbo.getHabboInfo().getCurrentRoom();

        // Anchor the announcer at the winner's tile (the bubble floats from there). Fall back to
        // the room door if for some reason the unit has no location yet.
        RoomTile location = habbo.getRoomUnit().getCurrentLocation();
        if (location == null && room.getLayout() != null) {
            location = room.getLayout().getDoorTile();
        }
        if (location == null) {
            this.status = RCONMessage.STATUS_ERROR;
            this.message = "No tile to place announcer";
            return;
        }

        String name = (json.name == null || json.name.isEmpty()) ? "Slotmachine" : json.name;
        String message = json.message == null ? "" : json.message;

        final Bot bot = new Bot(ANNOUNCE_ID.incrementAndGet(), name, "", FIGURE, HabboGender.M, 0, name);

        RoomUnit roomUnit = new RoomUnit();
        roomUnit.setRotation(RoomUserRotation.SOUTH);
        roomUnit.setLocation(location);
        double stackHeight = location.getStackHeight();
        roomUnit.setPreviousLocationZ(stackHeight);
        roomUnit.setZ(stackHeight);
        roomUnit.setPathFinderRoom(room);
        roomUnit.setRoomUnitType(RoomUnitType.BOT);
        roomUnit.setCanWalk(false);

        bot.setRoomUnit(roomUnit);
        bot.setRoom(room);
        room.addBot(bot);
        room.sendComposer(new RoomUsersComposer(bot).compose());
        room.sendComposer(new RoomUserStatusComposer(bot.getRoomUnit()).compose());

        // Public, room-wide announcement.
        bot.shout(message);

        // Tidy up: yank the announcer back out a few seconds later.
        Emulator.getThreading().run(() -> {
            try {
                room.removeBot(bot);
            } catch (Exception ignored) {
            }
        }, LIFETIME_MS);

        this.status = RCONMessage.STATUS_OK;
    }

    static class JSON {
        int user_id;
        String name;
        String message;
    }
}
