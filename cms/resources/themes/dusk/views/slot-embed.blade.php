@php
    // Symbol icons are copied to public/assets/slots/<icon>.png for stability.
    $symbolsJs = collect($symbols)->map(fn ($s) => [
        'key'   => $s['key'],
        'label' => $s['label'],
        'icon'  => asset('assets/slots/' . $s['icon'] . '.png'),
    ])->values();
@endphp
<x-embed-layout title="Slot Machine">
<style>
    .slot-root { max-width: 340px; margin: 0 auto; font-family: 'Ubuntu', system-ui, sans-serif; color: #fff; }
    .slot-title { text-align: center; font-size: 17px; font-weight: 700; letter-spacing: 1px;
        color: #ffd34d; text-shadow: 0 1px 0 #00000088; margin: 0 0 2px; }
    .slot-sub { text-align: center; font-size: 11px; color: #9aa0ab; margin-bottom: 8px; }
    .slot-balance { text-align: center; font-size: 13px; margin-bottom: 8px; }
    .slot-balance b { color: #4ade80; }

    .slot-cabinet { background: linear-gradient(#2a1d3a, #1c1430); border: 2px solid #4b2e6b;
        border-radius: 12px; padding: 10px; box-shadow: inset 0 0 20px #00000066, 0 5px 14px #0008; }
    .reels { display: flex; gap: 6px; justify-content: center; background: #0c0a14;
        border: 2px solid #ffd34d33; border-radius: 9px; padding: 8px; }
    .reel { width: 76px; height: 76px; overflow: hidden; background: #14101f;
        border: 1px solid #ffffff14; border-radius: 8px; position: relative;
        box-shadow: inset 0 8px 12px #000a, inset 0 -8px 12px #000a; }
    .reel-strip { display: flex; flex-direction: column; will-change: transform; }
    .reel-cell { width: 76px; height: 76px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .reel-cell img { width: 54px; height: 54px; object-fit: contain; image-rendering: pixelated; }

    .bet-row { display: flex; gap: 5px; justify-content: center; margin: 8px 0 6px; }
    .bet-btn { flex: 1; padding: 7px 0; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer;
        color: #cdd3df; background: #241a36; border: 1px solid #4b2e6b; border-radius: 7px; transition: all .1s; }
    .bet-btn:hover:not(:disabled) { background: #2f2348; color: #fff; }
    .bet-btn.active { background: #ffd34d; color: #2a1d3a; border-color: #ffd34d; }
    .bet-btn:disabled { opacity: .4; cursor: not-allowed; }

    .spin-btn { width: 100%; margin-top: 4px; padding: 10px 0; font-family: inherit; font-size: 15px; font-weight: 800;
        letter-spacing: 1px; cursor: pointer; color: #14301a; border: none; border-radius: 9px;
        background: linear-gradient(#7CFC9A, #2fbf5b); box-shadow: 0 3px 0 #1d8a40; transition: all .08s; }
    .spin-btn:active:not(:disabled) { transform: translateY(2px); box-shadow: 0 1px 0 #1d8a40; }
    .spin-btn:disabled { filter: grayscale(.6) brightness(.8); cursor: not-allowed; }

    .result { text-align: center; min-height: 18px; margin-top: 7px; font-size: 14px; font-weight: 700; }
    .result.win  { color: #ffd34d; }
    .result.lose { color: #8a909c; }
    .result.big  { color: #ffd34d; text-shadow: 0 0 10px #ffd34daa; animation: pop .4s ease; }
    @keyframes pop { 0% { transform: scale(.6); } 60% { transform: scale(1.15); } 100% { transform: scale(1); } }
    .paytable { margin-top: 9px; font-size: 10px; color: #7a8090; text-align: center; line-height: 1.55; }
    .paytable b { color: #ffd34d; }
</style>

<div class="slot-root">
    <div class="slot-title">SLOT MACHINE</div>
    <div class="slot-sub">Match 3 to win big - 2 of a kind pays too</div>
    <div class="slot-balance">Balance: <b id="balance">{{ number_format($credits) }}</b> credits</div>

    <div class="slot-cabinet">
        <div class="reels">
            <div class="reel"><div class="reel-strip" id="reel0"></div></div>
            <div class="reel"><div class="reel-strip" id="reel1"></div></div>
            <div class="reel"><div class="reel-strip" id="reel2"></div></div>
        </div>

        <div class="bet-row" id="bet-row">
            @foreach($bets as $i => $b)
                <button class="bet-btn {{ $i === 0 ? 'active' : '' }}" data-bet="{{ $b }}">{{ $b }}</button>
            @endforeach
        </div>

        <button class="spin-btn" id="spin-btn">SPIN</button>
        <div class="result" id="result"></div>
    </div>

    <div class="paytable">
        <b>Jackpot:</b> 3x Trophy = 300x bet &middot; 3x Throne = 60x &middot; 3x Dragon Lamp = 22x<br>
        3x Gold Bar = 10x &middot; 3x Coin = 5x &middot; 3x Duck = 3x
    </div>
</div>

<script>
    var TOKEN   = @json($token);
    var SPIN_URL= @json(route('embed.slots.spin'));
    var SYMBOLS = @json($symbolsJs);
    var bet = {{ $bets[0] }};
    var spinning = false;

    // --- bet selector ---
    document.getElementById('bet-row').addEventListener('click', function(e){
        var btn = e.target.closest('.bet-btn'); if(!btn || spinning) return;
        bet = parseInt(btn.dataset.bet, 10);
        document.querySelectorAll('.bet-btn').forEach(function(b){ b.classList.toggle('active', b===btn); });
    });

    // --- build a reel strip: random spinning cells ending on the result symbol ---
    var CELL = 76, PAD = 24; // PAD random cells before the result
    function cellHtml(symIndex){
        var s = SYMBOLS[symIndex];
        return '<div class="reel-cell"><img src="'+s.icon+'" alt="'+s.label+'" onerror="this.style.visibility=\'hidden\'"></div>';
    }
    function randIndex(){ return Math.floor(Math.random()*SYMBOLS.length); }
    function fillReel(reelEl, resultIndex){
        var html = '';
        for(var i=0;i<PAD;i++) html += cellHtml(randIndex());
        html += cellHtml(resultIndex);                 // landing cell (index PAD)
        reelEl.innerHTML = html;
        reelEl.style.transition = 'none';
        reelEl.style.transform = 'translateY(0px)';
    }
    function spinReel(reelEl, resultIndex, durationMs){
        fillReel(reelEl, resultIndex);
        // force reflow so the reset transform applies before we animate
        void reelEl.offsetHeight;
        reelEl.style.transition = 'transform ' + durationMs + 'ms cubic-bezier(.16,.84,.30,1)';
        reelEl.style.transform = 'translateY(-' + (PAD * CELL) + 'px)';
    }

    // initial idle faces
    [0,1,2].forEach(function(i){ fillReel(document.getElementById('reel'+i), randIndex()); });

    function setResult(text, cls){ var r=document.getElementById('result'); r.textContent=text; r.className='result '+(cls||''); }

    async function doSpin(){
        if(spinning) return;
        spinning = true;
        var spinBtn = document.getElementById('spin-btn');
        spinBtn.disabled = true; document.querySelectorAll('.bet-btn').forEach(function(b){ b.disabled=true; });
        setResult('Spinning...', '');

        var data, ok;
        try {
            var res = await fetch(SPIN_URL, {
                method:'POST',
                headers:{ 'Content-Type':'application/json', 'Accept':'application/json', 'X-Requested-With':'XMLHttpRequest' },
                body: JSON.stringify({ token: TOKEN, bet: bet })
            });
            ok = res.ok; data = await res.json();
        } catch(err){ ok=false; data={ message:'Network error.' }; }

        if(!ok){
            // refund/no-spin: just show the message, leave reels idle
            setResult(data.message || 'Spin failed.', 'lose');
            spinning=false; spinBtn.disabled=false; document.querySelectorAll('.bet-btn').forEach(function(b){ b.disabled=false; });
            return;
        }

        // animate reels to the server result, staggered
        var durs = [900, 1250, 1600];
        spinReel(document.getElementById('reel0'), data.reels[0], durs[0]);
        spinReel(document.getElementById('reel1'), data.reels[1], durs[1]);
        spinReel(document.getElementById('reel2'), data.reels[2], durs[2]);

        setTimeout(function(){
            document.getElementById('balance').textContent = Number(data.balance).toLocaleString();
            if(data.win > 0){
                var jackpot = (data.reels[0]===data.reels[1] && data.reels[1]===data.reels[2]);
                setResult((jackpot ? 'WINNER! ' : 'You won ') + '+' + data.win + ' credits!', jackpot ? 'big' : 'win');
            } else {
                setResult('No win - try again!', 'lose');
            }
            spinning=false; spinBtn.disabled=false; document.querySelectorAll('.bet-btn').forEach(function(b){ b.disabled=false; });
        }, durs[2] + 150);
    }

    document.getElementById('spin-btn').addEventListener('click', doSpin);
</script>
</x-embed-layout>
