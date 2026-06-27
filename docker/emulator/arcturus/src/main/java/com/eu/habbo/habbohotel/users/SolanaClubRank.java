package com.eu.habbo.habbohotel.users;

import com.eu.habbo.Emulator;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Solana Hotel: keeps a member's rank in sync with their Solana Club (HABBO_CLUB) subscription.
 *
 * Rules:
 *  - Member (rank 1) with active SC  -> promoted to SC (rank 2, gold "SC" prefix).
 *  - SC (rank 2) whose SC expired    -> demoted back to Member (rank 1).
 *  - KOL (rank 3) and staff (rank 4+) are never touched, so a KOL keeps the green "KOL"
 *    prefix even while subscribed to SC (rank 3 > rank 2 overrides SC).
 *
 * Ranks 2 and 3 carry the same in-game permissions as rank 1 (configured in the permissions
 * table); they exist purely to drive the chat prefix.
 */
public class SolanaClubRank {
    private static final Logger LOGGER = LoggerFactory.getLogger(SolanaClubRank.class);

    public static final int MEMBER_RANK = 1;
    public static final int SC_RANK = 2;

    private SolanaClubRank() {
    }

    /**
     * Reconciles an online user's rank with their SC subscription state. No-op for guests,
     * KOL (3) and staff (4+); only swaps between Member (1) and SC (2). Safe to call repeatedly:
     * it only changes the rank when it actually differs from the target.
     */
    public static void reconcile(Habbo habbo) {
        if (habbo == null || habbo.getHabboInfo() == null || habbo.getHabboInfo().isGuest()) {
            return;
        }

        int currentRank = habbo.getHabboInfo().getRank().getId();
        if (currentRank != MEMBER_RANK && currentRank != SC_RANK) {
            return; // KOL / staff are managed manually, never by SC.
        }

        int targetRank = habbo.getHabboStats().hasActiveClub() ? SC_RANK : MEMBER_RANK;
        if (targetRank == currentRank) {
            return;
        }

        try {
            Emulator.getGameEnvironment().getHabboManager().setRank(habbo.getHabboInfo().getId(), targetRank, false);
        } catch (Exception e) {
            LOGGER.error("Failed to reconcile SC rank for user #" + habbo.getHabboInfo().getId(), e);
        }
    }

    /**
     * Convenience overload that reconciles a user by id if they are currently online.
     * Offline users are reconciled on their next login (see SecureLoginEvent).
     */
    public static void reconcile(int userId) {
        reconcile(Emulator.getGameEnvironment().getHabboManager().getHabbo(userId));
    }
}
