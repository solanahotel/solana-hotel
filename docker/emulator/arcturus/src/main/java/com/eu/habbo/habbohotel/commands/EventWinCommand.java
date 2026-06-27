package com.eu.habbo.habbohotel.commands;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.gameclients.GameClient;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.outgoing.generic.alerts.GenericAlertComposer;

import java.sql.Connection;
import java.sql.PreparedStatement;

/**
 * Solana Hotel: awards an "event win" to a user (feeds the "Events Won" leaderboard).
 * Usage: :eventwin <username> [amount]   (amount defaults to 1)
 * Staff only (permission cmd_eventwin).
 */
public class EventWinCommand extends Command {
    public EventWinCommand() {
        super("cmd_eventwin", new String[]{"eventwin", "awardevent", "givewin"});
    }

    @Override
    public boolean handle(GameClient gameClient, String[] params) throws Exception {
        if (params.length < 2) {
            gameClient.getHabbo().whisper("Usage: :eventwin <username> [amount] - awards an event win.");
            return true;
        }

        final String username = params[1];

        int amount = 1;
        if (params.length >= 3) {
            try {
                amount = Integer.parseInt(params[2]);
            } catch (NumberFormatException e) {
                amount = 1;
            }
        }
        if (amount < 1) amount = 1;

        final Habbo target = Emulator.getGameEnvironment().getHabboManager().getHabbo(username);

        boolean found;
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection()) {
            if (target != null) {
                try (PreparedStatement statement = connection.prepareStatement("UPDATE users_settings SET events_won = events_won + ? WHERE user_id = ?")) {
                    statement.setInt(1, amount);
                    statement.setInt(2, target.getHabboInfo().getId());
                    found = statement.executeUpdate() > 0;
                }
            } else {
                try (PreparedStatement statement = connection.prepareStatement("UPDATE users_settings INNER JOIN users ON users.id = users_settings.user_id SET users_settings.events_won = users_settings.events_won + ? WHERE users.username = ?")) {
                    statement.setInt(1, amount);
                    statement.setString(2, username);
                    found = statement.executeUpdate() > 0;
                }
            }
        }

        if (!found) {
            gameClient.getHabbo().whisper("User '" + username + "' was not found.");
            return true;
        }

        gameClient.getHabbo().whisper("Awarded " + amount + " event win" + (amount == 1 ? "" : "s") + " to " + username + ".");

        // Show the winner a Solana Hotel popup (only possible while they're online).
        if (target != null) {
            target.getClient().sendResponse(new GenericAlertComposer("Congratulations! You won an event and have been awarded " + amount + " Events Won!"));
        }

        return true;
    }
}
