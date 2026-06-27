<x-app-layout>
    @push('title', __('Events'))

    <style>
        /* Article-style content, centered. Matches the look of an article page (no sidebar/reactions/comments). */
        .ev-content{ color:#e9ebf0; line-height:1.65; text-align:center; max-width:760px; margin:0 auto; }
        .ev-content h3{ color:#fff; font-size:1.06rem; font-weight:700; margin:1.6rem 0 .6rem; }
        .ev-content h3:first-child{ margin-top:0; }
        .ev-content p{ color:#cbd0d8; margin:0 auto .9rem; max-width:640px; }
        .ev-content p:last-child{ margin-bottom:0; }
        .ev-content b{ color:#fff; font-weight:600; }
        .ev-content .ev-sol{ color:#9be7c4; font-weight:700; }
        .ev-content .ev-x{ color:#ac93da; font-weight:800; text-decoration:none; }
        .ev-content .ev-x:hover{ text-decoration:underline; }
        .ev-content .ev-list{ list-style:none; margin:.5rem auto 1.1rem; padding:0; max-width:560px; }
        .ev-content .ev-list li{ padding:.6rem 0; border-bottom:1px solid rgba(255,255,255,.08); color:#cbd0d8; }
        .ev-content .ev-list li:last-child{ border-bottom:none; }
        .ev-content .ev-wallet{ display:inline-flex; flex-wrap:wrap; align-items:center; justify-content:center; gap:.6rem;
                    margin-top:.6rem; background:rgba(0,0,0,.28); border:1px solid rgba(255,255,255,.09);
                    border-radius:12px; padding:.8rem 1rem; }
    </style>

    <div class="col-span-12 space-y-4">
        <div class="relative flex flex-col gap-y-8 overflow-hidden rounded p-3 shadow-sm bg-gray-800 text-gray-100">
            {{-- Image header (same style as an article header) --}}
            <div class="relative flex h-24 flex-col items-center justify-center gap-y-1 overflow-hidden rounded px-2 text-white"
                 style="background: url({{ asset('storage/' . setting('default_article_image', 'website_news_images/default.png')) }}) center; background-size: cover;">
                <div class="absolute h-full w-full bg-black/50"></div>

                <p class="relative w-full truncate text-center text-xl font-semibold lg:text-2xl xl:text-3xl">
                    {{ __('Events') }}</p>
                <p class="relative w-full truncate text-center">
                    Daily and weekly in-game events where you can win exclusive rare items and real Solana.</p>
            </div>

            {{-- Article-style content, centered --}}
            <div class="px-2 ev-content">
                <h3>Win real Solana</h3>
                <p>We host in-game events <b>every day</b> and <b>every week</b>, where you can win
                   <span class="ev-sol">Solana (SOL)</span> sent straight to your connected wallet.</p>
                <p>We'll announce events on our
                   <a href="https://x.com/PlaySolanaHotel" target="_blank" rel="noopener" class="ev-x">X</a>,
                   website and in-game.</p>

                <h3>The prize pool</h3>
                <p>The pool is funded transparently by the hotel's own economy, from three sources:</p>
                <ul class="ev-list">
                    <li><b>Solana Club</b> — a share of every membership bought with SOL.</li>
                    <li><b>Clothing &amp; Badges</b> — a share of every clothing item and badge bought with SOL.</li>
                    <li><b>$HOTEL creator rewards</b> — the creator rewards earned by the $HOTEL token.</li>
                </ul>

                @if ($prizeWallet)
                    <div class="ev-wallet">
                        <span class="text-gray-400 text-sm">Prize wallet</span>
                        <code class="text-[#ac93da] break-all text-sm">{{ $prizeWallet }}</code>
                        <a href="https://solscan.io/account/{{ $prizeWallet }}" target="_blank" rel="noopener"
                           class="text-sm font-semibold rounded-lg bg-[#ac93da] text-[#1a1430] px-3 py-1.5 hover:opacity-90 transition">
                           View on Solscan ↗
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
