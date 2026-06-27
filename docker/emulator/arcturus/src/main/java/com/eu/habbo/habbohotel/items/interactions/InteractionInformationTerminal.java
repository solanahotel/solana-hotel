package com.eu.habbo.habbohotel.items.interactions;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.items.Item;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.rooms.RoomTileState;
import com.eu.habbo.habbohotel.rooms.RoomUnit;
import com.eu.habbo.messages.outgoing.habboway.nux.NuxAlertComposer;
import com.eu.habbo.threading.runnables.RoomUnitWalkToLocation;
import gnu.trove.map.hash.THashMap;
import gnu.trove.set.hash.THashSet;

import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;

public class InteractionInformationTerminal extends InteractionCustomValues {
    public static final THashMap<String, String> defaultValues = new THashMap<String, String>() {
        {
            this.put("internalLink", "habbopages/chat/commands");
        }
    };

    // Solana Hotel: the room_gh15_cab1 arcade cabinet is a slot machine, so it defaults its
    // internalLink to the in-client slot window. Other information terminals keep the habbopage.
    public static final THashMap<String, String> slotsDefaultValues = new THashMap<String, String>() {
        {
            this.put("internalLink", "solana-slots/open");
        }
    };

    private static THashMap<String, String> defaultsFor(Item baseItem) {
        if (baseItem != null && "room_gh15_cab1".equals(baseItem.getName())) {
            return slotsDefaultValues;
        }
        return defaultValues;
    }

    public InteractionInformationTerminal(ResultSet set, Item baseItem) throws SQLException {
        super(set, baseItem, defaultsFor(baseItem));
    }

    public InteractionInformationTerminal(int id, int userId, Item item, String extradata, int limitedStack, int limitedSells) {
        super(id, userId, item, extradata, limitedStack, limitedSells, defaultsFor(item));
    }

    // Show the "Use" button in the infostand (display-only; the real behaviour is in onClick()).
    @Override
    public boolean isUsable() {
        return true;
    }

    // No walk-on behaviour: the terminal opens its link only when USED, and only once the user is next to it.
    @Override
    public void onWalk(RoomUnit roomUnit, Room room, Object[] objects) throws Exception {
    }

    // Activator tiles = the square in front of the terminal + its own tile (same approach as a vending machine).
    private THashSet<RoomTile> activatorTiles(Room room) {
        THashSet<RoomTile> tiles = new THashSet<>();
        RoomTile front = getSquareInFront(room.getLayout(), this);
        if (front != null) tiles.add(front);
        tiles.add(room.getLayout().getTile(this.getX(), this.getY()));
        return tiles;
    }

    @Override
    public void onClick(GameClient client, Room room, Object[] objects) throws Exception {
        if (client == null || client.getHabbo() == null || room == null) {
            return;
        }

        final String link = this.values.get("internalLink");
        if (link == null || link.isEmpty()) {
            return;
        }

        final RoomUnit unit = client.getHabbo().getRoomUnit();
        if (unit == null) {
            return;
        }

        THashSet<RoomTile> tiles = activatorTiles(room);
        if (tiles.isEmpty()) {
            return;
        }

        // Already standing next to the terminal -> open immediately.
        for (RoomTile tile : tiles) {
            if (tile != null && unit.getCurrentLocation().is(tile.x, tile.y)) {
                sendLink(client, link);
                return;
            }
        }

        // Otherwise walk to the closest open activator tile, then open on arrival ("must be 1 tile away").
        RoomTile walkTo = null;
        for (RoomTile tile : tiles) {
            if (tile != null && (tile.state == RoomTileState.OPEN || tile.state == RoomTileState.SIT)
                    && (walkTo == null || walkTo.distance(unit.getCurrentLocation()) > tile.distance(unit.getCurrentLocation()))) {
                walkTo = tile;
            }
        }

        if (walkTo != null) {
            List<Runnable> onSuccess = new ArrayList<>();
            onSuccess.add(() -> sendLink(client, link));
            unit.setGoalLocation(walkTo);
            Emulator.getThreading().run(new RoomUnitWalkToLocation(unit, walkTo, room, onSuccess, new ArrayList<>()));
        }
    }

    // Outgoing header 2023 == the client's IncomingHeader.IN_CLIENT_LINK -> SessionDataManager fires
    // CreateLinkEvent(link) on the client, which our SlotMachineWindowView ('solana-slots/') opens.
    private void sendLink(GameClient client, String link) {
        if (client != null && client.getHabbo() != null) {
            client.sendResponse(new NuxAlertComposer(link));
        }
    }
}
