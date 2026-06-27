{{-- =====================================================================
     Solana Hotel — CLEAN landing variant. Minimal, single-screen, UI-focused.
     Non-destructive: original + detailed variant untouched. Rendered only when
     ?landing=clean or website_settings.landing_v2 = '2'/'clean' (see HomeController).
     Reuses the shared wallet-connect partial as the single CTA. Bare header + footer.
===================================================================== --}}
<x-landing-layout :header="false" :footer="false">
@php
    $hotelName = setting('hotel_name', 'Solana Hotel');
    $logo      = setting('cms_logo');
    $imager    = setting('avatar_imager');
    $count     = $onlineCount ?? 0;
    $cast      = ($lobbyAvatars ?? collect())->take(2);

    // Contract address (CA / $HOTEL mint). Prefers HOTEL_DISPLAY_CA (lets us announce the real CA
    // before the token is deployed); falls back to the live HOTEL_MINT. Display + copy only.
    $contractAddress = config('solana.display_ca') ?: (config('solana.hotel_mint') ?: '');
    $caDisplay = $contractAddress
        ? (strlen($contractAddress) > 16 ? substr($contractAddress, 0, 5) . '…' . substr($contractAddress, -4) : $contractAddress)
        : 'coming soon';
@endphp

<section class="shc-hero">
    <div class="shc-bg"></div>
    <span class="shc-blob shc-blob--1"></span>
    <span class="shc-blob shc-blob--2"></span>
    <span class="shc-blob shc-blob--3"></span>
    <span class="shc-cloud shc-cloud--1"></span>
    <span class="shc-cloud shc-cloud--2"></span>

    <div class="shc-inner">
        <span class="shc-pill">
            <span class="shc-dot"></span>{{ $count }} {{ \Illuminate\Support\Str::plural('player', $count) }} online
        </span>

        <h1 class="shc-wordmark">
            <img class="shc-logo" src="{{ asset($logo) }}" alt="{{ $hotelName }}">
        </h1>

        <p class="shc-tag">A pixel hotel where <b>the grind actually pays</b>. Hang out, build, play games, collect and trade your way to the top.</p>

        @include('partials.wallet-connect')
    </div>

    <div class="shc-stage">
        <div class="shc-floor"></div>
        <div class="shc-cast">
            @forelse($cast as $i => $resident)
                @php $dir = $i % 2 ? 4 : 2; @endphp
                <img class="shc-resident" style="--i: {{ $i }};"
                     src="{{ $imager }}{{ $resident->look }}&direction={{ $dir }}&head_direction={{ $dir }}&gesture=sml&size=l"
                     alt="{{ $resident->username }}" title="{{ $resident->username }}"
                     loading="lazy" onerror="this.style.display='none'">
            @empty
                <div class="shc-empty">The lobby's quiet — be the first one in ✨</div>
            @endforelse
        </div>
    </div>

    {{-- Contract address pill (copy-to-clipboard) --}}
    <button type="button" class="shc-ca" data-ca="{{ $contractAddress }}" onclick="shcCopyCA(this)" title="Copy contract address">
        <span class="shc-ca-tag">CA:</span>
        <span class="shc-ca-value">{{ $caDisplay }}</span>
        <svg class="shc-ca-copy" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="9" y="9" width="11" height="11" rx="2"></rect>
            <path d="M5 15V5a2 2 0 0 1 2-2h10"></path>
        </svg>
    </button>
</section>

{{-- Custom footer: clickable copyright (opens info popup) + X button --}}
<footer class="shc-footer">
    <button type="button" class="shc-foot-copy" onclick="shcOpenInfo()">&copy; {{ date('Y') }} {{ $hotelName }}</button>
    <a class="shc-foot-x" href="https://x.com/PlaySolanaHotel" target="_blank" rel="noopener" aria-label="Follow {{ $hotelName }} on X">
        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path>
        </svg>
    </a>
</footer>

{{-- Info popup (opened by the copyright text) --}}
<div id="shc-info" class="shc-modal" hidden>
    <div class="shc-modal-overlay" onclick="shcCloseInfo()"></div>
    <div class="shc-modal-card" role="dialog" aria-modal="true" aria-label="{{ $hotelName }}">
        <button type="button" class="shc-modal-x" onclick="shcCloseInfo()" aria-label="Close">&times;</button>
        <div class="shc-modal-badge">
            <img src="{{ asset('/assets/images/dusk/solana-building.png') }}" alt="" class="shc-modal-icon">
        </div>
        <img class="shc-modal-title" src="{{ asset($logo) }}" alt="{{ $hotelName }}">
        <p class="shc-modal-text">&copy; {{ date('Y') }} Solana Hotel is a not for profit educational project Solana &amp; is in no way affiliated with Sulake Corporation Oy.</p>
        <button type="button" class="shc-modal-ok" onclick="shcCloseInfo()">Got it</button>
    </div>
</div>

{{-- Copy toast --}}
<div id="shc-toast" class="shc-toast" role="status" aria-live="polite"></div>

@include('partials.landing-clean-styles')

<script>
(function () {
    const modal = document.getElementById('shc-info');

    window.shcOpenInfo = function () {
        modal.hidden = false;
        requestAnimationFrame(() => modal.classList.add('is-open'));
    };
    window.shcCloseInfo = function () {
        modal.classList.remove('is-open');
        setTimeout(() => { modal.hidden = true; }, 200);
    };
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.hidden) window.shcCloseInfo();
    });

    let toastTimer = null;
    window.shcToast = function (msg) {
        const t = document.getElementById('shc-toast');
        t.textContent = msg;
        t.classList.add('is-show');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => t.classList.remove('is-show'), 2200);
    };

    window.shcCopyCA = function (el) {
        const ca = (el.getAttribute('data-ca') || '').trim();
        if (!ca) { window.shcToast('Contract address coming soon'); return; }
        const done = () => window.shcToast('Contract address copied to clipboard');
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(ca).then(done).catch(() => fallback(ca, done));
        } else {
            fallback(ca, done);
        }
    };
    function fallback(text, done) {
        const ta = document.createElement('textarea');
        ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); done(); } catch (e) {}
        document.body.removeChild(ta);
    }
})();
</script>
</x-landing-layout>
