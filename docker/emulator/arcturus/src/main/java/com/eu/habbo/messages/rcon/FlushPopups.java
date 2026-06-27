package com.eu.habbo.messages.rcon;

import com.eu.habbo.Emulator;
import com.eu.habbo.habbohotel.marketplace.MarketplacePopups;
import com.eu.habbo.habbohotel.users.Habbo;
import com.google.gson.Gson;

/**
 * Solana Hotel: the CMS calls this ("flushpopups") right after queueing a marketplace popup so an
 * online user sees it instantly. If the user is offline nothing happens — the queued rows stay and
 * are delivered on their next login (see EconomyLog.handleClientLogin).
 */
public class FlushPopups extends RCONMessage<FlushPopups.JSON> {

    public FlushPopups() {
        super(JSON.class);
    }

    @Override
    public void handle(Gson gson, JSON object) {
        Habbo habbo = Emulator.getGameEnvironment().getHabboManager().getHabbo(object.user_id);
        if (habbo != null) {
            MarketplacePopups.deliver(habbo);
        } else {
            this.status = RCONMessage.HABBO_NOT_FOUND; // offline: queued rows wait for login
        }
    }

    static class JSON {
        int user_id;
    }
}
