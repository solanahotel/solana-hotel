package com.eu.habbo.messages.incoming.navigator;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.rooms.RoomCategory;
import com.eu.habbo.habbohotel.rooms.RoomManager;
import com.eu.habbo.messages.incoming.MessageHandler;
import com.eu.habbo.messages.outgoing.navigator.CanCreateRoomComposer;
import com.eu.habbo.messages.outgoing.navigator.RoomCreatedComposer;
import com.eu.habbo.messages.outgoing.users.UserCreditsComposer;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.SQLException;

public class RequestCreateRoomEvent extends MessageHandler {
    private static final Logger LOGGER = LoggerFactory.getLogger(RequestCreateRoomEvent.class);

    // Solana Hotel: creating a room costs 1000 credits (server-side enforced, non-spoofable).
    private static final int ROOM_CREATION_COST = 1000;

    // Solana Hotel: each room layout is a limited mint — only 20 of each model can EVER be made
    // (deleting a room does NOT free a slot). Tracked in room_model_stock(model, sold). Keep this
    // in sync with config('economy.room_stock.limit') on the CMS side.
    private static final int MODEL_STOCK_LIMIT = 20;


    @Override
    public void handle() throws Exception {
        String name = this.packet.readString();
        String description = this.packet.readString();
        String modelName = this.packet.readString();
        int categoryId = this.packet.readInt();
        int maxUsers = this.packet.readInt();
        int tradeType = this.packet.readInt();
        // Solana Hotel: "SC Members Only" flag appended to the create packet. Only honour it
        // when the creator is an active Solana Club member (non-SC users can't gate a room).
        boolean scOnly = this.packet.readBoolean() && this.client.getHabbo().getHabboStats().hasActiveClub();

        if (!Emulator.getGameEnvironment().getRoomManager().layoutExists(modelName)) {
            LOGGER.error("[SCRIPTER] Incorrect layout name \"" + modelName + "\". " + this.client.getHabbo().getHabboInfo().getUsername());
            return;
        }

        RoomCategory category = Emulator.getGameEnvironment().getRoomManager().getCategory(categoryId);

        if (category == null || category.getMinRank() > this.client.getHabbo().getHabboInfo().getRank().getId()) {
            LOGGER.error("[SCRIPTER] Incorrect rank or non existing category ID: \"" + categoryId + "\"." + this.client.getHabbo().getHabboInfo().getUsername());
            return;
        }

        if (maxUsers > 250)
            return;

        if (tradeType > 2)
            return;

        if (name.trim().length() < 3 || name.length() > 25 || !Emulator.getGameEnvironment().getWordFilter().filter(name, this.client.getHabbo()).equals(name))
            return;

        if (description.length() > 128 || !Emulator.getGameEnvironment().getWordFilter().filter(description, this.client.getHabbo()).equals(description))
            return;

        int count = Emulator.getGameEnvironment().getRoomManager().getRoomsForHabbo(this.client.getHabbo()).size();
        int max = this.client.getHabbo().getHabboStats().hasActiveClub() ? RoomManager.MAXIMUM_ROOMS_HC : RoomManager.MAXIMUM_ROOMS_USER;

        if (count >= max) {
            this.client.sendResponse(new CanCreateRoomComposer(count, max));
            return;
        }

        if (this.client.getHabbo().getHabboInfo().getCredits() < ROOM_CREATION_COST) {
            return;
        }

        // Solana Hotel: reserve one of this model's 20 mint slots BEFORE creating. The conditional
        // UPDATE is atomic, so concurrent creates can't over-mint. INSERT IGNORE first so a model
        // that has never been made still has a row to take a slot from.
        if (!this.reserveModelSlot(modelName)) {
            this.client.getHabbo().alert("Sorry, this room layout is sold out — only " + MODEL_STOCK_LIMIT + " of each room can ever be made.");
            return;
        }

        final Room room = Emulator.getGameEnvironment().getRoomManager().createRoomForHabbo(this.client.getHabbo(), name, description, modelName, maxUsers, categoryId, tradeType, scOnly);

        if (room != null) {
            this.client.getHabbo().getHabboInfo().addCredits(-ROOM_CREATION_COST);
            this.client.sendResponse(new UserCreditsComposer(this.client.getHabbo()));
            this.client.sendResponse(new RoomCreatedComposer(room));
        } else {
            // Creation failed after we took a slot — hand it back so stock stays accurate.
            this.releaseModelSlot(modelName);
        }
    }

    /** Atomically take a mint slot for {@code modelName}; returns false if it is already sold out. */
    private boolean reserveModelSlot(String modelName) {
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection()) {
            try (PreparedStatement ensure = connection.prepareStatement("INSERT IGNORE INTO room_model_stock (model, sold) VALUES (?, 0)")) {
                ensure.setString(1, modelName);
                ensure.executeUpdate();
            }
            try (PreparedStatement reserve = connection.prepareStatement("UPDATE room_model_stock SET sold = sold + 1 WHERE model = ? AND sold < ?")) {
                reserve.setString(1, modelName);
                reserve.setInt(2, MODEL_STOCK_LIMIT);
                return reserve.executeUpdate() > 0;
            }
        } catch (SQLException e) {
            LOGGER.error("Room model stock reserve failed for " + modelName, e);
            return false; // fail safe: if we can't track stock, don't mint
        }
    }

    /** Return a previously-reserved mint slot (used when room creation fails). */
    private void releaseModelSlot(String modelName) {
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement release = connection.prepareStatement("UPDATE room_model_stock SET sold = sold - 1 WHERE model = ? AND sold > 0")) {
            release.setString(1, modelName);
            release.executeUpdate();
        } catch (SQLException e) {
            LOGGER.error("Room model stock release failed for " + modelName, e);
        }
    }
}
