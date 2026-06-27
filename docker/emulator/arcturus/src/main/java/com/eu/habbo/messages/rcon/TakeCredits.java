package com.eu.habbo.messages.rcon;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.users.Habbo;
import com.google.gson.Gson;
import org.slf4j.Logger;
import org.slf4j.LoggerFactory;

/**
 * Solana Hotel — syncs a CMS-side credit deduction to the online player's client.
 * The DB is already updated (atomically) by the CMS before this RCON call is made.
 * For online players we apply the same deduction to the in-memory state and send
 * a UserCreditsComposer so the wallet display updates immediately.
 * Offline players need no action here — they will load the correct DB value on login.
 */
public class TakeCredits extends RCONMessage<TakeCredits.JSON> {
    private static final Logger LOGGER = LoggerFactory.getLogger(TakeCredits.class);

    public TakeCredits() {
        super(JSON.class);
    }

    @Override
    public void handle(Gson gson, JSON object) {
        if (object.credits <= 0) return;

        Habbo habbo = Emulator.getGameEnvironment().getHabboManager().getHabbo(object.user_id);
        if (habbo == null) {
            this.message = "offline";
            return;
        }

        // giveCredits(-n) calls addCredits(-n) + fires UserCreditsComposer to client.
        // It also calls HabboInfo.run() which writes the updated in-memory value back to DB,
        // which is safe because the CMS's atomic decrement already set the DB to the correct value.
        habbo.giveCredits(-object.credits);
        this.message = "ok";
    }

    static class JSON {
        public int user_id;
        public int credits;
    }
}
