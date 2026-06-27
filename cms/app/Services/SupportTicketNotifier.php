<?php

namespace App\Services;

use App\Models\Help\WebsiteHelpCenterTicket;

/**
 * Sends the ticket owner a Solana Hotel popup when staff act on their ticket.
 * Uses NotificationService::queue() so online users get it instantly (RCON) and
 * offline users receive it the next time they come online.
 */
class SupportTicketNotifier
{
    public static function replied(WebsiteHelpCenterTicket $ticket): void
    {
        self::notify($ticket, sprintf(
            'A staff member replied to your support ticket "%s". Open Help & Support to read it.',
            $ticket->title,
        ));
    }

    public static function closed(WebsiteHelpCenterTicket $ticket): void
    {
        self::notify($ticket, sprintf(
            'Your support ticket "%s" has been closed. Thanks for reaching out!',
            $ticket->title,
        ));
    }

    private static function notify(WebsiteHelpCenterTicket $ticket, string $message): void
    {
        $owner = $ticket->user;

        if ($owner) {
            app(NotificationService::class)->queue($owner, $message);
        }
    }
}
