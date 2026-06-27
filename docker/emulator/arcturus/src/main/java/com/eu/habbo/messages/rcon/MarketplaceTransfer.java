package com.eu.habbo.messages.rcon;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.habbohotel.users.HabboItem;
import com.eu.habbo.messages.outgoing.inventory.AddHabboItemComposer;
import com.eu.habbo.messages.outgoing.inventory.InventoryRefreshComposer;
import com.eu.habbo.messages.outgoing.inventory.RemoveHabboItemComposer;
import com.google.gson.Gson;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;

/**
 * Solana Hotel — custom marketplace item bridge. Moves an existing item instance to a target
 * user (escrow = -1, deliver = buyerId, return = sellerId), keeping the emulator's in-memory
 * inventories in sync for online players. The CMS marketplace owns listings/currency/quantity;
 * this command performs the authoritative item move so nothing dupes or desyncs.
 */
public class MarketplaceTransfer extends RCONMessage<MarketplaceTransfer.JSON> {
    private static final Logger LOGGER = LoggerFactory.getLogger(MarketplaceTransfer.class);

    public MarketplaceTransfer() {
        super(JSON.class);
    }

    @Override
    public void handle(Gson gson, JSON object) {
        final int itemId = object.item_id;
        final int toUser = object.to_user_id; // -1 = escrow (out of any inventory)

        int fromUser = Integer.MIN_VALUE;
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement("SELECT user_id FROM items WHERE id = ? LIMIT 1")) {
            statement.setInt(1, itemId);
            try (ResultSet set = statement.executeQuery()) {
                if (set.next()) fromUser = set.getInt(1);
            }
        } catch (Exception e) {
            this.status = RCONMessage.SYSTEM_ERROR;
            LOGGER.error("marketplace transfer (read) failed", e);
            return;
        }

        if (fromUser == Integer.MIN_VALUE) {
            this.message = "item_not_found";
            this.status = RCONMessage.SYSTEM_ERROR;
            return;
        }

        // Remove from the current owner's live inventory if they're online.
        if (fromUser > 0) {
            Habbo fromHabbo = Emulator.getGameEnvironment().getHabboManager().getHabbo(fromUser);
            if (fromHabbo != null) {
                HabboItem inMem = fromHabbo.getInventory().getItemsComponent().getHabboItem(itemId);
                if (inMem != null) {
                    fromHabbo.getInventory().getItemsComponent().removeHabboItem(inMem);
                    fromHabbo.getClient().sendResponse(new RemoveHabboItemComposer(inMem.getId()));
                    fromHabbo.getClient().sendResponse(new InventoryRefreshComposer());
                }
            }
        }

        // Persist the ownership change (room_id 0 = inventory / escrow).
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement("UPDATE items SET user_id = ?, room_id = 0 WHERE id = ? LIMIT 1")) {
            statement.setInt(1, toUser);
            statement.setInt(2, itemId);
            statement.execute();
        } catch (Exception e) {
            this.status = RCONMessage.SYSTEM_ERROR;
            LOGGER.error("marketplace transfer (write) failed", e);
            return;
        }

        // Deliver to the new owner's live inventory if they're online.
        if (toUser > 0) {
            Habbo toHabbo = Emulator.getGameEnvironment().getHabboManager().getHabbo(toUser);
            if (toHabbo != null) {
                try {
                    HabboItem item = Emulator.getGameEnvironment().getItemManager().loadHabboItem(itemId);
                    if (item != null) {
                        toHabbo.getInventory().getItemsComponent().addItem(item);
                        toHabbo.getClient().sendResponse(new AddHabboItemComposer(item));
                        toHabbo.getClient().sendResponse(new InventoryRefreshComposer());
                    }
                } catch (Exception e) {
                    LOGGER.error("marketplace transfer (deliver) failed", e);
                }
            }
        }

        this.message = "ok";
    }

    static class JSON {
        public int item_id;
        public int to_user_id;
    }
}
