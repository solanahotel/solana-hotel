<x-app-layout>
    @push('title', __('Guide'))

    <style>
        [x-cloak]{ display:none !important; }
        /* Guide body — styled to match the dark CMS UI */
        .guide-body h3{ color:#fff; font-size:1.05rem; font-weight:700; margin:0 0 .6rem; }
        .guide-body h3:not(:first-child){ margin-top:1.4rem; }
        .guide-body p{ color:#c7ccd6; line-height:1.6; margin:0 0 .85rem; }
        .guide-body ul, .guide-body ol{ color:#c7ccd6; line-height:1.6; margin:0 0 .95rem; padding-left:1.25rem; }
        .guide-body li{ margin:.3rem 0; }
        .guide-body li::marker{ color:#ac93da; }
        .guide-body b{ color:#fff; font-weight:600; }
        .guide-body code{ background:#171a23; color:#ac93da; padding:.08em .45em; border-radius:6px;
                          font-family:ui-monospace,Menlo,Consolas,monospace; font-size:.86em; }
        .guide-body .shg-tip{ margin-top:1rem; background:rgba(172,147,218,.12); border:1px solid rgba(172,147,218,.35);
                              border-left:3px solid #ac93da; border-radius:10px; padding:.7rem .9rem; color:#d7d2e6;
                              font-size:.92rem; line-height:1.55; }
        /* Commands table */
        .guide-cmd{ width:100%; border-collapse:collapse; margin:.2rem 0 1rem; }
        .guide-cmd td{ padding:.55rem .6rem; border-bottom:1px solid #262932; vertical-align:top; font-size:.9rem; }
        .guide-cmd td:first-child{ white-space:nowrap; width:1%; }
        .guide-cmd code{ background:#171a23; color:#ac93da; padding:.1em .5em; border-radius:6px;
                         font-family:ui-monospace,Menlo,Consolas,monospace; font-size:.85em; }
        .guide-cmd .cmd-desc{ color:#c7ccd6; }
        .sc-tag{ display:inline-block; margin-left:.4rem; font-size:.62rem; font-weight:800; letter-spacing:.4px;
                 background:#ac93da; color:#1a1430; padding:.12em .45em; border-radius:5px; vertical-align:middle; }
    </style>

    <div class="col-span-12" x-data="{ cat: '{{ $categories[0]['id'] }}' }">
        <x-page-header sub-header="Everything you need to know about {{ setting('hotel_name', 'Solana Hotel') }}">
            {{ __('Guide') }}
        </x-page-header>

        <div class="grid grid-cols-12 gap-4 mt-4">
            {{-- Category navigation --}}
            <div class="col-span-12 md:col-span-4 lg:col-span-3 space-y-2">
                @foreach ($categories as $cat)
                    <button type="button" @click="cat = '{{ $cat['id'] }}'"
                            class="w-full flex items-center gap-3 rounded-lg bg-[#2b303c] p-3 text-gray-100 text-left transition-all hover:bg-[#323845]"
                            :class="cat === '{{ $cat['id'] }}' ? 'bg-[#21242e]! ring-2 ring-[#ac93da]' : ''">
                        @if (str_contains($cat['icon'], '/'))
                            <img class="w-7 h-7 object-contain shrink-0" src="{{ $cat['icon'] }}" alt=""
                                 onerror="this.style.display='none'">
                        @else
                            <span class="text-xl w-7 text-center shrink-0">{{ $cat['icon'] }}</span>
                        @endif
                        <span class="font-semibold text-sm">{!! $cat['title'] !!}</span>
                    </button>
                @endforeach
            </div>

            {{-- Category content --}}
            <div class="col-span-12 md:col-span-8 lg:col-span-9">
                @foreach ($categories as $cat)
                    <div x-show="cat === '{{ $cat['id'] }}'" x-cloak
                         class="guide-body rounded-lg bg-[#2b303c] p-6 shadow-sm">
                        @if ($cat['body'] === '__COMMANDS__')
                            <h3>Chat commands</h3>
                            <p>Type these in the chat bar in game. Commands marked
                               <span class="sc-tag">SC</span> are Solana Club extras.</p>
                            @foreach ($commands as $group)
                                <h3>{{ $group['group'] }}</h3>
                                <table class="guide-cmd">
                                    @foreach ($group['items'] as $item)
                                        <tr>
                                            <td><code>{{ $item[0] }}</code>@if ($item[2])<span class="sc-tag">SC</span>@endif</td>
                                            <td class="cmd-desc">{{ $item[1] }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endforeach
                        @else
                            {!! $cat['body'] !!}
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
