package com.eu.habbo.messages.outgoing.rooms.users;

import com.eu.habbo.habbohotel.rooms.Room;
import com.eu.habbo.habbohotel.users.Habbo;
import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.messages.outgoing.MessageComposer;
import com.eu.habbo.messages.outgoing.Outgoing;

public class RoomUserNameChangedComposer extends MessageComposer {

    private final int userId;
    private final int roomId;
    private final String name;

    public RoomUserNameChangedComposer(Habbo habbo) {
        this(habbo, false);
    }

    public RoomUserNameChangedComposer(Habbo habbo, boolean includePrefix) {
        this.userId = habbo.getHabboInfo().getId();
        this.roomId = habbo.getRoomUnit().getId();
        // Solana Hotel: render the rank prefix before the name.
        // Staff (rank >= 4, e.g. Administrator) also get their whole name coloured (admin names show red).
        // Member-tier prefixed ranks (SC = 2, KOL = 3) colour ONLY the prefix; the username keeps its normal colour.
        if (includePrefix) {
            String prefixColor = habbo.getHabboInfo().getRank().getPrefixColor();
            String coloredPrefix = Room.PREFIX_FORMAT.replace("%color%", prefixColor).replace("%prefix%", habbo.getHabboInfo().getRank().getPrefix());
            if (habbo.getHabboInfo().getRank().getId() >= 4) {
                this.name = coloredPrefix + "<font color=\"" + prefixColor + "\">" + habbo.getHabboInfo().getUsername() + "</font>";
            } else {
                this.name = coloredPrefix + habbo.getHabboInfo().getUsername();
            }
        } else {
            this.name = habbo.getHabboInfo().getUsername();
        }
    }

    public RoomUserNameChangedComposer(int userId, int roomId, String name) {
        this.userId = userId;
        this.roomId = roomId;
        this.name = name;
    }

    @Override
    protected ServerMessage composeInternal() {
        this.response.init(Outgoing.RoomUserNameChangedComposer);
        this.response.appendInt(this.userId);
        this.response.appendInt(this.roomId);
        this.response.appendString(this.name);
        return this.response;
    }
}