package com.eu.habbo.core;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

import java.util.Map;

public class CreditsScheduler extends Scheduler {

    private static final Logger LOGGER = LoggerFactory.getLogger(CreditsScheduler.class);

    public static boolean IGNORE_HOTEL_VIEW;
    public static boolean IGNORE_IDLED;
    public static double HC_MODIFIER;

    public CreditsScheduler() {

        super(Emulator.getConfig().getInt("hotel.auto.credits.interval"));
        this.reloadConfig();
    }

    public void reloadConfig() {
        if (Emulator.getConfig().getBoolean("hotel.auto.credits.enabled")) {
            IGNORE_HOTEL_VIEW = Emulator.getConfig().getBoolean("hotel.auto.credits.ignore.hotelview");
            IGNORE_IDLED = Emulator.getConfig().getBoolean("hotel.auto.credits.ignore.idled");
            HC_MODIFIER = Emulator.getConfig().getDouble("hotel.auto.credits.hc_modifier", 1.0);

            if (this.disposed) {
                this.disposed = false;
                this.run();
            }
        } else {
            this.disposed = true;
        }
    }

    @Override
    public void run() {
        super.run();

        // Solana Hotel: passive room-owner reward — pays room owners per visitor every tick
        // (~30 min), online + offline. Independent of the per-user active-time faucet below.
        try {
            com.eu.habbo.habbohotel.users.EconomyLog.grantRoomOwnerPassive();
        } catch (Exception e) {
            LOGGER.error("grantRoomOwnerPassive tick failed", e);
        }

        Habbo habbo;
        for (Map.Entry<Integer, Habbo> map : Emulator.getGameEnvironment().getHabboManager().getOnlineHabbos().entrySet()) {
            habbo = map.getValue();

            try {
                if (habbo != null) {
                    if (habbo.getHabboInfo().getCurrentRoom() == null && IGNORE_HOTEL_VIEW)
                        continue;

                    if (habbo.getRoomUnit().isIdle() && IGNORE_IDLED)
                        continue;

                    // Solana Hotel: active-time faucet — capped per day, member-multiplied, ledger-logged.
                    // Idle/hotel-view skips above ensure this only pays genuinely-active players (anti-idle-farming).
                    com.eu.habbo.habbohotel.users.EconomyLog.grantFaucet(habbo, "active_time",
                            Emulator.getConfig().getInt("solana.faucet.active_time.amount", 10),
                            Emulator.getConfig().getInt("solana.faucet.active_time.cap", 30));
                }
            } catch (Exception e) {
                LOGGER.error("Caught exception", e);
            }
        }
    }

    public boolean isDisposed() {
        return this.disposed;
    }

    public void setDisposed(boolean disposed) {
        this.disposed = disposed;
    }
}
