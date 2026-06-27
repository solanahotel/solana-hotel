@php($footerHotel = setting('hotel_name'))
@php($footerLogo = setting('cms_logo'))

<footer class="w-full min-h-14 flex items-center justify-center gap-2 bg-gray-900 py-3 px-4">
    <button type="button" onclick="cmsfOpenInfo()"
        class="text-gray-500 hover:text-gray-300 hover:underline font-bold text-sm transition duration-200 ease-in-out">
        &copy; {{ date('Y') }} {{ $footerHotel }}
    </button>

    <a href="https://x.com/PlaySolanaHotel" target="_blank" rel="noopener"
        aria-label="Follow {{ $footerHotel }} on X"
        class="inline-flex items-center text-gray-400 hover:text-white transition duration-200 ease-in-out">
        <svg viewBox="0 0 24 24" fill="currentColor" width="14" height="14" class="w-4 h-4" aria-hidden="true">
            <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path>
        </svg>
    </a>
</footer>

{{-- Info popup: same content as the landing page footer popup --}}
<div id="cmsf-info" class="cmsf-modal" hidden>
    <div class="cmsf-modal-overlay" onclick="cmsfCloseInfo()"></div>
    <div class="cmsf-modal-card" role="dialog" aria-modal="true" aria-label="{{ $footerHotel }}">
        <button type="button" class="cmsf-modal-x" onclick="cmsfCloseInfo()" aria-label="Close">&times;</button>
        <div class="cmsf-modal-badge">
            <img src="{{ asset('/assets/images/dusk/solana-building.png') }}" alt="" class="cmsf-modal-icon">
        </div>
        @if ($footerLogo)
            <img class="cmsf-modal-title" src="{{ asset($footerLogo) }}" alt="{{ $footerHotel }}">
        @else
            <h2 class="cmsf-modal-h">{{ $footerHotel }}</h2>
        @endif
        <p class="cmsf-modal-text">&copy; {{ date('Y') }} {{ $footerHotel }} is a not for profit educational project Solana &amp; is in no way affiliated with Sulake Corporation Oy.</p>
        <button type="button" class="cmsf-modal-ok" onclick="cmsfCloseInfo()">Got it</button>
    </div>
</div>

<style>
.cmsf-modal{position:fixed;inset:0;z-index:1200;display:flex;align-items:center;justify-content:center;padding:20px}
.cmsf-modal[hidden]{display:none}
.cmsf-modal-overlay{position:absolute;inset:0;background:rgba(20,18,30,.6);backdrop-filter:blur(3px);opacity:0;transition:opacity .2s ease}
.cmsf-modal.is-open .cmsf-modal-overlay{opacity:1}
.cmsf-modal-card{position:relative;width:100%;max-width:430px;background:#fff;border:3px solid #2A2745;border-radius:24px;padding:1.9rem 1.6rem 1.5rem;text-align:center;box-shadow:0 24px 60px rgba(0,0,0,.45);transform:translateY(12px);opacity:0;transition:transform .2s ease,opacity .2s ease}
.cmsf-modal.is-open .cmsf-modal-card{transform:none;opacity:1}
.cmsf-modal-x{position:absolute;top:.6rem;right:.85rem;background:none;border:none;cursor:pointer;font-size:1.7rem;line-height:1;color:#6b6880}
.cmsf-modal-x:hover{color:#1a182a}
.cmsf-modal-badge{width:96px;height:96px;margin:.2rem auto .9rem;display:grid;place-items:center;background:radial-gradient(closest-side,#fff4d6,#ffe7a6);border:3px solid #2A2745;border-radius:24px;box-shadow:0 8px 0 rgba(42,39,69,.10)}
.cmsf-modal-icon{width:64px;height:64px;image-rendering:pixelated}
.cmsf-modal-title{width:200px;max-width:72%;height:auto;image-rendering:pixelated;margin:0 auto .9rem;display:block}
.cmsf-modal-h{color:#1a182a;font-size:1.5rem;font-weight:800;margin:0 0 .9rem}
.cmsf-modal-text{font-size:.96rem;line-height:1.55;color:#4a4760;margin:0 0 1.3rem}
.cmsf-modal-ok{font-weight:700;font-size:1rem;color:#fff;background:#8a78e0;border:none;border-radius:14px;padding:.7em 1.8em;cursor:pointer;box-shadow:0 10px 22px rgba(138,120,224,.4);transition:transform .14s ease,background .2s}
.cmsf-modal-ok:hover{background:#6f5fc8;transform:translateY(-2px)}
</style>

<script>
(function () {
    var modal = document.getElementById('cmsf-info');
    if (!modal) return;
    window.cmsfOpenInfo = function () { modal.hidden = false; requestAnimationFrame(function () { modal.classList.add('is-open'); }); };
    window.cmsfCloseInfo = function () { modal.classList.remove('is-open'); setTimeout(function () { modal.hidden = true; }, 200); };
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) window.cmsfCloseInfo(); });
})();
</script>
