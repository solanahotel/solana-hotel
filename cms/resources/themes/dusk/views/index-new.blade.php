{{-- =====================================================================
     Solana Hotel — NEW landing ("The Lobby"). Bright, playful, Habbo-styled.
     Non-destructive: the original index.blade.php is untouched. Rendered only
     when ?landing=new or website_settings.landing_v2 = '1' (see HomeController).
     Reuses the shared wallet-connect partial as the primary CTA.
===================================================================== --}}
<x-landing-layout>
@php
    $hotelName = setting('hotel_name', 'Solana Hotel');
    $imager    = setting('avatar_imager');
    $count     = $onlineCount ?? 0;
    // intentional placement: back row (small/high), front row (big/low)
    $spots = [
        ['l' => 13, 'b' => 45, 's' => 0.72, 'z' => 2, 'd' => 2],
        ['l' => 39, 'b' => 49, 's' => 0.70, 'z' => 1, 'd' => 4],
        ['l' => 63, 'b' => 46, 's' => 0.74, 'z' => 2, 'd' => 2],
        ['l' => 85, 'b' => 50, 's' => 0.68, 'z' => 1, 'd' => 4],
        ['l' => 19, 'b' => 15, 's' => 1.02, 'z' => 6, 'd' => 2],
        ['l' => 45, 'b' => 11, 's' => 1.10, 'z' => 7, 'd' => 4],
        ['l' => 69, 'b' => 15, 's' => 1.00, 'z' => 6, 'd' => 3],
        ['l' => 90, 'b' => 19, 's' => 0.92, 'z' => 5, 'd' => 4],
    ];
@endphp

{{-- ===================== HERO ===================== --}}
<section class="sh-hero" id="top">
    <div class="sh-hero-sky"></div>
    <div class="sh-clouds" data-parallax data-depth="0.25">
        <span class="sh-cloud sh-cloud--1"></span>
        <span class="sh-cloud sh-cloud--2"></span>
        <span class="sh-cloud sh-cloud--3"></span>
    </div>

    <div class="sh-hero-inner">
        <div class="sh-hero-copy sh-reveal">
            <span class="sh-kicker">
                <span class="sh-live-dot"></span>{{ $count }} {{ \Illuminate\Support\Str::plural('player', $count) }} online now
            </span>
            <h1 class="sh-h1">Come hang out at the comfiest hotel on the web.</h1>
            <p class="sh-lede">
                Build your own rooms, meet new people, collect rare furni, and trade it
                all in a little pixel world that's <em>actually</em> yours.
            </p>

            @include('partials.wallet-connect')

            <a href="#about" class="sh-scrollcue">take a look around <span class="sh-scrollcue-arrow">↓</span></a>
        </div>

        <div class="sh-hero-stage sh-reveal">
            <div class="sh-lobby" id="lobby">
                <div class="sh-lobby-glow"></div>
                <div class="sh-room" data-parallax data-depth="0.06">
                    <div class="sh-room-wall">
                        <span class="sh-window"></span>
                        <span class="sh-window"></span>
                    </div>
                    <div class="sh-room-floor"></div>
                    <div class="sh-rug"></div>
                    <span class="sh-furni sh-furni--plant">🪴</span>

                    <div class="sh-cast">
                        @forelse($lobbyAvatars as $i => $resident)
                            @php $s = $spots[$i % count($spots)]; $dir = $i % 2 ? 4 : 2; @endphp
                            <img class="sh-resident"
                                 style="left: {{ $s['l'] }}%; bottom: {{ $s['b'] }}%; --s: {{ $s['s'] }}; z-index: {{ $s['z'] }}; --i: {{ $i }}; --bob: {{ $s['d'] }}s;"
                                 src="{{ $imager }}{{ $resident->look }}&direction={{ $dir }}&head_direction={{ $dir }}&gesture=sml&size=l"
                                 alt="{{ $resident->username }}"
                                 title="{{ $resident->username }}"
                                 loading="lazy"
                                 onerror="this.style.display='none'">
                        @empty
                            <div class="sh-empty-room">The lobby's quiet — be the first one in. ✨</div>
                        @endforelse
                    </div>
                </div>

                <div class="sh-online-badge">
                    <span class="sh-live-dot"></span>
                    <strong>{{ $count }}</strong>&nbsp;online
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===================== WHAT IS ===================== --}}
<section class="sh-band sh-band--cream" id="about">
    <div class="sh-wrap sh-two">
        <div class="sh-reveal">
            <span class="sh-tag">what is this place</span>
            <h2 class="sh-h2">A little pixel hotel that's actually yours.</h2>
            <p class="sh-body">
                {{ $hotelName }} is a social pixel hotel: drop into rooms, decorate your own
                space, throw events, and meet a whole world of people. It plays like the
                pixel hotels you grew up with — just brighter, friendlier, and run by the players in it.
            </p>
            <ul class="sh-checks">
                <li>Hang out in live rooms with real people</li>
                <li>Build and decorate to your heart's content</li>
                <li>Collect furni, badges and rare finds</li>
            </ul>
        </div>
        <div class="sh-reveal sh-postcard">
            <div class="sh-postcard-inner">
                <span class="sh-postcard-iso"></span>
                <span class="sh-postcard-label">welcome to the lobby</span>
            </div>
        </div>
    </div>
</section>

{{-- ===================== THINGS TO DO ===================== --}}
<section class="sh-band sh-band--sky">
    <div class="sh-wrap">
        <div class="sh-reveal sh-center">
            <span class="sh-tag">things to do</span>
            <h2 class="sh-h2">There's always something going on.</h2>
        </div>
        <div class="sh-cards">
            @php
                $todo = [
                    ['e' => '🛋️', 'c' => 'sun',    't' => 'Decorate rooms',   'd' => 'Lay floors, hang walls, and arrange furni until a room feels like home.'],
                    ['e' => '🤝', 'c' => 'bubble', 't' => 'Meet people',      'd' => 'Wander into public rooms, make friends, and find your crew.'],
                    ['e' => '💎', 'c' => 'mint',   't' => 'Collect rares',    'd' => 'Hunt down limited furni and badges that hold real value.'],
                    ['e' => '🏆', 'c' => 'sky',    't' => 'Climb the boards', 'd' => 'Earn credits, win events, and make a name for yourself.'],
                ];
            @endphp
            @foreach($todo as $card)
                <div class="sh-card sh-reveal" data-accent="{{ $card['c'] }}">
                    <span class="sh-card-emoji">{{ $card['e'] }}</span>
                    <h3 class="sh-card-title">{{ $card['t'] }}</h3>
                    <p class="sh-card-text">{{ $card['d'] }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ===================== REAL ECONOMY (understated) ===================== --}}
<section class="sh-band sh-band--cream">
    <div class="sh-wrap sh-center">
        <div class="sh-reveal">
            <span class="sh-tag sh-tag--mint">a real economy</span>
            <h2 class="sh-h2">Your stuff is really yours.</h2>
            <p class="sh-body sh-narrow">
                Everything you earn and collect lives in a genuine, player-run economy.
                Play to earn credits, own your items for real, and trade them freely on
                the marketplace. It runs quietly on Solana — you just play.
            </p>
        </div>
        <div class="sh-econ sh-reveal">
            <div class="sh-econ-item"><span class="sh-econ-ico">🎮</span><b>Earn by playing</b><small>Credits from rooms, events &amp; quests.</small></div>
            <div class="sh-econ-item"><span class="sh-econ-ico">🔑</span><b>Truly own it</b><small>Your items are yours to keep or sell.</small></div>
            <div class="sh-econ-item"><span class="sh-econ-ico">🔁</span><b>Trade freely</b><small>A live marketplace, run by players.</small></div>
        </div>
    </div>
</section>

{{-- ===================== HOW TO START ===================== --}}
<section class="sh-band sh-band--sun">
    <div class="sh-wrap sh-center">
        <div class="sh-reveal">
            <span class="sh-tag">how to start</span>
            <h2 class="sh-h2">You're three steps from the door.</h2>
        </div>
        <div class="sh-steps">
            <div class="sh-step sh-reveal"><span class="sh-step-no">1</span><b>Connect your wallet</b><small>Tap connect and approve in Phantom. No password to forget.</small></div>
            <div class="sh-step sh-reveal"><span class="sh-step-no">2</span><b>Pick a username</b><small>Choose your name — it's tied to your wallet for next time.</small></div>
            <div class="sh-step sh-reveal"><span class="sh-step-no">3</span><b>Enter the hotel</b><small>You're in. Find a room and start hanging out.</small></div>
        </div>
        <a href="#top" class="sh-cta sh-cta--big sh-reveal">Connect &amp; come in →</a>
    </div>
</section>

{{-- ===================== LIVE STATS BAND ===================== --}}
<section class="sh-statsband">
    <div class="sh-wrap sh-stats">
        <div class="sh-stat sh-reveal">
            <span class="sh-stat-num"><span class="sh-live-dot"></span>{{ $count }}</span>
            <span class="sh-stat-label">players online now</span>
        </div>
        <div class="sh-stat sh-stat--soon sh-reveal">
            <span class="sh-stat-num">—</span>
            <span class="sh-stat-label">items traded <em>soon</em></span>
        </div>
        <div class="sh-stat sh-stat--soon sh-reveal">
            <span class="sh-stat-num">$HOTEL</span>
            <span class="sh-stat-label">token economy <em>soon</em></span>
        </div>
    </div>
    <div class="sh-social sh-reveal">
        <a href="{{ setting('discord_invitation_link', '#') }}" target="_blank" rel="noopener" class="sh-social-link">Discord</a>
        <a href="{{ setting('twitter_link', 'https://x.com') }}" target="_blank" rel="noopener" class="sh-social-link">X / Twitter</a>
    </div>
</section>

@include('partials.landing-styles')
@include('partials.landing-motion')
</x-landing-layout>
