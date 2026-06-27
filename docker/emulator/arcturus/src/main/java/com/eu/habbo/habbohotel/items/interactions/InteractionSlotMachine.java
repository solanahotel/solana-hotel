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
import gnu.trove.set.hash.THashSet;

import java.sql.ResultSet;
import java.sql.SQLException;
import java.util.ArrayList;
import java.util.List;

/**
 * Solana Hotel: the room_gh15_cab1 arcade cabinet IS the Slot Machine.
 *
 * It is a plain furni (extends InteractionDefault) so the client renders NO custom
 * variables — there is no editable "internalLink" field or text bar in the infostand.
 * Using it (double-click / "Use") simply walks the user next to the cabinet and then
 * fires an in-client link (outgoing header 2023 == IncomingHeader.IN_CLIENT_LINK) which
 * the client turns into CreateLinkEvent("solana-slots/open") -> SlotMachineWindowView opens.
 *
 * Unlike InteractionDefault.onClick this does NOT gate on room rights: a slot machine is a
 * public gambling furni, so any visitor must be able to use it in any room.
 */
public class InteractionSlotMachine extends InteractionDefault {
    private static final String SLOTS_LINK = "solana-slots/open";

    public InteractionSlotMachine(ResultSet set, Item baseItem) throws SQLException {
        super(set, baseItem);
    }

    public InteractionSlotMachine(int id, int userId, Item item, String extradata, int limitedStack, int limitedSells) {
        super(id, userId, item, extradata, limitedStack, limitedSells);
    }

    // Show the "Use" button in the infostand for everyone.
    @Override
    public boolean isUsable() {
        return true;
    }

    @Override
    public void onWalk(RoomUnit roomUnit, Room room, Object[] objects) throws Exception {
    }

    @Override
    public void onClick(GameClient client, Room room, Object[] objects) throws Exception {
        if (client == null || client.getHabbo() == null || room == null || room.getLayout() == null) {
            return;
        }

        final RoomUnit unit = client.getHabbo().getRoomUnit();
        if (unit == null || unit.getCurrentLocation() == null) {
            return;
        }

        final RoomTile furniTile = room.getLayout().getTile(this.getX(), this.getY());

        // Already on the cabinet tile or ANY tile around it (any side, incl. diagonals) -> open now.
        // This is the key fix: cabinets packed edge-to-edge have their "front" blocked, so the user
        // ends up on a side tile. Accepting every surrounding tile makes "Use" work from anywhere next to it.
        if (furniTile != null) {
            if (unit.getCurrentLocation().is(furniTile.x, furniTile.y)) {
                sendLink(client);
                return;
            }
            for (RoomTile around : room.getLayout().getTilesAround(furniTile)) {
                if (around != null && unit.getCurrentLocation().is(around.x, around.y)) {
                    sendLink(client);
                    return;
                }
            }
        }

        // Not adjacent yet: walk to the closest reachable tile around the cabinet, then open on arrival.
        RoomTile walkTo = null;
        if (furniTile != null) {
            for (RoomTile tile : room.getLayout().getWalkableTilesAround(furniTile)) {
                if (tile != null && (walkTo == null
                        || walkTo.distance(unit.getCurrentLocation()) > tile.distance(unit.getCurrentLocation()))) {
                    walkTo = tile;
                }
            }
        }

        if (walkTo != null) {
            List<Runnable> onSuccess = new ArrayList<>();
            onSuccess.add(() -> sendLink(client));
            unit.setGoalLocation(walkTo);
            Emulator.getThreading().run(new RoomUnitWalkToLocation(unit, walkTo, room, onSuccess, new ArrayList<>()));
            return;
        }

        // Reliability net: cabinet fully boxed in / no reachable tile -> open anyway so "Use" never silently fails.
        sendLink(client);
    }

    private void sendLink(GameClient client) {
        if (client != null && client.getHabbo() != null) {
            client.sendResponse(new NuxAlertComposer(SLOTS_LINK));
        }
    }
}
