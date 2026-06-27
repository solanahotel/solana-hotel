<?php

namespace App\Http\Controllers\Help;

use App\Http\Controllers\Economy\EmbedController;
use App\Models\Help\WebsiteHelpCenterTicket;
use App\Models\User;
use App\Services\SupportTicketNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Support Center (in-client) — Phase 2: the user side of the live-chat ticket system.
 * Built on website_help_center_tickets (+ _replies). The Support tab in the help embed
 * calls these JSON endpoints and polls for new messages.
 *
 * Anti-spam: a user may have only ONE pending message at a time. They can send again
 * only after a staff member has replied. Enforced server-side in canUserSend().
 *
 * Phase 3 adds the admin reply side (Housekeeping + Mod Tools); Phase 4 adds the
 * Solana Hotel popups (reply/close, incl. offline) and ticket bans.
 */
class SupportEmbedController extends EmbedController
{
    /** Fixed ticket categories. 'Other' covers anything that does not fit. */
    public const CATEGORIES = [
        'General help',
        'Account & login',
        'Wallet & payments',
        'Bug / technical',
        'Report a user',
        'Other',
    ];

    /** A user may open one ticket every this many minutes. */
    private const CREATE_COOLDOWN_MINUTES = 30;

    private function requireUser(Request $request): User
    {
        $user = $this->tokenUser($request);
        abort_if(! $user, 403, 'Not authenticated.');

        return $user;
    }

    /** GET /embed/support/tickets — the signed-in user's tickets (open + archived). */
    public function tickets(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $tickets = WebsiteHelpCenterTicket::where('user_id', $user->id)
            ->with(['replies:id,ticket_id,is_staff,created_at'])
            ->orderByDesc('open')->orderByDesc('updated_at')
            ->get(['id', 'title', 'open', 'category', 'owner_last_seen', 'updated_at']);

        return response()->json([
            'tickets' => $tickets->map(fn ($t) => [
                'id'       => $t->id,
                'subject'  => $t->title,
                'category' => $t->category,
                'open'     => (bool) $t->open,
                'unread'   => $this->isUnreadForOwner($t),
                'updated'  => $t->updated_at ? Carbon::parse($t->updated_at)->diffForHumans() : null,
            ])->values(),
        ]);
    }

    /** GET /embed/support/categories — the fixed category list (for the new-ticket form). */
    public function categories(): JsonResponse
    {
        return response()->json(['categories' => self::CATEGORIES]);
    }

    /** POST /embed/support/tickets — open a new ticket on any topic. */
    public function create(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        // Guests are read-only: they can browse the Guide but cannot open tickets.
        // (BlockGuestActions also blocks this POST; this is defense in depth.)
        if ($user->is_guest) {
            return response()->json(['message' => 'Connect your wallet to open a support ticket.'], 403);
        }

        if ($user->isSupportBanned()) {
            return response()->json(['message' => 'You are currently not allowed to open new support tickets.'], 403);
        }

        // Rate limit: one new ticket every 30 minutes.
        $recent = WebsiteHelpCenterTicket::where('user_id', $user->id)->max('created_at');
        if ($recent && Carbon::parse($recent)->gt(now()->subMinutes(self::CREATE_COOLDOWN_MINUTES))) {
            $readyAt = Carbon::parse($recent)->addMinutes(self::CREATE_COOLDOWN_MINUTES);
            $wait = max(1, (int) ceil(($readyAt->getTimestamp() - now()->getTimestamp()) / 60));
            return response()->json([
                'message' => sprintf('You can open a new ticket every %d minutes. Please wait %d more minute%s, or reply on an existing ticket.',
                    self::CREATE_COOLDOWN_MINUTES, $wait, $wait === 1 ? '' : 's'),
            ], 429);
        }

        $data = $request->validate([
            'subject'  => 'required|string|max:120',
            'message'  => 'required|string|max:2000',
            'category' => ['required', 'string', Rule::in(self::CATEGORIES)],
        ]);

        // The ticket model has $timestamps = false, so set them explicitly.
        $ticket = WebsiteHelpCenterTicket::create([
            'user_id'    => $user->id,
            'title'      => $data['subject'],
            'content'    => $data['message'],
            'category'   => $data['category'],
            'open'       => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return response()->json(['id' => $ticket->id]);
    }

    /** GET /embed/support/ticket?id= — one ticket with its full chat log (also used for polling). */
    public function ticket(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $ticket = WebsiteHelpCenterTicket::where('user_id', $user->id)
            ->with(['user:id,username', 'replies'])
            ->findOrFail($request->query('id'));

        // Opening the ticket marks it read for the owner (clears the unread badge).
        $ticket->update(['owner_last_seen' => now()]);

        return response()->json([
            'id'       => $ticket->id,
            'subject'  => $ticket->title,
            'category' => $ticket->category,
            'open'     => (bool) $ticket->open,
            'messages' => $this->buildMessages($ticket),
            'can_send' => (bool) $ticket->open && $this->canUserSend($ticket),
        ]);
    }

    /**
     * GET /embed/support/unread — badge counts.
     * `user`  = the owner's tickets with an unseen staff reply.
     * `staff` = open tickets awaiting a staff reply (only meaningful for staff).
     */
    public function unread(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $own = WebsiteHelpCenterTicket::where('user_id', $user->id)
            ->with(['replies:id,ticket_id,is_staff,created_at'])
            ->get(['id', 'owner_last_seen']);
        $userUnread = $own->filter(fn ($t) => $this->isUnreadForOwner($t))->count();

        $staffNeedsReply = 0;
        if ($user->isSupportStaff()) {
            $staffNeedsReply = WebsiteHelpCenterTicket::where('open', 1)
                ->with(['replies:id,ticket_id,is_staff'])
                ->get(['id'])
                ->filter(function ($t) {
                    $last = $t->replies->sortBy('id')->last();

                    return $last ? ! $last->is_staff : true;
                })->count();
        }

        return response()->json(['user' => $userUnread, 'staff' => $staffNeedsReply]);
    }

    /** A ticket is unread for its owner when the latest reply is staff and newer than their last view. */
    private function isUnreadForOwner(WebsiteHelpCenterTicket $ticket): bool
    {
        $last = $ticket->replies->sortBy('id')->last();
        if (! $last || ! $last->is_staff) {
            return false;
        }

        return ! $ticket->owner_last_seen
            || Carbon::parse($last->created_at)->gt(Carbon::parse($ticket->owner_last_seen));
    }

    /** POST /embed/support/ticket/message — user sends a message (one at a time). */
    public function message(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $ticket = WebsiteHelpCenterTicket::where('user_id', $user->id)->findOrFail($request->input('id'));

        if (! $ticket->open) {
            return response()->json(['message' => 'This ticket is closed.'], 422);
        }

        if (! $this->canUserSend($ticket)) {
            return response()->json(['message' => 'Please wait for a staff reply before sending another message.'], 429);
        }

        $data = $request->validate(['message' => 'required|string|max:2000']);

        $ticket->replies()->create([
            'user_id'  => $user->id,
            'content'  => $data['message'],
            'is_staff' => 0,
        ]);
        $ticket->update(['updated_at' => now()]); // model has $timestamps = false

        return response()->json(['ok' => true]);
    }

    /** POST /embed/support/ticket/close — user closes (archives) their own ticket. */
    public function close(Request $request): JsonResponse
    {
        $user = $this->requireUser($request);

        $ticket = WebsiteHelpCenterTicket::where('user_id', $user->id)->findOrFail($request->input('id'));
        $ticket->update(['open' => 0, 'updated_at' => now()]);

        // Phase 4 will notify on close.

        return response()->json(['ok' => true]);
    }

    /* ───────────────────────── staff side (Phase 3) ───────────────────────── */

    private function requireStaff(Request $request): User
    {
        // Token-only on purpose. These routes are CSRF-exempt (embed/*); allowing a
        // session fallback would let a malicious page CSRF a logged-in staffer into
        // banning/replying/closing. The web_token is a per-user secret, never sent
        // automatically by the browser, so it can't be forged cross-site.
        $user = $this->tokenUser($request);
        abort_if(! $user || ! $user->isSupportStaff(), 403, 'Staff only.');

        return $user;
    }

    /** GET /embed/support/staff/tickets — every open ticket (the staff inbox). */
    public function staffTickets(Request $request): JsonResponse
    {
        $this->requireStaff($request);

        $tickets = WebsiteHelpCenterTicket::where('open', 1)
            ->with(['user:id,username', 'replies:id,ticket_id,is_staff'])
            ->orderBy('updated_at')
            ->get();

        return response()->json([
            'tickets' => $tickets->map(function ($t) {
                $last = $t->replies->sortBy('id')->last();
                $needsReply = $last ? ! $last->is_staff : true; // no replies => user is waiting

                return [
                    'id'          => $t->id,
                    'subject'     => $t->title,
                    'category'    => $t->category,
                    'user'        => $t->user->username ?? ('#' . $t->user_id),
                    'updated'     => $t->updated_at ? Carbon::parse($t->updated_at)->diffForHumans() : null,
                    'needs_reply' => $needsReply,
                ];
            })->values(),
        ]);
    }

    /** GET /embed/support/staff/ticket?id= — any ticket with its chat log (also the poll endpoint). */
    public function staffTicket(Request $request): JsonResponse
    {
        $this->requireStaff($request);

        $ticket = WebsiteHelpCenterTicket::with(['user:id,username,support_ban_until', 'replies'])->findOrFail($request->query('id'));

        return response()->json([
            'id'           => $ticket->id,
            'subject'      => $ticket->title,
            'category'     => $ticket->category,
            'user'         => $ticket->user->username ?? ('#' . $ticket->user_id),
            'open'         => (bool) $ticket->open,
            'owner_banned' => (bool) optional($ticket->user)->isSupportBanned(),
            'messages'     => $this->buildMessages($ticket),
        ]);
    }

    /** POST /embed/support/staff/message — staff reply (is_staff = 1). */
    public function staffMessage(Request $request): JsonResponse
    {
        $staff = $this->requireStaff($request);

        $ticket = WebsiteHelpCenterTicket::findOrFail($request->input('id'));
        $data = $request->validate(['message' => 'required|string|max:2000']);

        $ticket->replies()->create([
            'user_id'  => $staff->id,
            'content'  => $data['message'],
            'is_staff' => 1,
        ]);
        $ticket->update(['updated_at' => now()]);

        SupportTicketNotifier::replied($ticket);

        return response()->json(['ok' => true]);
    }

    /** POST /embed/support/staff/close — staff closes (archives) any ticket. */
    public function staffClose(Request $request): JsonResponse
    {
        $this->requireStaff($request);

        $ticket = WebsiteHelpCenterTicket::findOrFail($request->input('id'));
        $ticket->update(['open' => 0, 'updated_at' => now()]);

        SupportTicketNotifier::closed($ticket);

        return response()->json(['ok' => true]);
    }

    /** POST /embed/support/staff/ban — ban the ticket owner from opening tickets. days=0 => permanent. */
    public function staffBan(Request $request): JsonResponse
    {
        $this->requireStaff($request);

        $ticket = WebsiteHelpCenterTicket::findOrFail($request->input('id'));
        $days = (int) $request->input('days', 0);
        $until = $days > 0 ? now()->addDays($days) : now()->addYears(100); // permanent = far future

        User::where('id', $ticket->user_id)->update(['support_ban_until' => $until]);

        return response()->json(['ok' => true]);
    }

    /** POST /embed/support/staff/unban — lift the ticket owner's support ban. */
    public function staffUnban(Request $request): JsonResponse
    {
        $this->requireStaff($request);

        $ticket = WebsiteHelpCenterTicket::findOrFail($request->input('id'));
        User::where('id', $ticket->user_id)->update(['support_ban_until' => null]);

        return response()->json(['ok' => true]);
    }

    /** Build the chat log: the ticket body is the first (user) message, then the replies. */
    private function buildMessages(WebsiteHelpCenterTicket $ticket): array
    {
        $username = $ticket->user->username ?? 'You';

        $messages = [[
            'staff'  => false,
            'author' => $username,
            'body'   => (string) $ticket->getRawOriginal('content'),
            'time'   => $this->fmt($ticket->created_at),
        ]];

        foreach ($ticket->replies->sortBy('id') as $reply) {
            $messages[] = [
                'staff'  => (bool) $reply->is_staff,
                'author' => $reply->is_staff ? ($reply->user->username ?? 'Staff') : $username,
                'body'   => (string) $reply->getRawOriginal('content'),
                'time'   => $this->fmt($reply->created_at),
            ];
        }

        return $messages;
    }

    /** Format a timestamp that may be a string (ticket model has $timestamps = false) or a Carbon. */
    private function fmt($value): ?string
    {
        return $value ? Carbon::parse($value)->format('M j, H:i') : null;
    }

    /** A user may send only when the most recent message was from staff (anti-spam). */
    private function canUserSend(WebsiteHelpCenterTicket $ticket): bool
    {
        $last = $ticket->replies()->orderByDesc('id')->first();

        // No replies yet -> only the user's opening message exists -> wait for staff.
        if (! $last) {
            return false;
        }

        return (bool) $last->is_staff;
    }
}
