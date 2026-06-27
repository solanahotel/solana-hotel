package com.eu.habbo.habbohotel.marketplace;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.outgoing.generic.alerts.SimpleAlertWithTitleComposer;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.util.ArrayList;
import java.util.List;

/**
 * Solana Hotel: delivers queued "Solana Hotel" marketplace popups to a user. The CMS writes rows
 * into marketplace_pending_popups (source of truth) when a $HOTEL purchase completes, then asks the
 * emulator (via the RCON "flushpopups" command) to show them immediately if the user is online.
 * On login the same delivery runs as a safety net for users who were offline.
 */
public class MarketplacePopups {
    private static final Logger LOGGER = LoggerFactory.getLogger(MarketplacePopups.class);

    public static void deliver(Habbo habbo) {
        if (habbo == null || habbo.getClient() == null) return;

        final int userId = habbo.getHabboInfo().getId();
        final List<String[]> popups = new ArrayList<>(); // [title, message]
        long maxId = 0;

        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "SELECT id, title, message FROM marketplace_pending_popups WHERE user_id = ? ORDER BY id")) {
            statement.setInt(1, userId);
            try (ResultSet set = statement.executeQuery()) {
                while (set.next()) {
                    maxId = set.getLong("id");
                    popups.add(new String[]{ set.getString("title"), set.getString("message") });
                }
            }
        } catch (Exception e) {
            LOGGER.error("MarketplacePopups read failed for user " + userId, e);
            return;
        }

        if (popups.isEmpty()) return;

        // Delete before showing so a dropped connection can't cause duplicates on the next login.
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "DELETE FROM marketplace_pending_popups WHERE user_id = ? AND id <= ?")) {
            statement.setInt(1, userId);
            statement.setLong(2, maxId);
            statement.execute();
        } catch (Exception e) {
            LOGGER.error("MarketplacePopups delete failed for user " + userId, e);
            return; // don't show if we couldn't clear them
        }

        for (String[] p : popups) {
            String title = (p[0] == null || p[0].isEmpty()) ? "Solana Hotel" : p[0];
            habbo.getClient().sendResponse(new SimpleAlertWithTitleComposer(p[1], title));
        }
    }
}
