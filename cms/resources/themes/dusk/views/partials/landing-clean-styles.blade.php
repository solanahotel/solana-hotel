{{-- Self-contained styles for the CLEAN/minimal landing. shc- prefixed (plus the
     sh- wallet classes the shared partial needs, restyled for this page). One landing
     renders at a time, so re-declaring sh- here never clashes with the detailed variant. --}}
<style>
:root{
    --sky:#59C3F0; --sky-deep:#2FA9E0;
    --sun:#FFC93C; --sun-deep:#F5B519;
    --bubble:#FF9DBB; --mint:#5FD6A6;
    --cream:#FFF6E9; --ink:#2A2745; --ink-soft:#6a6589;
    --lilac:#AB9FF2; --lilac-deep:#8a78e0;
}

/* ---- stage ---- */
/* Stop the page at the top/bottom — no rubber-band overscroll past the edges.
   Root bg matches the hero's sky top so any residual bounce never flashes cream. */
html{ overscroll-behavior:none; background:#cdeffd; }
.shc-body{ background:var(--cream); color:var(--ink); font-family:'Nunito',system-ui,sans-serif; overflow-x:hidden; overscroll-behavior:none; }
.shc-hero{ position:relative; min-height:100vh; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:3.2rem 22px 2rem; overflow:hidden; }
.shc-bg{ position:absolute; inset:0; z-index:0; background:linear-gradient(180deg,#cdeffd 0%, #e9f7ff 42%, var(--cream) 100%); }
.shc-blob{ position:absolute; border-radius:50%; filter:blur(8px); opacity:.5; z-index:0; }
.shc-blob--1{ width:240px; height:240px; background:#bfe6ff; top:-40px; left:-50px; }
.shc-blob--2{ width:200px; height:200px; background:#ffe6a6; bottom:8%; right:-40px; opacity:.55; }
.shc-blob--3{ width:150px; height:150px; background:#ffd2e0; top:18%; right:14%; opacity:.4; }
.shc-cloud{ position:absolute; z-index:0; background:#fff; border-radius:50%; opacity:.85; box-shadow:26px 2px 0 0 #fff, -24px 6px 0 -4px #fff; }
.shc-cloud--1{ width:46px; height:46px; top:14%; left:13%; animation:shc-drift 30s ease-in-out infinite; }
.shc-cloud--2{ width:34px; height:34px; top:22%; right:20%; animation:shc-drift 38s ease-in-out infinite reverse; }
@keyframes shc-drift{ 0%,100%{ transform:translateX(-8px) } 50%{ transform:translateX(14px) } }

.shc-inner{ position:relative; z-index:3; display:flex; flex-direction:column; align-items:center; gap:1.15rem; max-width:680px; }

/* ---- online pill ---- */
.shc-pill{ display:inline-flex; align-items:center; gap:.55em; background:rgba(255,255,255,.8); backdrop-filter:blur(6px); border:2px solid rgba(42,39,69,.12); border-radius:999px; padding:.5em .95em; font-weight:800; font-size:.86rem; color:var(--ink); box-shadow:0 6px 18px rgba(42,39,69,.10); }
.shc-dot{ width:.6em; height:.6em; border-radius:50%; background:#33d17a; box-shadow:0 0 0 4px rgba(51,209,122,.22); animation:shc-pulse 1.8s ease-in-out infinite; }
@keyframes shc-pulse{ 0%,100%{ transform:scale(1); opacity:1 } 50%{ transform:scale(.65); opacity:.55 } }

/* ---- logo wordmark + tagline ---- */
.shc-wordmark{ margin:.15rem 0 .1rem; line-height:1; }
.shc-logo{ display:block; width:clamp(260px,46vw,480px); height:auto; image-rendering:pixelated; filter:drop-shadow(0 6px 0 rgba(42,39,69,.12)) drop-shadow(0 10px 18px rgba(42,39,69,.14)); }
.shc-tag{ font-size:clamp(1.05rem,2vw,1.32rem); color:var(--ink-soft); max-width:30rem; line-height:1.5; margin:0; }
.shc-tag b{ color:var(--ink); font-weight:800; }

/* ---- wallet CTA (shared partial contract, restyled clean) ---- */
.sh-wallet{ margin:.4rem auto 0; width:100%; max-width:21rem; }
.sh-cta{ display:inline-flex; align-items:center; justify-content:center; gap:.6em; font-family:'Fredoka',sans-serif; font-weight:600; font-size:1.06rem; padding:.92em 1.4em; border:none; border-radius:16px; cursor:pointer; color:var(--ink); background:#fff; box-shadow:0 10px 24px rgba(42,39,69,.16); transition:transform .14s ease, box-shadow .14s ease, background .2s; text-decoration:none; }
.sh-cta:hover{ transform:translateY(-3px); box-shadow:0 16px 30px rgba(42,39,69,.22); }
.sh-cta:active{ transform:translateY(-1px); }
.sh-cta:focus-visible{ outline:4px solid var(--sky); outline-offset:3px; }
.sh-cta:disabled{ opacity:.6; cursor:not-allowed; }
.sh-cta--wallet{ width:100%; background:var(--lilac); color:#fff; box-shadow:0 12px 26px rgba(138,120,224,.45); }
.sh-cta--wallet:hover{ background:var(--lilac-deep); }
.sh-cta--go{ width:100%; margin-top:.55em; background:var(--sun); color:var(--ink); box-shadow:0 12px 24px rgba(245,181,25,.4); }
.sh-cta--go:hover{ background:var(--sun-deep); }
.sh-cta-ico{ width:1.25em; height:1.25em; }
.sh-wallet-status{ font-size:.9rem; color:var(--ink-soft); margin-bottom:.55rem; background:rgba(255,255,255,.7); border:2px dashed #d8cfe6; border-radius:12px; padding:.5em .8em; }
.sh-wallet-status.is-error{ color:#c0392b; border-color:#f1c0b8; background:#fff3f1; }
.sh-username{ margin-top:.9rem; text-align:left; }
.sh-username-hint{ font-size:.9rem; color:var(--ink-soft); }
.sh-username-input{ width:100%; margin-top:.55rem; padding:.72em .9em; border:2px solid rgba(42,39,69,.18); border-radius:14px; font-size:1rem; color:var(--ink); background:#fff; }
.sh-username-input:focus{ outline:none; border-color:var(--sky-deep); box-shadow:0 0 0 3px rgba(89,195,240,.3); }
.sh-username-error{ margin-top:.5rem; font-size:.88rem; color:#c0392b; }
.sh-wallet-foot{ margin-top:.85rem; font-size:.8rem; color:var(--ink-soft); }
.sh-wallet-foot a{ color:var(--lilac-deep); text-decoration:underline; font-weight:700; }
.sh-guest-form{ display:inline; margin:0; }
.sh-guest-link{ background:none; border:none; padding:0; cursor:pointer; color:var(--lilac-deep); text-decoration:underline; font-weight:700; font-family:inherit; font-size:inherit; }
.sh-guest-link:hover{ color:var(--lilac); }
.sh-dot{ opacity:.5; }

/* ---- the cast lineup (signature) ---- */
.shc-stage{ position:relative; z-index:2; margin-top:2.4rem; width:100%; max-width:720px; }
.shc-floor{ position:absolute; left:50%; bottom:14px; transform:translateX(-50%); width:86%; height:30px; background:radial-gradient(closest-side, rgba(42,39,69,.16), rgba(42,39,69,0) 72%); }
.shc-cast{ position:relative; display:flex; align-items:flex-end; justify-content:center; gap:clamp(.2rem,2vw,1.4rem); min-height:190px; }
.shc-resident{ position:relative; height:clamp(120px,20vw,176px); width:auto; image-rendering:pixelated; transform-origin:bottom center; filter:drop-shadow(0 10px 7px rgba(42,39,69,.22)); animation:shc-bob 3.2s ease-in-out infinite; animation-delay:calc(var(--i) * .28s); }
.shc-resident:nth-child(even){ height:clamp(108px,18vw,162px); }
@keyframes shc-bob{ 0%,100%{ transform:translateY(0) } 50%{ transform:translateY(-9px) } }
.shc-empty{ font-family:'Fredoka',sans-serif; font-weight:600; color:var(--ink-soft); padding:2rem 0; }

/* ---- minimal social row ---- */
/* ---- contract address pill (copy to clipboard) ---- */
.shc-ca{ position:relative; z-index:3; margin-top:1.9rem; display:inline-flex; align-items:center; gap:.5rem; cursor:pointer;
    background:rgba(255,255,255,.82); backdrop-filter:blur(6px); border:1.5px solid rgba(42,39,69,.12); border-radius:999px;
    padding:.52rem 1rem; box-shadow:0 6px 16px rgba(42,39,69,.08); transition:transform .14s ease, box-shadow .14s ease, border-color .2s; }
.shc-ca:hover{ transform:translateY(-2px); box-shadow:0 10px 22px rgba(42,39,69,.14); border-color:rgba(42,39,69,.28); }
.shc-ca:active{ transform:translateY(0); }
.shc-ca:focus-visible{ outline:3px solid var(--sky); outline-offset:3px; }
.shc-ca-tag{ font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-weight:800; font-size:.9rem; letter-spacing:.3px; color:var(--ink); }
.shc-ca-value{ font-family:ui-monospace,SFMono-Regular,Menlo,monospace; font-weight:600; font-size:.9rem; color:var(--ink-soft); letter-spacing:.2px; }
.shc-ca-copy{ width:1rem; height:1rem; color:#a7a2bd; flex:0 0 auto; transition:color .2s; }
.shc-ca:hover .shc-ca-copy{ color:var(--ink); }

/* ---- custom footer (copyright + X) ---- */
.shc-footer{ position:relative; z-index:3; display:flex; align-items:center; justify-content:center; gap:.9rem; padding:1.5rem 22px 2rem; background:var(--cream); }
.shc-foot-copy{ background:none; border:none; cursor:pointer; font-family:inherit; font-weight:700; font-size:.92rem; color:var(--ink-soft); padding:.35em .2em; transition:color .2s; }
.shc-foot-copy:hover{ color:var(--ink); text-decoration:underline; }
.shc-foot-x{ display:inline-flex; align-items:center; justify-content:center; width:36px; height:36px; border-radius:50%; color:var(--ink);
    background:rgba(255,255,255,.85); border:1.5px solid rgba(42,39,69,.12); box-shadow:0 4px 12px rgba(42,39,69,.08);
    transition:transform .14s ease, background .2s, color .2s, border-color .2s; }
.shc-foot-x:hover{ transform:translateY(-2px); background:var(--ink); color:#fff; border-color:var(--ink); }
.shc-foot-x svg{ width:15px; height:15px; }

/* ---- info popup ---- */
.shc-modal{ position:fixed; inset:0; z-index:120; display:flex; align-items:center; justify-content:center; padding:20px; }
.shc-modal[hidden]{ display:none; }
.shc-modal-overlay{ position:absolute; inset:0; background:rgba(26,24,42,.55); backdrop-filter:blur(3px); opacity:0; transition:opacity .2s ease; }
.shc-modal.is-open .shc-modal-overlay{ opacity:1; }
.shc-modal-card{ position:relative; width:100%; max-width:430px; background:#fff; border:3px solid var(--outline,#2A2745); border-radius:24px;
    padding:1.6rem 1.6rem 1.7rem; text-align:center; box-shadow:0 24px 60px rgba(42,39,69,.34);
    transform:translateY(14px) scale(.96); opacity:0; transition:transform .22s cubic-bezier(.2,.8,.3,1), opacity .22s ease; }
.shc-modal.is-open .shc-modal-card{ transform:none; opacity:1; }
.shc-modal-x{ position:absolute; top:.6rem; right:.85rem; background:none; border:none; cursor:pointer; font-size:1.7rem; line-height:1; color:var(--ink-soft); }
.shc-modal-x:hover{ color:var(--ink); }
.shc-modal-badge{ width:96px; height:96px; margin:.2rem auto .9rem; display:grid; place-items:center; background:radial-gradient(closest-side,#fff4d6,#ffe7a6); border:3px solid var(--outline,#2A2745); border-radius:24px; box-shadow:0 8px 0 rgba(42,39,69,.10); }
.shc-modal-icon{ width:64px; height:64px; image-rendering:pixelated; }
.shc-modal-title{ width:200px; max-width:72%; height:auto; image-rendering:pixelated; margin:0 auto .9rem; display:block; }
.shc-modal-text{ font-size:.96rem; line-height:1.55; color:var(--ink-soft); margin:0 0 1.3rem; }
.shc-modal-ok{ font-family:'Fredoka',sans-serif; font-weight:600; font-size:1rem; color:#fff; background:var(--lilac); border:none; border-radius:14px; padding:.7em 1.8em; cursor:pointer; box-shadow:0 10px 22px rgba(138,120,224,.4); transition:transform .14s ease, background .2s; }
.shc-modal-ok:hover{ background:var(--lilac-deep); transform:translateY(-2px); }

/* ---- copy toast ---- */
.shc-toast{ position:fixed; left:50%; bottom:26px; transform:translate(-50%,14px); z-index:140; pointer-events:none;
    background:var(--ink); color:#fff; font-weight:700; font-size:.9rem; padding:.7em 1.2em; border-radius:14px;
    box-shadow:0 14px 30px rgba(42,39,69,.34); opacity:0; transition:opacity .2s ease, transform .2s ease; }
.shc-toast.is-show{ opacity:1; transform:translate(-50%,0); }

@media (max-width:560px){
    .shc-cast{ flex-wrap:nowrap; gap:.1rem; }
    .shc-resident{ height:clamp(86px,21vw,120px); }
}
@media (prefers-reduced-motion: reduce){
    .shc-resident,.shc-cloud,.shc-dot{ animation:none !important; }
}
</style>
