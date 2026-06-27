<x-embed-layout title="Daily Wheel">
<style>
.wh-wrap   { display:flex; flex-direction:column; align-items:center; padding:16px 12px 20px; gap:0; color:#e0e0e0; }
.wh-title  { font-size:15px; font-weight:700; color:#fff; margin-bottom:3px; }
.wh-sub    { font-size:10px; color:#9ca3af; margin-bottom:16px; }

/* ── Prize table ─────────────────────────────────────── */
.prize-section { width:100%; max-width:320px; margin-top:20px; }
.prize-heading {
    font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.8px;
    color:#9ca3af; border-bottom:1px solid #2a2d3e; padding-bottom:5px; margin-bottom:8px;
}
.prize-table { width:100%; border-collapse:collapse; font-size:11px; }
.prize-table th {
    font-size:9px; text-transform:uppercase; letter-spacing:.5px; color:#6b7280;
    padding:3px 6px; text-align:left; border-bottom:1px solid #1f2130;
}
.prize-table th:last-child, .prize-table th:nth-last-child(2) { text-align:right; }
.prize-table td { padding:5px 6px; border-bottom:1px solid #1a1c28; vertical-align:middle; }
.prize-table td:last-child, .prize-table td:nth-last-child(2) { text-align:right; color:#9ca3af; }
.prize-table tr:last-child td { border-bottom:none; }
.prize-table tr:hover td { background:rgba(255,255,255,.03); }
.seg-dot { display:inline-block; width:9px; height:9px; border-radius:50%; margin-right:6px; flex-shrink:0; vertical-align:middle; }
.prize-label { color:#e0e0e0; }
.member-pct  { color:#f59e0b !important; }

/* ── Box contents ────────────────────────────────────── */
.box-section { width:100%; max-width:320px; margin-top:16px; }
.box-grid    { display:flex; flex-direction:column; gap:6px; }
.box-tier    { background:#0f1117; border:1px solid #1f2130; border-radius:4px; padding:7px 10px; }
.box-tier-hd { display:flex; align-items:center; gap:7px; margin-bottom:4px; }
.tier-badge  { font-size:9px; font-weight:700; padding:2px 7px; border-radius:8px; text-transform:uppercase; letter-spacing:.4px; }
.tier-badge.uncommon  { background:#14532d; color:#6ee7b7; }
.tier-badge.rare      { background:#1e3a5f; color:#93c5fd; }
.tier-badge.very_rare { background:#3b0764; color:#d8b4fe; }
.tier-badge.legendary { background:#451a03; color:#fcd34d; border:1px solid #92400e; }
.tier-pct    { font-size:10px; color:#6b7280; margin-left:auto; }
.box-items   { display:flex; flex-wrap:wrap; gap:4px; }
.box-item-chip {
    font-size:10px; background:#1a1c28; border:1px solid #2a2d3e;
    padding:2px 8px; border-radius:10px; color:#c4c9d4;
}
</style>

<div class="wh-wrap">
    <div class="wh-title">🎡 Daily Wheel</div>
    <div class="wh-sub">
        One free spin every day. Members get better odds.
        @if($isAdmin)<span style="color:#6ee7b7"> · Admin: unlimited spins</span>@endif
    </div>

    <div class="relative" style="width:240px;height:240px;">
        {{-- pointer --}}
        <div style="position:absolute;top:-6px;left:50%;transform:translateX(-50%);z-index:3;
                    width:0;height:0;border-left:11px solid transparent;border-right:11px solid transparent;
                    border-top:18px solid #fff;filter:drop-shadow(0 1px 1px rgba(0,0,0,.5));"></div>
        {{-- wheel --}}
        <div id="wheel" style="width:240px;height:240px;border-radius:50%;position:relative;
                    border:6px solid #2a2d36;box-shadow:0 4px 18px rgba(0,0,0,.5);
                    transition:transform 4.5s cubic-bezier(.17,.67,.18,1);transform:rotate(0deg);"></div>
        {{-- hub --}}
        <div style="position:absolute;top:50%;left:50%;width:34px;height:34px;margin:-17px 0 0 -17px;border-radius:50%;
                    background:#14151a;border:3px solid #fff;z-index:2;"></div>
    </div>

    <div id="wheel-result" style="min-height:36px;display:flex;align-items:center;justify-content:center;
                                   font-size:13px;text-align:center;padding:8px;margin-top:6px;"></div>

    <button id="spin-btn"
            style="padding:10px 40px;color:#fff;background:#d97706;border:2px solid #fbbf24;
                   border-radius:6px;font-size:13px;font-weight:700;cursor:pointer;
                   transition:opacity .15s;{{ $spunToday ? 'opacity:.5;cursor:not-allowed;' : '' }}"
            @if($spunToday) disabled @endif>
        {{ $spunToday ? 'Already spun today' : 'SPIN' }}
    </button>

    {{-- ── Possible prizes ─────────────────────────────── --}}
    <div class="prize-section">
        <div class="prize-heading">Possible Prizes</div>
        <table class="prize-table">
            <thead>
                <tr>
                    <th style="width:99%">Prize</th>
                    <th>Normal</th>
                    <th style="color:#f59e0b">Member</th>
                </tr>
            </thead>
            <tbody>
                @php $colors = ['#f59e0b','#10b981','#3b82f6','#a855f7','#ef4444','#ec4899','#22d3ee']; @endphp
                @foreach($rewards as $i => $r)
                <tr>
                    <td>
                        <span class="seg-dot" style="background:{{ $colors[$i % count($colors)] }};"></span>
                        <span class="prize-label">
                            @if($r['kind'] === 'box') ★ Rare Item Box
                            @else {{ $r['value'] }} Credits
                            @endif
                        </span>
                    </td>
                    <td>{{ $r['regular'] }}%</td>
                    <td class="member-pct">{{ $r['member'] }}%</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- ── Rare box contents ───────────────────────────── --}}
    <div class="box-section">
        <div class="prize-heading">Rare Box Contents</div>
        <div class="box-grid">
            @php
                $tierLabels = ['uncommon'=>'Uncommon','rare'=>'Rare','very_rare'=>'Very Rare','legendary'=>'Legendary'];
            @endphp
            @foreach($boxPool as $tier => $items)
            <div class="box-tier">
                <div class="box-tier-hd">
                    <span class="tier-badge {{ $tier }}">{{ $tierLabels[$tier] ?? $tier }}</span>
                    <span class="tier-pct">{{ $boxTiers[$tier] }}% chance</span>
                </div>
                <div class="box-items">
                    @foreach($items as $item)
                    <span class="box-item-chip">{{ $item['public_name'] }}</span>
                    @endforeach
                </div>
            </div>
            @endforeach
        </div>
    </div>
</div>

    <script>
    (function () {
        const REWARDS = @json($rewards);
        const TOKEN   = @json($token);
        const IS_ADMIN = @json($isAdmin);
        const SPIN_URL = @json(route('embed.wheel.spin'));
        const COLORS = ['#f59e0b', '#10b981', '#3b82f6', '#a855f7', '#ef4444', '#ec4899', '#22d3ee'];
        const N = REWARDS.length, SEG = 360 / N;
        const wheel = document.getElementById('wheel');
        const btn = document.getElementById('spin-btn');
        const result = document.getElementById('wheel-result');

        // build segments (conic-gradient) + labels
        const stops = REWARDS.map((r, i) => `${COLORS[i % COLORS.length]} ${i*SEG}deg ${(i+1)*SEG}deg`).join(', ');
        wheel.style.background = `conic-gradient(${stops})`;
        REWARDS.forEach((r, i) => {
            const mid = (i*SEG + SEG/2) * Math.PI / 180, rad = 82, cx = 120, cy = 120;
            const x = cx + rad * Math.sin(mid), y = cy - rad * Math.cos(mid);
            const lbl = document.createElement('div');
            lbl.textContent = r.kind === 'box' ? '★ Box' : r.value;
            lbl.style.cssText = `position:absolute;left:${x}px;top:${y}px;transform:translate(-50%,-50%);
                font:700 12px sans-serif;color:#fff;text-shadow:0 1px 2px rgba(0,0,0,.7);z-index:1;pointer-events:none;`;
            wheel.appendChild(lbl);
        });

        let rotation = 0, busy = false;
        btn.addEventListener('click', async () => {
            if (busy) return;
            busy = true; btn.disabled = true; result.textContent = '';
            try {
                const res = await fetch(SPIN_URL, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: JSON.stringify({ token: TOKEN }),
                });
                const data = await res.json();
                if (!res.ok) {
                    result.textContent = data.message || 'Something went wrong.';
                    if (res.status === 429 && !IS_ADMIN) { btn.textContent = 'Already spun today'; }
                    else { btn.disabled = false; }
                    busy = false;
                    return;
                }
                // land segment `data.index` under the top pointer
                const land = ((360 - (data.index * SEG + SEG/2)) % 360 + 360) % 360;
                rotation += (360 * 5) + ((land - (rotation % 360)) % 360 + 360) % 360;
                wheel.style.transform = `rotate(${rotation}deg)`;
                setTimeout(() => {
                    result.textContent = data.message;
                    busy = false;
                    if (IS_ADMIN) { btn.disabled = false; btn.textContent = 'SPIN AGAIN'; }
                    else { btn.textContent = 'Come back tomorrow'; }
                }, 4700);
            } catch (e) {
                result.textContent = 'Network error — try again.';
                btn.disabled = false; busy = false;
            }
        });
    })();
    </script>
</x-embed-layout>
