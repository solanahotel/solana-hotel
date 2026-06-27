<x-app-layout>
    @push('title', __('Wired'))

    <style>
        .wg-content{ color:#e9ebf0; line-height:1.65; }
        /* Intro — centered, same feel as the Events page */
        .wg-intro{ text-align:center; max-width:760px; margin:0 auto 1.2rem; }
        .wg-intro h3{ color:#fff; font-size:1.1rem; font-weight:700; margin:1.5rem 0 .6rem; }
        .wg-intro h3:first-child{ margin-top:0; }
        .wg-intro p{ color:#cbd0d8; margin:0 auto .9rem; max-width:660px; }
        .wg-intro b{ color:#fff; }
        .wg-steps{ list-style:none; margin:.4rem auto 1rem; padding:0; max-width:560px; text-align:left; }
        .wg-steps li{ position:relative; padding:.55rem 0 .55rem 2.4rem; color:#cbd0d8; }
        .wg-steps li b{ color:#fff; }
        .wg-steps .n{ position:absolute; left:0; top:.4rem; width:27px; height:27px; border-radius:50%;
                      background:#ac93da; color:#1a1430; font-weight:800; font-size:.8rem;
                      display:flex; align-items:center; justify-content:center; }
        /* Categories */
        .wg-cat{ margin-top:1.8rem; }
        .wg-cat h2{ color:#fff; font-size:1.06rem; font-weight:700; text-align:center; margin:0 0 .35rem; }
        .wg-cat h2 .cnt{ font-size:.7rem; color:#1a1430; background:#ac93da; border-radius:999px;
                         padding:2px 8px; margin-left:6px; vertical-align:middle; font-weight:800; }
        .wg-cat .cd{ color:#aab0bd; font-size:.92rem; text-align:center; max-width:700px; margin:0 auto 1.1rem; line-height:1.55; }
        .wg-cat .cd b{ color:#dfe3ea; }
        .wg-grid{ display:grid; grid-template-columns:repeat(auto-fill,minmax(248px,1fr)); gap:10px; }
        .wg-item{ display:flex; gap:11px; align-items:center; background:#21242e; border:1px solid #2c313d;
                  border-radius:10px; padding:10px; }
        .wg-ic{ width:46px; height:46px; flex:0 0 46px; display:flex; align-items:center; justify-content:center;
                background:#191b22; border-radius:8px; }
        .wg-ic img{ max-width:40px; max-height:40px; image-rendering:pixelated; }
        .wg-nm{ font-weight:600; font-size:12.5px; color:#fff; line-height:1.3; }
        .wg-code{ font-size:10px; color:#8a909c; margin-top:1px; }
    </style>

    <div class="col-span-12 space-y-4">
        <div class="relative flex flex-col gap-y-8 overflow-hidden rounded p-3 shadow-sm bg-gray-800 text-gray-100">
            {{-- Image header (same style as an article / the Events page) --}}
            <div class="relative flex h-24 flex-col items-center justify-center gap-y-1 overflow-hidden rounded px-2 text-white"
                 style="background: url({{ asset('storage/' . setting('default_article_image', 'website_news_images/default.png')) }}) center; background-size: cover;">
                <div class="absolute h-full w-full bg-black/50"></div>

                <p class="relative w-full truncate text-center text-xl font-semibold lg:text-2xl xl:text-3xl">Wired</p>
                <p class="relative w-full truncate text-center">Make your room do things</p>
            </div>

            <div class="px-2 wg-content">
                {{-- What is Wired? --}}
                <div class="wg-intro">
                    <h3>What is Wired?</h3>
                    <p>With Wired furniture you can make your room
                       <b>do things</b>. Open doors, give points, teleport users, move furni, run whole games — all
                       without writing any code.</p>

                    <h3>How it works</h3>
                    <p>Every Wired setup is a small stack of three kinds of furniture:</p>
                    <ul class="wg-steps">
                        <li><span class="n">1</span><b>Triggers</b> — the “when”. They start the sequence the moment something happens.</li>
                        <li><span class="n">2</span><b>Conditions</b> — the “if”. Optional checks that decide whether the effects run.</li>
                        <li><span class="n">3</span><b>Effects</b> — the “then”. The actions that actually happen.</li>
                    </ul>
                    <p>Place the furniture in your room, double-click each piece to set it up (keywords, delays, targets),
                       then stack several effects under one trigger to build anything from a simple door to a full game.
                       Below is every Wired item in the Shop, grouped by what it does.</p>
                </div>

                {{-- Every wired item, by category --}}
                @foreach ($categories as $cat)
                    @if (count($cat['items']))
                        <div class="wg-cat">
                            <h2>{!! $cat['title'] !!} <span class="cnt">{{ count($cat['items']) }}</span></h2>
                            <p class="cd">{!! $cat['intro'] !!}</p>
                            <div class="wg-grid">
                                @foreach ($cat['items'] as $it)
                                    <div class="wg-item">
                                        <div class="wg-ic">
                                            <img src="{{ $it['icon'] }}" alt="" onerror="this.style.display='none'">
                                        </div>
                                        <div>
                                            <div class="wg-nm">{{ $it['name'] }}</div>
                                            <div class="wg-code">{{ $it['item_name'] }}</div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
