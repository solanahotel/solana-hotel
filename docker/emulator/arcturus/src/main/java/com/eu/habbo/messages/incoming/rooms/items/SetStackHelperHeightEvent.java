package com.eu.habbo.messages.incoming.rooms.items;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.items.interactions.InteractionStackHelper;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomTile;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.messages.incoming.MessageHandler;
import com.eu.habbo.messages.outgoing.rooms.UpdateStackHeightComposer;
import com.eu.habbo.messages.outgoing.rooms.items.UpdateStackHeightTileHeightComposer;
import gnu.trove.set.hash.THashSet;

public class SetStackHelperHeightEvent extends MessageHandler {
    @Override
    public void handle() throws Exception {
        int itemId = this.packet.readInt();

        Room room = this.client.getHabbo().getHabboInfo().getCurrentRoom();
        if (room == null)
            return;

        HabboItem item = room.getHabboItem(itemId);
        if (item == null)
            return;

        boolean isAdmin = Room.canBuildOverride(this.client.getHabbo());
        boolean hasRights = this.client.getHabbo().getHabboInfo().getId() == room.getOwnerId()
                || room.hasRights(this.client.getHabbo());

        if (item instanceof InteractionStackHelper) {
            // The magic stack tile: room owners/rights (or admins) set the tile's stack height.
            if (!hasRights && !isAdmin) return;

            RoomTile itemTile = room.getLayout().getTile(item.getX(), item.getY());
            double stackerHeight = this.packet.readInt();

            THashSet<RoomTile> tiles = room.getLayout().getTilesAt(itemTile, item.getBaseItem().getWidth(), item.getBaseItem().getLength(), item.getRotation());
            if (stackerHeight == -100) {
                for (RoomTile tile : tiles) {
                    double stackheight = room.getStackHeight(tile.x, tile.y, false, item) * 100;
                    if (stackheight > stackerHeight) {
                        stackerHeight = stackheight;
                    }
                }
            } else {
                stackerHeight = Math.min(Math.max(stackerHeight, itemTile.z * 100), Room.MAXIMUM_FURNI_HEIGHT * 100);
            }

            double height = 0;
            if (stackerHeight >= 0) {
                height = stackerHeight / 100.0D;
            }

            for (RoomTile tile : tiles) {
                tile.setStackHeight(height);
            }

            item.setZ(height);
            item.setExtradata((int) (height * 100) + "");
            item.needsUpdate(true);
            room.updateItem(item);
            room.updateTiles(tiles);
            room.sendComposer(new UpdateStackHeightComposer(room, tiles).compose());
            room.sendComposer(new UpdateStackHeightTileHeightComposer(item, (int) ((height) * 100)).compose());
            return;
        }

        // Solana Hotel: admins (rank 7) adjust the height of ANY floor furni in the room.
        // Unlike the magic tile this only moves the selected item (no tile stack-height change),
        // so neighbouring items are unaffected. The new z persists (items.z column).
        if (isAdmin) {
            RoomTile itemTile = room.getLayout().getTile(item.getX(), item.getY());
            if (itemTile == null) return;

            double requested = this.packet.readInt(); // z * 100, or -100 = snap to auto stack height
            THashSet<RoomTile> tiles = room.getLayout().getTilesAt(itemTile, item.getBaseItem().getWidth(), item.getBaseItem().getLength(), item.getRotation());

            double floor = room.getLayout().getHeightAtSquare(itemTile.x, itemTile.y);

            double height;
            if (requested == -100) {
                double auto = floor;
                for (RoomTile tile : tiles) {
                    double sh = room.getStackHeight(tile.x, tile.y, false, item, true);
                    if (sh > auto) auto = sh;
                }
                height = auto;
            } else {
                double clamped = Math.min(Math.max(requested, floor * 100), Room.MAXIMUM_FURNI_HEIGHT * 100);
                height = clamped / 100.0D;
            }

            item.setZ(height);
            item.needsUpdate(true);
            room.updateItem(item);
            Emulator.getThreading().run(item);
        }
    }
}
