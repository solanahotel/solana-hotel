{{-- Self-contained landing styles. All rules are sh- prefixed so they cannot
     affect the rest of the site, and don't depend on Tailwind JIT output. --}}
<style>
:root{
    --sky:#59C3F0; --sky-deep:#2FA9E0;
    --sun:#FFC93C; --sun-deep:#F5B519;
    --bubble:#FF9DBB;
    --mint:#5FD6A6;
    --cream:#FFF6E9;
    --ink:#2A2745; --ink-soft:#5b5775;
    --lilac:#AB9FF2; --lilac-deep:#8a78e0;
    --outline:#2A2745;
    --shadow:0 10px 0 rgba(42,39,69,.10), 0 18px 36px rgba(42,39,69,.16);
}

/* ---- shell ---- */
.sh-landing{ background:var(--cream); color:var(--ink); font-family:'Nunito',system-ui,sans-serif; overflow-x:hidden; }
.sh-landing .sh-main{ display:block; }
.sh-topnav{ position:relative; z-index:40; }
.sh-wrap{ max-width:1120px; margin:0 auto; padding:0 22px; }
.sh-center{ text-align:center; }
.sh-narrow{ max-width:620px; margin-left:auto; margin-right:auto; }

/* ---- type ---- */
.sh-h1{ font-family:'Fredoka',sans-serif; font-weight:700; font-size:clamp(2.1rem,4.6vw,3.6rem); line-height:1.04; letter-spacing:-.5px; margin:.35em 0 .35em; color:var(--ink); }
.sh-h2{ font-family:'Fredoka',sans-serif; font-weight:700; font-size:clamp(1.6rem,3vw,2.5rem); line-height:1.08; margin:.25em 0 .5em; color:var(--ink); }
.sh-lede{ font-size:clamp(1.05rem,1.5vw,1.28rem); line-height:1.55; color:var(--ink-soft); max-width:30rem; }
.sh-lede em{ font-style:normal; color:var(--ink); background:linear-gradient(transparent 62%, #ffe39a 0); padding:0 2px; }
.sh-body{ font-size:1.06rem; line-height:1.6; color:var(--ink-soft); }
.sh-kicker,.sh-tag{ font-family:'Press Start 2P',monospace; font-size:.62rem; letter-spacing:.5px; text-transform:uppercase; display:inline-flex; align-items:center; gap:.55em; line-height:1.6; }
.sh-kicker{ color:var(--ink); background:#fff; border:2px solid var(--outline); border-radius:999px; padding:.55em .9em; box-shadow:0 4px 0 rgba(42,39,69,.12); }
.sh-tag{ color:var(--sky-deep); padding:.2em 0 .6em; }
.sh-tag--mint{ color:#1ea97c; }

.sh-live-dot{ width:.55em; height:.55em; border-radius:50%; background:#33d17a; box-shadow:0 0 0 3px rgba(51,209,122,.25); animation:sh-pulse 1.8s ease-in-out infinite; flex:0 0 auto; }
@keyframes sh-pulse{ 0%,100%{ transform:scale(1); opacity:1 } 50%{ transform:scale(.7); opacity:.6 } }

/* ---- buttons (CTA) ---- */
.sh-cta{ display:inline-flex; align-items:center; justify-content:center; gap:.6em; font-family:'Fredoka',sans-serif; font-weight:600; font-size:1.05rem; padding:.85em 1.4em; border:3px solid var(--outline); border-radius:16px; cursor:pointer; color:var(--ink); background:#fff; box-shadow:0 6px 0 var(--outline); transition:transform .12s ease, box-shadow .12s ease, background .2s; text-decoration:none; }
.sh-cta:hover{ transform:translateY(-2px); box-shadow:0 8px 0 var(--outline); }
.sh-cta:active{ transform:translateY(4px); box-shadow:0 2px 0 var(--outline); }
.sh-cta:focus-visible{ outline:4px solid var(--sky); outline-offset:3px; }
.sh-cta:disabled{ opacity:.6; cursor:not-allowed; }
.sh-cta--wallet{ background:var(--lilac); color:#fff; }
.sh-cta--wallet:hover{ background:var(--lilac-deep); }
.sh-cta--go{ background:var(--sun); color:var(--ink); width:100%; margin-top:.5em; }
.sh-cta--go:hover{ background:var(--sun-deep); }
.sh-cta--big{ background:var(--ink); color:#fff; font-size:1.18rem; padding:1em 1.8em; margin-top:1.4rem; box-shadow:0 6px 0 #14122a; }
.sh-cta--big:hover{ background:#3a3660; }
.sh-cta-ico{ width:1.25em; height:1.25em; }

/* ---- wallet block ---- */
.sh-wallet{ margin-top:1.6rem; max-width:24rem; }
.sh-wallet .sh-cta--wallet{ width:100%; }
.sh-wallet-status{ font-size:.9rem; color:var(--ink-soft); margin-bottom:.6rem; background:#fff; border:2px dashed #d8cfe6; border-radius:12px; padding:.55em .8em; }
.sh-wallet-status.is-error{ color:#c0392b; border-color:#f1c0b8; background:#fff3f1; }
.sh-username{ margin-top:1rem; }
.sh-username-hint{ font-size:.92rem; color:var(--ink-soft); }
.sh-username-input{ width:100%; margin-top:.6rem; padding:.7em .9em; border:3px solid var(--outline); border-radius:14px; font-size:1rem; color:var(--ink); background:#fff; }
.sh-username-input:focus{ outline:none; border-color:var(--sky-deep); box-shadow:0 0 0 3px rgba(89,195,240,.3); }
.sh-username-error{ margin-top:.5rem; font-size:.88rem; color:#c0392b; }
.sh-wallet-foot{ margin-top:.9rem; font-size:.82rem; color:var(--ink-soft); }
.sh-wallet-foot a{ color:var(--lilac-deep); text-decoration:underline; font-weight:700; }
.sh-guest-form{ display:inline; margin:0; }
.sh-guest-link{ background:none; border:none; padding:0; cursor:pointer; color:var(--lilac-deep); text-decoration:underline; font-weight:700; font-family:inherit; font-size:inherit; }
.sh-guest-link:hover{ color:var(--lilac); }
.sh-dot{ opacity:.5; }

.sh-scrollcue{ display:inline-flex; align-items:center; gap:.5em; margin-top:1.6rem; font-weight:700; color:var(--ink-soft); text-decoration:none; font-size:.95rem; }
.sh-scrollcue-arrow{ animation:sh-bounce 1.6s ease-in-out infinite; }
@keyframes sh-bounce{ 0%,100%{ transform:translateY(0) } 50%{ transform:translateY(5px) } }

/* ======================= HERO ======================= */
.sh-hero{ position:relative; padding:clamp(2rem,5vw,4.5rem) 0 clamp(3rem,6vw,5rem); overflow:hidden; }
.sh-hero-sky{ position:absolute; inset:0; background:linear-gradient(180deg,#bdeeff 0%, #e6f7ff 46%, var(--cream) 100%); z-index:0; }
.sh-hero-inner{ position:relative; z-index:2; max-width:1120px; margin:0 auto; padding:0 22px; display:grid; grid-template-columns:1fr 1fr; gap:clamp(1.5rem,4vw,3rem); align-items:center; }

.sh-clouds{ position:absolute; inset:0; z-index:1; pointer-events:none; }
.sh-cloud{ position:absolute; background:#fff; border-radius:50%; box-shadow:30px 0 0 6px #fff, -30px 4px 0 0 #fff, 60px 6px 0 -4px #fff; opacity:.9; }
.sh-cloud--1{ width:60px; height:60px; top:12%; left:8%; animation:sh-drift 26s linear infinite; }
.sh-cloud--2{ width:42px; height:42px; top:26%; left:62%; animation:sh-drift 34s linear infinite reverse; }
.sh-cloud--3{ width:50px; height:50px; top:8%; left:80%; animation:sh-drift 30s linear infinite; }
@keyframes sh-drift{ 0%{ transform:translateX(-10px) } 50%{ transform:translateX(20px) } 100%{ transform:translateX(-10px) } }

/* ----- the live lobby ----- */
.sh-hero-stage{ display:flex; justify-content:center; }
.sh-lobby{ position:relative; width:100%; max-width:520px; aspect-ratio:5/4; }
.sh-lobby-glow{ position:absolute; inset:-6% -4% 8%; background:radial-gradient(60% 55% at 50% 45%, rgba(255,201,60,.45), transparent 70%); filter:blur(8px); z-index:0; }
.sh-room{ position:absolute; inset:0; border:4px solid var(--outline); border-radius:26px; overflow:hidden; background:linear-gradient(180deg,#dff3ff 0%, #cfeffd 55%); box-shadow:var(--shadow); z-index:1; will-change:transform; }
.sh-room-wall{ position:absolute; top:0; left:0; right:0; height:52%; background:linear-gradient(180deg,#cfe9ff,#bfe0fb); border-bottom:4px solid rgba(42,39,69,.12); display:flex; gap:14%; justify-content:center; align-items:center; }
.sh-window{ width:20%; height:46%; background:linear-gradient(160deg,#fff7d6,#ffe49b); border:4px solid var(--outline); border-radius:10px; box-shadow:inset 0 0 0 3px #fff6; }
.sh-room-floor{ position:absolute; left:-12%; right:-12%; bottom:-14%; height:62%;
    background-color:#bfe6c9;
    background-image:linear-gradient(45deg,#a9dcb8 25%,transparent 25%,transparent 75%,#a9dcb8 75%),linear-gradient(45deg,#a9dcb8 25%,transparent 25%,transparent 75%,#a9dcb8 75%);
    background-size:54px 54px; background-position:0 0,27px 27px;
    transform:perspective(640px) rotateX(56deg); transform-origin:bottom center; }
.sh-rug{ position:absolute; left:50%; bottom:14%; width:46%; height:11%; transform:translateX(-50%); background:radial-gradient(closest-side,rgba(255,157,187,.55),rgba(255,157,187,0)); border-radius:50%; z-index:1; }
.sh-furni{ position:absolute; font-size:2rem; filter:drop-shadow(0 4px 0 rgba(42,39,69,.18)); z-index:3; }
.sh-furni--plant{ left:6%; bottom:16%; font-size:2.4rem; }

.sh-cast{ position:absolute; inset:0; z-index:4; }
.sh-resident{ position:absolute; height:calc(165px * var(--s)); width:auto; image-rendering:pixelated; transform-origin:bottom center; filter:drop-shadow(0 6px 4px rgba(42,39,69,.25)); animation:sh-bobber var(--bob,3s) ease-in-out infinite; animation-delay:calc(var(--i) * .25s); }
@keyframes sh-bobber{ 0%,100%{ transform:translateY(0) } 50%{ transform:translateY(-7px) } }
.sh-empty-room{ position:absolute; inset:auto 8% 18%; text-align:center; font-family:'Fredoka',sans-serif; font-weight:600; color:var(--ink-soft); }

.sh-online-badge{ position:absolute; top:-14px; right:-10px; z-index:8; display:inline-flex; align-items:center; gap:.45em; background:#fff; border:3px solid var(--outline); border-radius:999px; padding:.4em .85em; font-weight:800; font-size:.92rem; box-shadow:0 5px 0 rgba(42,39,69,.18); }
.sh-online-badge strong{ color:var(--ink); }

/* ======================= BANDS ======================= */
.sh-band{ position:relative; padding:clamp(3rem,7vw,5.5rem) 0; }
.sh-band--cream{ background:var(--cream); }
.sh-band--sky{ background:linear-gradient(180deg,#dff4ff,#cdeeff); border-top:4px solid #b6e3fb; border-bottom:4px solid #b6e3fb; }
.sh-band--sun{ background:linear-gradient(180deg,#fff2cc,#ffe9a8); border-top:4px solid #f6d877; border-bottom:4px solid #f6d877; }
.sh-two{ display:grid; grid-template-columns:1.1fr .9fr; gap:clamp(1.5rem,4vw,3.2rem); align-items:center; }

.sh-checks{ list-style:none; padding:0; margin:1.2rem 0 0; display:grid; gap:.7rem; }
.sh-checks li{ position:relative; padding-left:2rem; font-size:1.05rem; color:var(--ink); font-weight:600; }
.sh-checks li::before{ content:'✓'; position:absolute; left:0; top:-1px; width:1.4rem; height:1.4rem; display:grid; place-items:center; background:var(--mint); color:#fff; border:2px solid var(--outline); border-radius:8px; font-size:.8rem; font-weight:900; }

.sh-postcard{ display:flex; justify-content:center; }
.sh-postcard-inner{ position:relative; width:100%; max-width:360px; aspect-ratio:4/3; background:#fff; border:4px solid var(--outline); border-radius:22px; box-shadow:var(--shadow); transform:rotate(-2deg); overflow:hidden; }
.sh-postcard-iso{ position:absolute; inset:14% 12% 22%; border-radius:14px;
    background:
      radial-gradient(circle at 30% 30%, var(--sun) 0 8%, transparent 9%),
      radial-gradient(circle at 70% 60%, var(--bubble) 0 8%, transparent 9%),
      linear-gradient(135deg,#9fe3ff,#5fb8ee);
    border:3px solid var(--outline); }
.sh-postcard-label{ position:absolute; left:0; right:0; bottom:7%; text-align:center; font-family:'Press Start 2P',monospace; font-size:.55rem; color:var(--ink); text-transform:uppercase; }

/* ----- things-to-do cards ----- */
.sh-cards{ display:grid; grid-template-columns:repeat(4,1fr); gap:18px; margin-top:2rem; }
.sh-card{ background:#fff; border:4px solid var(--outline); border-radius:20px; padding:1.4rem 1.2rem; box-shadow:0 8px 0 rgba(42,39,69,.14); transition:transform .15s ease, box-shadow .15s ease; }
.sh-card:hover{ transform:translateY(-6px) rotate(-1deg); box-shadow:0 14px 0 rgba(42,39,69,.14); }
.sh-card[data-accent="sun"]{ border-top:10px solid var(--sun); }
.sh-card[data-accent="bubble"]{ border-top:10px solid var(--bubble); }
.sh-card[data-accent="mint"]{ border-top:10px solid var(--mint); }
.sh-card[data-accent="sky"]{ border-top:10px solid var(--sky); }
.sh-card-emoji{ font-size:2.2rem; display:block; }
.sh-card-title{ font-family:'Fredoka',sans-serif; font-weight:600; font-size:1.18rem; margin:.5rem 0 .35rem; }
.sh-card-text{ font-size:.95rem; line-height:1.5; color:var(--ink-soft); }

/* ----- economy ----- */
.sh-econ{ display:grid; grid-template-columns:repeat(3,1fr); gap:18px; margin-top:2.4rem; }
.sh-econ-item{ background:#fff; border:4px solid var(--outline); border-radius:20px; padding:1.5rem 1.2rem; box-shadow:0 8px 0 rgba(42,39,69,.12); text-align:center; }
.sh-econ-item b{ display:block; font-family:'Fredoka',sans-serif; font-size:1.15rem; margin:.4rem 0 .25rem; }
.sh-econ-item small{ color:var(--ink-soft); font-size:.92rem; }
.sh-econ-ico{ font-size:2rem; }

/* ----- steps ----- */
.sh-steps{ display:grid; grid-template-columns:repeat(3,1fr); gap:18px; margin-top:2.2rem; }
.sh-step{ background:#fff; border:4px solid var(--outline); border-radius:20px; padding:1.6rem 1.2rem .9rem; box-shadow:0 8px 0 rgba(42,39,69,.12); text-align:center; position:relative; }
.sh-step-no{ position:absolute; top:-20px; left:50%; transform:translateX(-50%); width:42px; height:42px; display:grid; place-items:center; background:var(--ink); color:#fff; font-family:'Fredoka',sans-serif; font-weight:700; font-size:1.3rem; border:3px solid #fff; border-radius:50%; box-shadow:0 4px 0 rgba(42,39,69,.25); }
.sh-step b{ display:block; font-family:'Fredoka',sans-serif; font-size:1.12rem; margin:.7rem 0 .3rem; }
.sh-step small{ color:var(--ink-soft); font-size:.92rem; line-height:1.45; display:block; }

/* ----- stats band ----- */
.sh-statsband{ background:var(--ink); color:#fff; padding:2.6rem 0 2rem; text-align:center; }
.sh-stats{ display:flex; justify-content:center; gap:clamp(1.5rem,6vw,5rem); flex-wrap:wrap; }
.sh-stat{ display:flex; flex-direction:column; gap:.3rem; }
.sh-stat-num{ font-family:'Fredoka',sans-serif; font-weight:700; font-size:2.2rem; display:inline-flex; align-items:center; gap:.4rem; justify-content:center; }
.sh-stat-label{ font-size:.85rem; letter-spacing:.3px; color:#bdb8d6; text-transform:uppercase; }
.sh-stat-label em{ font-style:normal; color:var(--sun); }
.sh-stat--soon .sh-stat-num{ color:#7a749c; }
.sh-social{ margin-top:1.8rem; display:flex; gap:1.2rem; justify-content:center; }
.sh-social-link{ color:#fff; font-weight:700; text-decoration:none; border:2px solid #4a4570; border-radius:12px; padding:.5em 1.1em; transition:background .2s, border-color .2s; }
.sh-social-link:hover{ background:#322e55; border-color:var(--sun); }

/* ======================= REVEAL / RESPONSIVE ======================= */
/* Progressive enhancement: content is only hidden once JS adds .sh-anim to <body>.
   No JS / JS error / reduced-motion -> everything stays visible. */
.sh-reveal{ transition:opacity .6s cubic-bezier(.2,.7,.3,1), transform .6s cubic-bezier(.2,.7,.3,1); }
body.sh-anim .sh-reveal{ opacity:0; transform:translateY(22px); }
body.sh-anim .sh-reveal.is-in{ opacity:1; transform:none; }

@media (max-width:900px){
    .sh-hero-inner,.sh-two{ grid-template-columns:1fr; }
    .sh-hero-stage{ order:-1; }
    .sh-cards,.sh-econ,.sh-steps{ grid-template-columns:1fr 1fr; }
    .sh-lede{ max-width:none; }
}
@media (max-width:560px){
    .sh-cards,.sh-econ,.sh-steps{ grid-template-columns:1fr; }
    .sh-online-badge{ right:0; }
}

@media (prefers-reduced-motion: reduce){
    .sh-reveal{ transition:none; }
    .sh-resident,.sh-cloud,.sh-scrollcue-arrow,.sh-live-dot{ animation:none !important; }
    .sh-room{ transform:none !important; }
}
</style>
