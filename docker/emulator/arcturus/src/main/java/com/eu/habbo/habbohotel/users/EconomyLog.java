package com.eu.habbo.habbohotel.users;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.rooms.Room;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.time.LocalDate;

/**
 * Solana Hotel — credit economy bridge (emulator side).
 *
 * - Writes mint/burn rows to economy_credit_log (the CMS net-change lever).
 * - Grants capped, member-multiplied in-game faucets (active_time, visit_rooms),
 *   enforcing the same daily caps the CMS uses via the shared
 *   economy_faucet_claims table. Grants go through the online Habbo when present
 *   (live credit update) or a direct UPDATE when the user is offline.
 *
 * Faucet amounts/caps are tunable emulator_settings (solana.faucet.*), the member
 * multiplier is solana.member.multiplier. CMS faucets (login/streak/wheel) are
 * handled CMS-side; this covers the in-game ones.
 */
public class EconomyLog {
    private static final Logger LOGGER = LoggerFactory.getLogger(EconomyLog.class);

    // ---- ledger ----------------------------------------------------------

    public static void log(int userId, String direction, int amount, String source) {
        if (amount <= 0 || userId <= 0) {
            return;
        }
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "INSERT INTO economy_credit_log (user_id, direction, amount, source, created_at) VALUES (?, ?, ?, ?, NOW())")) {
            statement.setInt(1, userId);
            statement.setString(2, direction);
            statement.setInt(3, amount);
            statement.setString(4, source);
            statement.execute();
        } catch (Exception e) {
            LOGGER.error("Failed to write economy_credit_log row", e);
        }
    }

    public static void logBurn(int userId, int amount, String source) {
        log(userId, "burn", amount, source);
    }

    public static void logMint(int userId, int amount, String source) {
        log(userId, "mint", amount, source);
    }

    // ---- capped faucets --------------------------------------------------

    /** Grant a capped, member-multiplied faucet to a user (online or offline). Returns granted amount. */
    public static int grantFaucetById(int userId, String faucet, int rawAmount, int baseCap) {
        if (userId <= 0 || rawAmount <= 0) {
            return 0;
        }
        Habbo habbo = Emulator.getGameEnvironment().getHabboManager().getHabbo(userId);
        // Defensive: guests never receive faucet payouts, whatever path calls this.
        if (habbo != null && habbo.getHabboInfo().isGuest()) {
            return 0;
        }
        // Member multiplier (applies to BOTH amount and cap). A per-faucet override
        // `solana.faucet.<faucet>.member.multiplier` wins over the global one when set, so
        // e.g. active_time can pay SC members 2x while other faucets keep the global 1.5x.
        double mult = 1.0;
        if (isMember(userId, habbo)) {
            double globalMult = Emulator.getConfig().getDouble("solana.member.multiplier", 1.5);
            mult = Emulator.getConfig().getDouble("solana.faucet." + faucet + ".member.multiplier", globalMult);
        }
        int earn = (int) Math.floor(rawAmount * mult);
        int cap  = (int) Math.floor(baseCap * mult);

        String today = LocalDate.now().toString();
        int claimed = readClaim(userId, faucet, today);
        int grant = Math.min(earn, cap - claimed);
        if (grant <= 0) {
            return 0;
        }

        if (habbo != null) {
            habbo.giveCredits(grant);   // online: live credit update + packet
        } else {
            addCreditsOffline(userId, grant);
        }
        upsertClaim(userId, faucet, today, grant);
        log(userId, "mint", grant, faucet);
        return grant;
    }

    public static int grantFaucet(Habbo habbo, String faucet, int rawAmount, int baseCap) {
        // Guests are view-only with hard-zero balances — never let a faucet pay them.
        if (habbo == null || habbo.getHabboInfo().isGuest()) {
            return 0;
        }
        return grantFaucetById(habbo.getHabboInfo().getId(), faucet, rawAmount, baseCap);
    }

    /**
     * Called when a habbo enters a room. Rewards the visitor for visiting a NEW room today
     * (visit_rooms). Deduped per (visitor, room, day) so re-entering the same room doesn't re-pay.
     * NOTE: the owner-side "room_visitors" passive reward (credits for visitors in your room) was
     * removed by request — owners no longer earn from visitors.
     */
    public static void onRoomEnter(Habbo habbo, Room room) {
        if (habbo == null || room == null) {
            return;
        }
        // Guests earn nothing — no visit_rooms payouts for spectator visits.
        if (habbo.getHabboInfo().isGuest()) {
            return;
        }
        int visitorId = habbo.getHabboInfo().getId();
        int ownerId = room.getOwnerId();
        if (visitorId <= 0 || visitorId == ownerId) {
            return; // own room (or invalid) — no reward
        }

        String today = LocalDate.now().toString();
        boolean firstVisitToday;
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "INSERT IGNORE INTO economy_room_visits (user_id, room_id, visit_date, created_at) VALUES (?, ?, ?, NOW())")) {
            statement.setInt(1, visitorId);
            statement.setInt(2, room.getId());
            statement.setString(3, today);
            firstVisitToday = statement.executeUpdate() > 0;
        } catch (Exception e) {
            LOGGER.error("Failed economy_room_visits insert", e);
            return;
        }

        if (!firstVisitToday) {
            return; // already counted this room for this visitor today
        }

        grantFaucetById(visitorId, "visit_rooms",
            Emulator.getConfig().getInt("solana.faucet.visit_rooms.amount", 5),
            Emulator.getConfig().getInt("solana.faucet.visit_rooms.cap", 20));
    }

    // ---- passive room-owner reward --------------------------------------

    /**
     * Passive room-owner reward (Solana Hotel). Fired every ~30 min from the CreditsScheduler
     * tick. For every loaded room with visitors present, pays the room OWNER per visitor:
     *   - regular owner:      solana.passive.room_owner.amount        (default 2) credits / visitor
     *   - Solana Club owner:  solana.passive.room_owner.member_amount (default 4) credits / visitor
     * NO cap. "Visitors" = real users currently in the room, EXCLUDING the owner and guests, so an
     * owner sitting alone earns nothing. Online owners get an instant "Solana Hotel" popup with the
     * amount earned + visitor count; offline owners are paid via an offline UPDATE and the popup is
     * queued (economy_passive_pending) for delivery on their next client login.
     */
    public static void grantRoomOwnerPassive() {
        int baseAmount   = Emulator.getConfig().getInt("solana.passive.room_owner.amount", 2);
        int memberAmount = Emulator.getConfig().getInt("solana.passive.room_owner.member_amount", 4);

        for (Room room : Emulator.getGameEnvironment().getRoomManager().getLoadedRooms()) {
            try {
                if (room == null) {
                    continue;
                }
                int ownerId = room.getOwnerId();
                if (ownerId <= 0) {
                    continue;
                }

                // Count real users present, excluding the owner and guests (= visitors).
                int visitors = 0;
                for (Habbo h : room.getHabbos()) {
                    if (h != null && h.getHabboInfo().getId() != ownerId && !h.getHabboInfo().isGuest()) {
                        visitors++;
                    }
                }
                if (visitors <= 0) {
                    continue;
                }

                Habbo owner = Emulator.getGameEnvironment().getHabboManager().getHabbo(ownerId);
                int perUser = isMember(ownerId, owner) ? memberAmount : baseAmount;
                int reward = perUser * visitors;
                if (reward <= 0) {
                    continue;
                }

                if (owner != null) {
                    owner.giveCredits(reward); // live credit update + UserCreditsComposer
                    owner.alert("Passive reward: you earned " + reward + " Credits from " + visitors
                            + " user(s) in your room \"" + room.getName() + "\"!");
                } else {
                    addCreditsOffline(ownerId, reward);
                    queuePassivePending(ownerId, reward, visitors, room.getName());
                }
                log(ownerId, "mint", reward, "room_owner_passive");
            } catch (Exception e) {
                LOGGER.error("grantRoomOwnerPassive failed for a room", e);
            }
        }
    }

    /** Park an offline owner's passive reward so the popup can be shown on their next login. */
    private static void queuePassivePending(int userId, int credits, int usersCount, String roomName) {
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "INSERT INTO economy_passive_pending (user_id, credits, users_count, room_name, created_at) VALUES (?, ?, ?, ?, NOW())")) {
            statement.setInt(1, userId);
            statement.setInt(2, credits);
            statement.setInt(3, usersCount);
            statement.setString(4, roomName);
            statement.execute();
        } catch (Exception e) {
            LOGGER.error("queuePassivePending failed", e);
        }
    }

    /** On login, deliver a single "Solana Hotel" popup summarising passive rewards earned while offline. */
    private static void deliverPassivePending(Habbo habbo) {
        int userId = habbo.getHabboInfo().getId();
        int totalCredits = 0, totalUsers = 0, payouts = 0, maxId = 0;
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "SELECT id, credits, users_count FROM economy_passive_pending WHERE user_id = ? ORDER BY id")) {
            statement.setInt(1, userId);
            try (ResultSet rs = statement.executeQuery()) {
                while (rs.next()) {
                    maxId = rs.getInt(1);
                    totalCredits += rs.getInt(2);
                    totalUsers += rs.getInt(3);
                    payouts++;
                }
            }
        } catch (Exception e) {
            LOGGER.error("deliverPassivePending read failed", e);
            return;
        }

        if (payouts <= 0) {
            return;
        }

        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "DELETE FROM economy_passive_pending WHERE user_id = ? AND id <= ?")) {
            statement.setInt(1, userId);
            statement.setInt(2, maxId);
            statement.execute();
        } catch (Exception e) {
            LOGGER.error("deliverPassivePending delete failed", e);
        }

        habbo.alert("While you were away, your room(s) earned " + totalCredits + " Credits in passive rewards from "
                + totalUsers + " user(s) across " + payouts + " payout(s). Thanks for hosting!");
    }

    // ---- client login (grants + popups) ---------------------------------

    /**
     * Run once when a user finishes logging into the client. Grants the one-time new-player
     * bonus, and on the first login of the day the daily-login + streak bonuses — each with an
     * in-client Hotel popup explaining the reward. Streak resets to 1 if a day was missed.
     */
    public static void handleClientLogin(Habbo habbo) {
        if (habbo == null) {
            return;
        }
        int userId = habbo.getHabboInfo().getId();

        // One-time welcome grant
        if (!hasStartingGrant(userId)) {
            int grant = Emulator.getConfig().getInt("solana.faucet.new_player_grant", 100);
            if (grant > 0) {
                habbo.giveCredits(grant);
                log(userId, "mint", grant, "starting_grant");
                habbo.alert(new String[]{
                    "Welcome to Solana Hotel!",
                    "You received " + grant + " Credits as a welcome gift.",
                    "Enjoy your stay!"
                });
            }
        }

        // First login of the day → daily login + streak (with popup)
        String today = LocalDate.now().toString();
        if (readClaim(userId, "daily_login", today) == 0) {
            int streakDays = updateStreak(userId, today);
            int login = grantFaucetById(userId, "daily_login",
                    Emulator.getConfig().getInt("solana.faucet.daily_login.amount", 50),
                    Emulator.getConfig().getInt("solana.faucet.daily_login.cap", 50));
            int step = Emulator.getConfig().getInt("solana.faucet.streak.step", 10);
            int max  = Emulator.getConfig().getInt("solana.faucet.streak.max", 50);
            int streakReward = grantFaucetById(userId, "streak", Math.min(streakDays * step, max),
                    Emulator.getConfig().getInt("solana.faucet.streak.cap", 50));
            habbo.alert(new String[]{
                "Daily Login Bonus!",
                "+" + login + " Credits for logging in today.",
                "Login streak: Day " + streakDays + "  (+" + streakReward + " Credits)",
                "Come back every day to grow your streak (up to +" + max + ")."
            });
        }

        // Solana Hotel: deliver any passive room-owner rewards earned while this user was offline.
        deliverPassivePending(habbo);

        // Solana Hotel: deliver any queued $HOTEL marketplace popups (buyer/seller) from while offline.
        com.eu.habbo.habbohotel.marketplace.MarketplacePopups.deliver(habbo);
    }

    private static boolean hasStartingGrant(int userId) {
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "SELECT 1 FROM economy_credit_log WHERE user_id = ? AND source = 'starting_grant' LIMIT 1")) {
            statement.setInt(1, userId);
            try (ResultSet rs = statement.executeQuery()) {
                return rs.next();
            }
        } catch (Exception e) {
            LOGGER.error("hasStartingGrant failed", e);
            return true; // fail-safe: don't risk double-granting
        }
    }

    /** Advance/reset the login streak; returns capped day count (1..5). Resets to 1 if a day was missed. */
    private static int updateStreak(int userId, String today) {
        String last = null;
        int current = 0, best = 0;
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "SELECT current_streak, best_streak, last_login_date FROM economy_login_streak WHERE user_id = ?")) {
            statement.setInt(1, userId);
            try (ResultSet rs = statement.executeQuery()) {
                if (rs.next()) {
                    current = rs.getInt(1);
                    best = rs.getInt(2);
                    last = rs.getString(3);
                }
            }
        } catch (Exception e) {
            LOGGER.error("updateStreak read failed", e);
        }

        String yesterday = LocalDate.now().minusDays(1).toString();
        int streak;
        if (last == null) {
            streak = 1;
        } else if (last.equals(today)) {
            return Math.min(current, 5); // already counted today
        } else if (last.equals(yesterday)) {
            streak = current + 1;
        } else {
            streak = 1; // missed a day → reset to 1
        }

        int newBest = Math.max(best, streak);
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "INSERT INTO economy_login_streak (user_id, current_streak, best_streak, last_login_date) VALUES (?, ?, ?, ?) " +
                 "ON DUPLICATE KEY UPDATE current_streak = VALUES(current_streak), best_streak = VALUES(best_streak), last_login_date = VALUES(last_login_date)")) {
            statement.setInt(1, userId);
            statement.setInt(2, streak);
            statement.setInt(3, newBest);
            statement.setString(4, today);
            statement.execute();
        } catch (Exception e) {
            LOGGER.error("updateStreak write failed", e);
        }

        return Math.min(streak, 5);
    }

    // ---- helpers ---------------------------------------------------------

    private static boolean isMember(int userId, Habbo habbo) {
        if (habbo != null) {
            return habbo.getHabboStats().hasActiveClub();
        }
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "SELECT club_expire_timestamp FROM users_settings WHERE user_id = ?")) {
            statement.setInt(1, userId);
            try (ResultSet rs = statement.executeQuery()) {
                if (rs.next()) {
                    return rs.getInt(1) > (System.currentTimeMillis() / 1000L);
                }
            }
        } catch (Exception e) {
            LOGGER.error("isMember lookup failed", e);
        }
        return false;
    }

    private static int readClaim(int userId, String faucet, String date) {
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "SELECT amount FROM economy_faucet_claims WHERE user_id = ? AND faucet = ? AND claim_date = ?")) {
            statement.setInt(1, userId);
            statement.setString(2, faucet);
            statement.setString(3, date);
            try (ResultSet rs = statement.executeQuery()) {
                if (rs.next()) {
                    return rs.getInt(1);
                }
            }
        } catch (Exception e) {
            LOGGER.error("readClaim failed", e);
        }
        return 0;
    }

    private static void upsertClaim(int userId, String faucet, String date, int amount) {
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "INSERT INTO economy_faucet_claims (user_id, faucet, claim_date, amount, created_at, updated_at) " +
                 "VALUES (?, ?, ?, ?, NOW(), NOW()) ON DUPLICATE KEY UPDATE amount = amount + ?, updated_at = NOW()")) {
            statement.setInt(1, userId);
            statement.setString(2, faucet);
            statement.setString(3, date);
            statement.setInt(4, amount);
            statement.setInt(5, amount);
            statement.execute();
        } catch (Exception e) {
            LOGGER.error("upsertClaim failed", e);
        }
    }

    private static void addCreditsOffline(int userId, int amount) {
        try (Connection connection = Emulator.getDatabase().getDataSource().getConnection();
             PreparedStatement statement = connection.prepareStatement(
                 "UPDATE users SET credits = credits + ? WHERE id = ? LIMIT 1")) {
            statement.setInt(1, amount);
            statement.setInt(2, userId);
            statement.execute();
        } catch (Exception e) {
            LOGGER.error("addCreditsOffline failed", e);
        }
    }
}
