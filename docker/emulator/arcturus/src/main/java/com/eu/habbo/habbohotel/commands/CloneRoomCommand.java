package com.eu.habbo.habbohotel.commands;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.users.Habbo;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.Statement;
import java.util.ArrayList;
import java.util.List;

/**
 * Solana Hotel: deep-clones a room into a brand-new room owned by the command user.
 * Copies the room settings + EVERY furniture item (exact x/y/z/rotation/wall position and
 * state) + EVERY bot (look, motto, position, rotation, chat config and served drinks).
 * The new room is owned by the dev who ran the command and they are forwarded into it.
 *
 * Usage:
 *   :cloneroom            -> clones the room you are currently standing in
 *   :cloneroom &lt;roomId&gt;   -> clones the given room id
 *
 * Rank 7 (dev/admin) only - gated by permission cmd_cloneroom.
 *
 * Note: auxiliary furni links that store the OLD item ids are not remapped (teleport pairings,
 * wired selections, hopper destinations, crackable/present contents). The furniture itself is
 * duplicated with its placement and extra_data; those specific links may need re-setup.
 */
public class CloneRoomCommand extends Command {
    private static final Logger LOGGER = LoggerFactory.getLogger(CloneRoomCommand.class);

    public CloneRoomCommand() {
        super("cmd_cloneroom", new String[]{"cloneroom", "duplicateroom"});
    }

    @Override
    public boolean handle(GameClient gameClient, String[] params) throws Exception {
        final Habbo habbo = gameClient.getHabbo();

        final int sourceRoomId;
        if (params.length >= 2) {
            try {
                sourceRoomId = Integer.parseInt(params[1]);
            } catch (NumberFormatException e) {
                habbo.whisper("Usage: :cloneroom [roomId] - clones the current room, or the given room id.");
                return true;
            }
        } else if (habbo.getHabboInfo().getCurrentRoom() != null) {
            sourceRoomId = habbo.getHabboInfo().getCurrentRoom().getId();
        } else {
            habbo.whisper("Stand in the room you want to clone, or use :cloneroom <roomId>.");
            return true;
        }

        // Flush any unsaved live settings of the source room so the DB snapshot we copy is current.
        final Room sourceRoom = Emulator.getGameEnvironment().getRoomManager().getRoom(sourceRoomId);
        if (sourceRoom != null) {
            sourceRoom.save();
        }

        final int ownerId = habbo.getHabboInfo().getId();
        final String ownerName = habbo.getHabboInfo().getUsername();

        int newRoomId;
        int itemCount;
        int botCount = 0;

        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection()) {
            final boolean previousAutoCommit = connection.getAutoCommit();
            connection.setAutoCommit(false);
            try {
                // 1) Clone the room row. New owner; community/transient fields reset; guild dropped.
                try (PreparedStatement statement = connection.prepareStatement(
                        "INSERT INTO rooms (owner_id, owner_name, name, description, model, password, state, users, users_max, guild_id, category, score, paper_floor, paper_wall, paper_landscape, thickness_wall, wall_height, thickness_floor, moodlight_data, tags, is_public, is_staff_picked, allow_other_pets, allow_other_pets_eat, allow_walkthrough, allow_hidewall, chat_mode, chat_weight, chat_speed, chat_hearing_distance, chat_protection, override_model, who_can_mute, who_can_kick, who_can_ban, poll_id, roller_speed, promoted, trade_mode, move_diagonally, jukebox_active, hidewired, is_forsale, sc_only, credit_entry_fee) " +
                        "SELECT ?, ?, CONCAT(name, ' (copy)'), description, model, password, state, 0, users_max, 0, category, 0, paper_floor, paper_wall, paper_landscape, thickness_wall, wall_height, thickness_floor, moodlight_data, tags, '0', '0', allow_other_pets, allow_other_pets_eat, allow_walkthrough, allow_hidewall, chat_mode, chat_weight, chat_speed, chat_hearing_distance, chat_protection, override_model, who_can_mute, who_can_kick, who_can_ban, 0, roller_speed, '0', trade_mode, move_diagonally, jukebox_active, hidewired, '0', sc_only, credit_entry_fee " +
                        "FROM rooms WHERE id = ?", Statement.RETURN_GENERATED_KEYS)) {
                    statement.setInt(1, ownerId);
                    statement.setString(2, ownerName);
                    statement.setInt(3, sourceRoomId);

                    if (statement.executeUpdate() == 0) {
                        connection.rollback();
                        habbo.whisper("Room #" + sourceRoomId + " was not found.");
                        return true;
                    }

                    try (ResultSet keys = statement.getGeneratedKeys()) {
                        if (!keys.next()) {
                            connection.rollback();
                            habbo.whisper("Failed to create the cloned room.");
                            return true;
                        }
                        newRoomId = keys.getInt(1);
                    }
                }

                // 1b) Clone the custom floor plan (heightmap) if the source room has one.
                // Rooms with override_model='1' load their layout from room_models_custom keyed by
                // room id; without this the cloned room has no heightmap and renders black.
                try (PreparedStatement statement = connection.prepareStatement(
                        "INSERT INTO room_models_custom (id, name, door_x, door_y, door_dir, heightmap) " +
                        "SELECT ?, CONCAT('custom_', ?), door_x, door_y, door_dir, heightmap FROM room_models_custom WHERE id = ?")) {
                    statement.setInt(1, newRoomId);
                    statement.setInt(2, newRoomId);
                    statement.setInt(3, sourceRoomId);
                    statement.executeUpdate();
                }

                // 2) Clone every furniture item with its exact placement and state.
                try (PreparedStatement statement = connection.prepareStatement(
                        "INSERT INTO items (user_id, room_id, item_id, wall_pos, x, y, z, rot, extra_data, wired_data, limited_data, guild_id) " +
                        "SELECT ?, ?, item_id, wall_pos, x, y, z, rot, extra_data, wired_data, limited_data, 0 FROM items WHERE room_id = ?")) {
                    statement.setInt(1, ownerId);
                    statement.setInt(2, newRoomId);
                    statement.setInt(3, sourceRoomId);
                    itemCount = statement.executeUpdate();
                }

                // 3) Clone every bot (one by one so we can remap bot_serves to the new bot ids).
                final List<Integer> sourceBotIds = new ArrayList<>();
                try (PreparedStatement statement = connection.prepareStatement("SELECT id FROM bots WHERE room_id = ? ORDER BY id")) {
                    statement.setInt(1, sourceRoomId);
                    try (ResultSet set = statement.executeQuery()) {
                        while (set.next()) {
                            sourceBotIds.add(set.getInt("id"));
                        }
                    }
                }

                for (int oldBotId : sourceBotIds) {
                    int newBotId;
                    try (PreparedStatement statement = connection.prepareStatement(
                            "INSERT INTO bots (user_id, room_id, name, motto, figure, gender, x, y, z, rot, chat_lines, chat_auto, chat_random, chat_delay, dance, freeroam, type, effect, bubble_id) " +
                            "SELECT ?, ?, name, motto, figure, gender, x, y, z, rot, chat_lines, chat_auto, chat_random, chat_delay, dance, freeroam, type, effect, bubble_id FROM bots WHERE id = ?", Statement.RETURN_GENERATED_KEYS)) {
                        statement.setInt(1, ownerId);
                        statement.setInt(2, newRoomId);
                        statement.setInt(3, oldBotId);
                        statement.executeUpdate();
                        try (ResultSet keys = statement.getGeneratedKeys()) {
                            if (!keys.next()) continue;
                            newBotId = keys.getInt(1);
                        }
                    }

                    // Copy the bot's served handitems (drinks), repointed at the new bot id.
                    try (PreparedStatement statement = connection.prepareStatement(
                            "INSERT INTO bot_serves (`keys`, item) SELECT ?, item FROM bot_serves WHERE `keys` = ?")) {
                        statement.setInt(1, newBotId);
                        statement.setInt(2, oldBotId);
                        statement.executeUpdate();
                    }

                    botCount++;
                }

                connection.commit();
            } catch (Exception e) {
                connection.rollback();
                throw e;
            } finally {
                connection.setAutoCommit(previousAutoCommit);
            }
        } catch (Exception e) {
            LOGGER.error("Failed to clone room " + sourceRoomId, e);
            habbo.whisper("Something went wrong while cloning the room. Check the emulator log.");
            return true;
        }

        // Load the freshly created room into memory and forward the dev into it.
        Emulator.getGameEnvironment().getRoomManager().loadRoom(newRoomId);

        habbo.whisper("Cloned room #" + sourceRoomId + " -> new room #" + newRoomId + " (" + itemCount + " items, " + botCount + " bots). Entering...");
        habbo.goToRoom(newRoomId);

        return true;
    }
}
