<?php

namespace App\Filament\Pages;

use App\Models\Help\WebsiteHelpCenterTicket;
use App\Services\SupportTicketNotifier;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Housekeeping — Support Tickets (Phase 3, staff reply side).
 * A Livewire page: open tickets on the left, the live chat on the right.
 * Staff replies are saved with is_staff = 1 (same column the in-client Support Center reads),
 * so a reply here unlocks the user's next message and shows up in their client live.
 */
class SupportTickets extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static string|\UnitEnum|null $navigationGroup = 'Hotel';

    protected static ?string $navigationLabel = 'Support Tickets';

    protected static ?int $navigationSort = 50;

    protected string $view = 'filament.pages.support-tickets';

    public ?int $selectedId = null;

    public string $reply = '';

    public static function canAccess(): bool
    {
        return (bool) optional(auth()->user())->isSupportStaff();
    }

    public function getTitle(): string|Htmlable
    {
        return 'Support Tickets';
    }

    /** Live list of open tickets (re-evaluated by wire:poll). */
    public function getOpenTicketsProperty()
    {
        return WebsiteHelpCenterTicket::where('open', 1)
            ->with(['user:id,username', 'replies:id,ticket_id,is_staff'])
            ->orderBy('updated_at')
            ->get()
            ->map(function ($t) {
                $last = $t->replies->sortBy('id')->last();

                return [
                    'id'          => $t->id,
                    'subject'     => $t->title,
                    'category'    => $t->category,
                    'user'        => $t->user->username ?? ('#' . $t->user_id),
                    'updated'     => $t->updated_at ? Carbon::parse($t->updated_at)->diffForHumans() : null,
                    'needs_reply' => $last ? ! $last->is_staff : true,
                ];
            });
    }

    /** The selected ticket with its full chat log. */
    public function getSelectedProperty()
    {
        if (! $this->selectedId) {
            return null;
        }

        $t = WebsiteHelpCenterTicket::with(['user:id,username,support_ban_until', 'replies'])->find($this->selectedId);
        if (! $t) {
            return null;
        }

        $username = $t->user->username ?? 'User';
        $fmt = fn ($v) => $v ? Carbon::parse($v)->format('M j, H:i') : null;

        $messages = [[
            'staff' => false, 'author' => $username,
            'body'  => (string) $t->getRawOriginal('content'), 'time' => $fmt($t->created_at),
        ]];

        foreach ($t->replies->sortBy('id') as $r) {
            $messages[] = [
                'staff'  => (bool) $r->is_staff,
                'author' => $r->is_staff ? ($r->user->username ?? 'Staff') : $username,
                'body'   => (string) $r->getRawOriginal('content'),
                'time'   => $fmt($r->created_at),
            ];
        }

        return [
            'id'           => $t->id,
            'subject'      => $t->title,
            'category'     => $t->category,
            'user'         => $username,
            'open'         => (bool) $t->open,
            'owner_banned' => (bool) optional($t->user)->isSupportBanned(),
            'messages'     => $messages,
        ];
    }

    /** Red badge on the housekeeping nav item showing how many tickets need a reply. */
    public static function getNavigationBadge(): ?string
    {
        $count = WebsiteHelpCenterTicket::where('open', 1)
            ->with(['replies:id,ticket_id,is_staff'])
            ->get(['id'])
            ->filter(function ($t) {
                $last = $t->replies->sortBy('id')->last();

                return $last ? ! $last->is_staff : true;
            })->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function banUser(int $days): void
    {
        $t = WebsiteHelpCenterTicket::find($this->selectedId);
        if (! $t) {
            return;
        }

        $until = $days > 0 ? now()->addDays($days) : now()->addYears(100); // permanent = far future
        \App\Models\User::where('id', $t->user_id)->update(['support_ban_until' => $until]);

        \Filament\Notifications\Notification::make()
            ->title($days > 0 ? "Banned from support for {$days} days." : 'Banned from support permanently.')
            ->success()->send();
    }

    public function unbanUser(): void
    {
        $t = WebsiteHelpCenterTicket::find($this->selectedId);
        if ($t) {
            \App\Models\User::where('id', $t->user_id)->update(['support_ban_until' => null]);
            \Filament\Notifications\Notification::make()->title('Support ban lifted.')->success()->send();
        }
    }

    public function select(int $id): void
    {
        $this->selectedId = $id;
        $this->reply = '';
    }

    public function back(): void
    {
        $this->selectedId = null;
        $this->reply = '';
    }

    public function sendReply(): void
    {
        $this->validate(['reply' => 'required|string|max:2000']);

        $t = WebsiteHelpCenterTicket::find($this->selectedId);
        if (! $t || ! $t->open) {
            return;
        }

        $t->replies()->create(['user_id' => Auth::id(), 'content' => $this->reply, 'is_staff' => 1]);
        $t->update(['updated_at' => now()]);
        $this->reply = '';

        SupportTicketNotifier::replied($t);
    }

    public function closeTicket(): void
    {
        $t = WebsiteHelpCenterTicket::find($this->selectedId);
        if ($t) {
            $t->update(['open' => 0, 'updated_at' => now()]);
            SupportTicketNotifier::closed($t);
        }
    }
}
