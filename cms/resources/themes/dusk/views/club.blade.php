<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Solana Hotel</title>
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <style>
        :root {
            --bg1:#241a3f; --bg2:#181230; --panel:#2c2150; --panel2:#352763; --line:#46356f;
            --gold:#eeb425; --gold-d:#caa01e; --green:#28c76f; --green-d:#1fa85b;
            --text:#efe9ff; --muted:#a99cd0;
        }
        * { box-sizing:border-box; }
        html,body { margin:0; height:100%; }
        body {
            font-family:'Trebuchet MS', Verdana, system-ui, sans-serif;
            background:linear-gradient(160deg, var(--bg1), var(--bg2));
            color:var(--text); padding:14px 16px 18px; -webkit-font-smoothing:antialiased;
        }
        .brand { display:flex; align-items:center; gap:10px; margin-bottom:4px; }
        .brand .crown { font-size:22px; filter:drop-shadow(0 1px 0 #00000066); }
        .brand h1 { margin:0; font-size:17px; letter-spacing:.3px; color:var(--gold); }
        .brand h1 b { color:var(--gold); }
        .tagline { color:var(--muted); font-size:12px; margin:0 0 14px; line-height:1.45; }

        .wallet {
            display:flex; align-items:center; justify-content:space-between; gap:10px;
            background:linear-gradient(180deg, var(--panel2), var(--panel));
            border:1px solid var(--line); border-radius:12px; padding:10px 12px; margin-bottom:14px; font-size:12.5px;
            box-shadow:inset 0 1px 0 #ffffff10;
        }
        .wallet .addr { color:var(--gold); font-weight:bold; }

        button { cursor:pointer; border:0; font-weight:bold; font-family:inherit; border-radius:10px; transition:filter .12s, transform .05s; }
        button:active { transform:translateY(1px); }
        button:disabled { opacity:.45; cursor:default; }
        .btn-gold { background:linear-gradient(180deg, var(--gold), var(--gold-d)); color:#2a1d02; padding:8px 14px;
                    border-bottom:2px solid #00000033; }
        .btn-gold:hover:not(:disabled) { filter:brightness(1.06); }

        .plans { display:grid; grid-template-columns:1fr 1fr; gap:11px; }
        .plan {
            position:relative; background:linear-gradient(180deg, var(--panel2), var(--panel));
            border:1px solid var(--line); border-radius:14px; padding:14px 12px 13px; text-align:center;
            box-shadow:inset 0 1px 0 #ffffff10, 0 2px 6px #00000033;
        }
        .plan .mo { font-size:14px; font-weight:bold; color:#fff; }
        .plan .usd { font-size:27px; font-weight:bold; margin:5px 0 1px; color:var(--gold); }
        .plan .sol { font-size:11.5px; color:var(--muted); min-height:15px; }
        .plan .buyBtn { width:100%; margin-top:11px; padding:9px; color:#04210f;
            background:linear-gradient(180deg, var(--green), var(--green-d)); border-bottom:2px solid #00000033; }
        .plan .buyBtn:hover:not(:disabled) { filter:brightness(1.07); }

        .note { color:#8d80b8; font-size:10.5px; margin-top:14px; line-height:1.5; text-align:center; }
        .popout { display:none; margin-top:12px; text-align:center; }
        .popout button { background:var(--panel2); color:var(--gold); border:1px solid var(--line); padding:8px 14px; font-size:12px; }

        #status { margin-top:13px; padding:11px 13px; border-radius:11px; font-size:12.5px; text-align:center; display:none; line-height:1.5; }
        #status.show { display:block; }
        #status.info { background:#23315a; color:#c6d8ff; }
        #status.ok   { background:#10401f; color:#9af5bf; border:1px solid #1d7a44; }
        #status.err  { background:#46182a; color:#ff9db0; }
        .spinner { display:inline-block; width:12px; height:12px; border:2px solid #ffffff44; border-top-color:#fff;
                   border-radius:50%; animation:spin .8s linear infinite; vertical-align:-2px; margin-right:6px; }
        @keyframes spin { to { transform:rotate(360deg); } }
    </style>
</head>
<body>
    <div class="brand">
        <span class="crown">&#128081;</span>
        <h1>Solana Hotel <b>Club</b></h1>
    </div>
    <p class="tagline">Become a member with real Solana. SC is granted automatically once your payment is confirmed on-chain.</p>

    @if (!$user)
        <div id="status" class="show err">Please open the Solana Club from inside the game.</div>
    @elseif (empty($user->wallet_address))
        <div id="status" class="show err">Your account has no linked Solana wallet, so SC can't be purchased.</div>
    @else
        <div class="wallet">
            <span id="walletLabel">Wallet not connected</span>
            <button id="connectBtn" class="btn-gold">Connect Phantom</button>
        </div>

        <div class="plans">
            @foreach ($plans as $key => $plan)
                <div class="plan" data-plan="{{ $key }}">
                    <div class="mo">{{ $plan['months'] }} {{ $plan['months'] == 1 ? 'Month' : 'Months' }}</div>
                    <div class="usd">${{ $plan['usd'] }}</div>
                    <div class="sol" data-usd="{{ $plan['usd'] }}"></div>
                    <button class="buyBtn" data-plan="{{ $key }}" disabled>Pay with Solana</button>
                </div>
            @endforeach
        </div>

        <div id="status"></div>

        <div class="popout" id="popout">
            <button id="popoutBtn">Trouble connecting? Open payment window</button>
        </div>

        <p class="note">
            Payments go to the hotel treasury and are validated on-chain (finalized) before SC is granted.
            Prices are in USD, charged in SOL at the live rate locked when you start a purchase.
        </p>
    @endif

@if ($user && !empty($user->wallet_address))
    <!-- @solana/web3.js needs Node's Buffer/global in the browser - polyfill before it loads. -->
    <script src="https://bundle.run/buffer@6.0.3"></script>
    <script>
        window.global = window.global || window;
        window.Buffer = window.Buffer || (window.buffer && window.buffer.Buffer);
    </script>
    <script src="https://unpkg.com/@solana/web3.js@1.95.3/lib/index.iife.min.js"></script>
    <script>
    (function () {
        const TOKEN    = @json($token);
        const EXPECTED = @json($user->wallet_address);
        const SOL_USD  = @json($solPrice);
        const BASE     = window.location.origin;
        const IN_IFRAME = (window.self !== window.top);
        let wallet = null;

        const statusEl = document.getElementById('status');
        const popoutEl = document.getElementById('popout');
        function status(msg, kind, spin) {
            statusEl.className = 'show ' + (kind || 'info');
            statusEl.innerHTML = (spin ? '<span class="spinner"></span>' : '') + msg;
        }
        function setBuyEnabled(on) { document.querySelectorAll('.buyBtn').forEach(b => b.disabled = !on); }
        const sleep = ms => new Promise(r => setTimeout(r, ms));

        // Pop the page out to a top-level window where Phantom always works (used as a fallback
        // when the wallet refuses to connect from inside the in-client iframe).
        function popOut() {
            window.open(window.location.href, 'solanaclub', 'width=600,height=800,menubar=no,toolbar=no,location=no');
            status('A payment window has opened - complete your purchase there. SC applies to your account automatically.', 'info');
        }
        document.getElementById('popoutBtn').addEventListener('click', popOut);

        // indicative SOL price per plan
        if (SOL_USD) document.querySelectorAll('.sol').forEach(el => {
            el.textContent = '~ ' + (parseFloat(el.dataset.usd) / SOL_USD).toFixed(3) + ' SOL';
        });

        // Solana Hotel: pre-highlight the plan opened from a Shop card (?plan=).
        try {
            const wantPlan = new URLSearchParams(window.location.search).get('plan');
            const planEl = wantPlan && document.querySelector('.plan[data-plan="' + wantPlan + '"]');
            if (planEl) { planEl.style.outline = '2px solid var(--gold)'; planEl.style.borderRadius = '8px'; planEl.scrollIntoView({ block: 'center' }); }
        } catch (e) {}

        document.getElementById('connectBtn').addEventListener('click', async () => {
            const p = window.solana;
            if (!p || !p.isPhantom) {
                if (IN_IFRAME) { popoutEl.style.display = 'block'; popOut(); }
                else status('Phantom wallet not detected. Install the Phantom browser extension.', 'err');
                return;
            }
            try {
                const resp = await p.connect();
                wallet = resp.publicKey.toString();
                if (wallet !== EXPECTED) {
                    status('This Phantom wallet does not match your account wallet. Connect the wallet you logged in with.', 'err');
                    wallet = null; return;
                }
                document.getElementById('walletLabel').innerHTML = 'Connected: <span class="addr">' + wallet.slice(0,4) + '...' + wallet.slice(-4) + '</span>';
                document.getElementById('connectBtn').disabled = true;
                document.getElementById('connectBtn').textContent = 'Connected';
                setBuyEnabled(true);
                status('Wallet connected. Choose a plan to continue.', 'info');
            } catch (e) {
                // Phantom commonly blocks connecting from inside an iframe - fall back to a pop-out.
                if (IN_IFRAME) { popoutEl.style.display = 'block'; status('Could not connect inside the game window. Use the button below to open a secure payment window.', 'err'); }
                else status('Connection cancelled.', 'err');
            }
        });

        document.querySelectorAll('.buyBtn').forEach(btn => btn.addEventListener('click', async () => {
            if (!wallet) return;
            const plan = btn.dataset.plan;
            setBuyEnabled(false);
            if (typeof window.Buffer === 'undefined' || !window.solanaWeb3) {
                status('Payment library failed to load. Please refresh and try again.', 'err'); setBuyEnabled(true); return;
            }
            const web3 = window.solanaWeb3;
            status('Preparing your payment...', 'info', true);
            try {
                const intent = await fetch(BASE + '/club/intent', {
                    method: 'POST', headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ token: TOKEN, plan })
                }).then(r => r.json());
                if (intent.error) { status(intent.error, 'err'); setBuyEnabled(true); return; }

                const tx = new web3.Transaction();
                const ix = web3.SystemProgram.transfer({
                    fromPubkey: new web3.PublicKey(wallet),
                    toPubkey:   new web3.PublicKey(intent.treasury),
                    lamports:   intent.lamports,
                });
                ix.keys.push({ pubkey: new web3.PublicKey(intent.reference), isSigner: false, isWritable: false });
                tx.add(ix);
                tx.feePayer = new web3.PublicKey(wallet);
                tx.recentBlockhash = intent.blockhash;

                status('Approve the ' + intent.sol + ' SOL payment in Phantom...', 'info', true);
                await window.solana.signAndSendTransaction(tx);

                status('Payment sent. Confirming on-chain (finalized)...', 'info', true);
                for (let i = 0; i < 40; i++) {
                    await sleep(3000);
                    const v = await fetch(BASE + '/club/verify', {
                        method: 'POST', headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ token: TOKEN, intent_id: intent.intent_id })
                    }).then(r => r.json());
                    if (v.status === 'granted') {
                        status(intent.months + ' month(s) of Solana Hotel Club granted! Enjoy your perks.', 'ok');
                        return;
                    }
                    if (v.status === 'invalid') { status('Payment could not be validated: ' + (v.message || ''), 'err'); setBuyEnabled(true); return; }
                    if (v.status === 'expired') { status('This purchase expired before confirmation. Please try again.', 'err'); setBuyEnabled(true); return; }
                }
                status('Still confirming - if SOL left your wallet, your SC will be granted shortly.', 'info');
            } catch (e) {
                status('Payment cancelled or failed: ' + (e.message || e), 'err');
                setBuyEnabled(true);
            }
        }));
    })();
    </script>
@endif
</body>
</html>
