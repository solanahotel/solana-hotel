package com.eu.habbo.messages.outgoing.generic.alerts;

import com.eu.habbo.messages.ServerMessage;
import com.eu.habbo.messages.outgoing.MessageComposer;
import com.eu.habbo.messages.outgoing.Outgoing;

/**
 * Solana Hotel: a notification popup with a CUSTOM title (the plain GenericAlert always uses the
 * fixed "notifications.broadcast.title"). Maps to the Nitro client SimpleAlertMessageEvent
 * (IncomingHeader.NOTIFICATION_SIMPLE_ALERT = 5100): first string = body, second = title.
 * Use "\r" inside the body for line breaks (the client renders them as &lt;br/&gt;).
 */
public class SimpleAlertWithTitleComposer extends MessageComposer {
    private final String message;
    private final String title;

    public SimpleAlertWithTitleComposer(String message, String title) {
        this.message = message;
        this.title = title;
    }

    @Override
    protected ServerMessage composeInternal() {
        this.response.init(Outgoing.SimpleAlertComposer);
        this.response.appendString(this.message);
        this.response.appendString(this.title);
        return this.response;
    }
}
