<x-filament-panels::page>
    <div wire:poll.5s class="grid grid-cols-1 lg:grid-cols-3 gap-4" style="min-height: 62vh;">

        {{-- open tickets --}}
        <div class="lg:col-span-1 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 overflow-hidden flex flex-col">
            <div class="px-4 py-3 border-b border-gray-200 dark:border-white/10 font-semibold text-sm">
                Open tickets ({{ count($this->openTickets) }})
            </div>
            <div class="flex-1 overflow-y-auto divide-y divide-gray-100 dark:divide-white/5" style="max-height: 62vh;">
                @forelse ($this->openTickets as $t)
                    <button type="button" wire:click="select({{ $t['id'] }})"
                        class="w-full text-left px-4 py-3 transition hover:bg-gray-50 dark:hover:bg-white/5 {{ $selectedId === $t['id'] ? 'bg-primary-50 dark:bg-primary-500/10' : '' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-medium text-sm truncate">{{ $t['subject'] }}</span>
                            @if ($t['needs_reply'])
                                <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-400">Needs reply</span>
                            @else
                                <span class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-full bg-gray-100 text-gray-500 dark:bg-white/10 dark:text-gray-400">Replied</span>
                            @endif
                        </div>
                        <div class="text-xs text-gray-500 mt-1 flex items-center gap-1.5 flex-wrap">
                            @if ($t['category'])
                                <span class="inline-block px-1.5 py-0.5 rounded bg-gray-100 dark:bg-white/10 text-[10px] font-semibold text-gray-600 dark:text-gray-300">{{ $t['category'] }}</span>
                            @endif
                            <span>{{ $t['user'] }} · {{ $t['updated'] }}</span>
                        </div>
                    </button>
                @empty
                    <div class="px-4 py-10 text-center text-sm text-gray-500">No open tickets right now.</div>
                @endforelse
            </div>
        </div>

        {{-- chat --}}
        <div class="lg:col-span-2 rounded-xl border border-gray-200 dark:border-white/10 bg-white dark:bg-gray-900 flex flex-col overflow-hidden">
            @if ($this->selected)
                @php ($s = $this->selected)
                <div class="px-4 py-3 border-b border-gray-200 dark:border-white/10 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="font-semibold text-sm truncate">{{ $s['subject'] }}</div>
                        <div class="text-xs text-gray-500">
                            from {{ $s['user'] }} · {{ $s['open'] ? 'Open' : 'Closed' }}
                            @if ($s['category']) · {{ $s['category'] }} @endif
                            @if ($s['owner_banned'])
                                · <span class="font-semibold text-red-500">support-banned</span>
                            @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        @if ($s['owner_banned'])
                            <x-filament::button color="gray" size="sm" wire:click="unbanUser">Unban</x-filament::button>
                        @else
                            <x-filament::dropdown placement="bottom-end">
                                <x-slot name="trigger">
                                    <x-filament::button color="warning" size="sm">Ban from support</x-filament::button>
                                </x-slot>
                                <x-filament::dropdown.list>
                                    <x-filament::dropdown.list.item wire:click="banUser(7)">7 days</x-filament::dropdown.list.item>
                                    <x-filament::dropdown.list.item wire:click="banUser(30)">30 days</x-filament::dropdown.list.item>
                                    <x-filament::dropdown.list.item wire:click="banUser(0)">Permanent</x-filament::dropdown.list.item>
                                </x-filament::dropdown.list>
                            </x-filament::dropdown>
                        @endif
                        @if ($s['open'])
                            <x-filament::button color="danger" size="sm" wire:click="closeTicket" wire:confirm="Close this ticket? The chat log is kept.">
                                Close ticket
                            </x-filament::button>
                        @endif
                    </div>
                </div>

                <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-gray-50 dark:bg-gray-950/40" style="max-height: 52vh;">
                    @foreach ($s['messages'] as $m)
                        <div class="flex {{ $m['staff'] ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[80%]">
                                <div class="px-3 py-2 rounded-2xl text-sm {{ $m['staff'] ? 'bg-primary-600 text-white rounded-br-sm' : 'bg-white dark:bg-white/10 border border-gray-200 dark:border-white/10 rounded-bl-sm' }}"
                                    style="white-space: pre-wrap; word-break: break-word;">{{ $m['body'] }}</div>
                                <div class="text-[10px] text-gray-400 mt-1 {{ $m['staff'] ? 'text-right' : '' }}">{{ $m['author'] }} · {{ $m['time'] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($s['open'])
                    <form wire:submit="sendReply" class="p-3 border-t border-gray-200 dark:border-white/10 flex items-end gap-2">
                        <textarea wire:model="reply" rows="2" maxlength="2000" placeholder="Reply as staff…"
                            class="flex-1 rounded-lg border-gray-300 dark:border-white/10 dark:bg-white/5 text-sm focus:border-primary-500 focus:ring-primary-500"></textarea>
                        <x-filament::button type="submit" color="primary">Send</x-filament::button>
                    </form>
                @else
                    <div class="p-3 border-t border-gray-200 dark:border-white/10 text-center text-sm text-gray-500">This ticket is closed.</div>
                @endif
            @else
                <div class="flex-1 flex items-center justify-center text-sm text-gray-500 p-10">
                    Select a ticket on the left to view the conversation.
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
