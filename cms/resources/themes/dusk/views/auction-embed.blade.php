<x-embed-layout title="Auction House">
<style>
/* ── Reset + base ──────────────────────────────────────────── */
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Ubuntu',system-ui,sans-serif;font-size:13px;background:#DFDFDF;color:#1a1a1a;}

/* ── Layout ────────────────────────────────────────────────── */
.ah-wrap{display:flex;flex-direction:column;height:100vh;overflow:hidden;}

/* ── Header / tabs ─────────────────────────────────────────── */
.ah-header{background:linear-gradient(180deg,#1E7295 0%,#185D79 100%);padding:8px 10px 0;flex-shrink:0;}
.ah-title{color:#fff;font-size:13px;font-weight:700;margin-bottom:6px;letter-spacing:.2px;}
.ah-tabs{display:flex;justify-content:center;gap:2px;}
.ah-tab{padding:6px 14px;border-radius:4px 4px 0 0;font-size:11px;font-weight:700;cursor:pointer;color:rgba(255,255,255,.7);background:rgba(0,0,0,.2);border:none;transition:background .12s,color .12s;}
.ah-tab.active{background:#DFDFDF;color:#1E7295;}
.ah-tab:not(.active):hover{background:rgba(0,0,0,.35);color:#fff;}

/* ── Pane ──────────────────────────────────────────────────── */
.ah-pane{display:none;flex:1;flex-direction:column;overflow:hidden;}
.ah-pane.active{display:flex;}

/* ── Search / controls bar ─────────────────────────────────── */
.ah-bar{background:#CDD3D9;border-bottom:1px solid #B6BEC5;padding:7px 10px;display:flex;gap:6px;align-items:center;flex-shrink:0;}
.ah-search{flex:1;padding:5px 8px;border:1px solid #B6BEC5;border-radius:3px;background:#fff;font-size:12px;color:#1a1a1a;}
.ah-search:focus{outline:none;border-color:#1E7295;}

/* ── Listing table ─────────────────────────────────────────── */
.ah-table-wrap{flex:1;overflow-y:auto;background:#fff;}
.ah-table{width:100%;border-collapse:collapse;}
.ah-table th{background:#CDD3D9;color:#185D79;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;padding:6px 8px;text-align:left;position:sticky;top:0;z-index:1;white-space:nowrap;}
.ah-table th.r{text-align:right;}
.ah-table td{padding:6px 8px;border-bottom:1px solid #E8EAEC;vertical-align:middle;font-size:12px;color:#1a1a1a;}
.ah-table tr:last-child td{border-bottom:none;}
.ah-table tr:hover td{background:#F0F4F7;}
.ah-table td.r{text-align:right;}

/* Furni icon */
.l-icon{width:32px;height:32px;object-fit:contain;image-rendering:pixelated;vertical-align:middle;}
.l-icon-err{width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;font-size:18px;}

/* Time pill */
.time-pill{font-size:10px;font-weight:700;padding:2px 6px;border-radius:8px;white-space:nowrap;}
.time-pill.ok  {background:#d1fae5;color:#065f46;}
.time-pill.warn{background:#fef3c7;color:#92400e;}
.time-pill.hot {background:#fee2e2;color:#991b1b;}
.time-pill.done{background:#e5e7eb;color:#6b7280;}

/* Bid tag */
.bid-val{font-weight:700;color:#185D79;}
.bid-start{color:#6b7280;font-size:11px;}

/* ── Buttons ────────────────────────────────────────────────── */
.btn{padding:4px 12px;border-radius:3px;font-size:11px;font-weight:700;cursor:pointer;border:1px solid transparent;transition:opacity .12s,background .12s;}
.btn:disabled{opacity:.45;cursor:not-allowed;}
.btn-teal{background:#1E7295;color:#fff;border-color:#185D79;}
.btn-teal:not(:disabled):hover{background:#185D79;}
.btn-red{background:#dc2626;color:#fff;border-color:#b91c1c;}
.btn-red:not(:disabled):hover{background:#b91c1c;}
.btn-gray{background:#B6BEC5;color:#1a1a1a;border-color:#9ca8b0;}
.btn-gray:not(:disabled):hover{background:#9ca8b0;}
.btn-sm{padding:3px 9px;font-size:10px;}

/* ── Pagination ─────────────────────────────────────────────── */
.ah-footer{background:#CDD3D9;border-top:1px solid #B6BEC5;padding:5px 10px;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;}
.ah-page-info{font-size:11px;color:#5a6472;}

/* ── Status bar ─────────────────────────────────────────────── */
.ah-status{background:#185D79;color:rgba(255,255,255,.85);font-size:11px;padding:5px 10px;flex-shrink:0;min-height:26px;}
.ah-status.ok  {color:#6ee7b7;}
.ah-status.err {color:#fca5a5;}

/* ── My Activity sections ───────────────────────────────────── */
.my-scroll{flex:1;overflow-y:auto;padding:10px;}
.my-section{margin-bottom:14px;}
.my-section-hd{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#185D79;
    border-bottom:2px solid #1E7295;padding-bottom:4px;margin-bottom:8px;}
.my-empty{font-size:11px;color:#9ca3af;padding:6px 0;}

.my-row{display:flex;align-items:center;gap:8px;padding:5px 6px;border-radius:4px;border:1px solid #D1D5DB;background:#fff;margin-bottom:4px;}
.my-row:hover{border-color:#B6BEC5;}
.my-row .l-icon{width:28px;height:28px;}
.my-row-name{flex:1;font-size:12px;font-weight:600;color:#1a1a1a;}
.my-row-meta{font-size:11px;color:#6b7280;}
.my-row-bid{font-size:11px;font-weight:700;color:#185D79;}

/* ── List form ──────────────────────────────────────────────── */
.list-form{background:#F0F4F7;border:1px solid #D1D5DB;border-radius:4px;padding:10px;margin-top:8px;}
.list-form label{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#5a6472;display:block;margin-bottom:3px;}
.list-form input[type=number]{width:100%;padding:5px 8px;border:1px solid #B6BEC5;border-radius:3px;font-size:12px;background:#fff;}
.list-form input:focus{outline:none;border-color:#1E7295;}
.duration-grid{display:grid;grid-template-columns:repeat(5,1fr);gap:4px;margin-top:2px;}
.dur-btn{padding:5px 4px;text-align:center;font-size:11px;font-weight:700;border:1px solid #B6BEC5;border-radius:3px;cursor:pointer;background:#fff;color:#1a1a1a;transition:background .1s,color .1s,border-color .1s;}
.dur-btn.sel{background:#1E7295;color:#fff;border-color:#185D79;}
.inv-picker{max-height:120px;overflow-y:auto;border:1px solid #D1D5DB;border-radius:3px;background:#fff;margin-bottom:8px;}
.inv-row{display:flex;align-items:center;gap:6px;padding:4px 8px;cursor:pointer;transition:background .1s;}
.inv-row:hover{background:#F0F4F7;}
.inv-row.sel{background:#DBEAFE;border-left:3px solid #1E7295;}
.inv-row-name{flex:1;font-size:11px;font-weight:600;}
.inv-row-qty{font-size:10px;color:#6b7280;}
.form-row{margin-bottom:8px;}
.form-row:last-child{margin-bottom:0;}

/* ── Bid / confirm modal ─────────────────────────────────────── */
.ah-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:9999;align-items:center;justify-content:center;}
.ah-overlay.open{display:flex;}
.ah-dlg{background:#fff;border-radius:6px;overflow:hidden;width:260px;box-shadow:0 8px 32px rgba(0,0,0,.3);animation:dlgIn .15s ease-out;}
@keyframes dlgIn{from{transform:scale(.92);opacity:0}to{transform:scale(1);opacity:1}}
.ah-dlg-head{background:linear-gradient(180deg,#1E7295,#185D79);color:#fff;padding:10px 14px;font-size:13px;font-weight:700;display:flex;align-items:center;gap:8px;}
.ah-dlg-icon{font-size:18px;}
.ah-dlg-body{padding:14px;font-size:12px;color:#374151;line-height:1.5;}
.ah-dlg-sub{font-size:11px;color:#6b7280;margin-top:4px;}
.ah-dlg-input{width:100%;padding:6px 10px;border:2px solid #1E7295;border-radius:4px;font-size:13px;font-weight:700;text-align:center;margin-top:10px;color:#185D79;}
.ah-dlg-input:focus{outline:none;}
.ah-dlg-foot{display:flex;gap:6px;padding:0 14px 14px;justify-content:flex-end;}

/* ── Loading ─────────────────────────────────────────────────── */
.ah-loading{display:flex;align-items:center;justify-content:center;height:80px;color:#6b7280;font-size:12px;}
</style>

<div class="ah-wrap">
    {{-- Header / tabs --}}
    <div class="ah-header">
        <div class="ah-title">Auction House</div>
        <div class="ah-tabs">
            <button class="ah-tab active" onclick="showTab('browse')">Browse</button>
            <button class="ah-tab" onclick="showTab('mine')">My Activity</button>
        </div>
    </div>

    {{-- Status bar --}}
    <div class="ah-status" id="ah-status"></div>

    {{-- ── Browse pane ─────────────────────────────────────── --}}
    <div class="ah-pane active" id="pane-browse">
        <div class="ah-bar">
            <input class="ah-search" id="browse-search" placeholder="Search items…" autocomplete="off">
            <button class="btn btn-teal btn-sm" onclick="loadListings(1)">Search</button>
        </div>
        <div class="ah-table-wrap">
            <table class="ah-table">
                <thead>
                    <tr>
                        <th style="width:36px"></th>
                        <th>Item</th>
                        <th class="r">Bid</th>
                        <th class="r">Time Left</th>
                        <th>Seller</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="listings-body">
                    <tr><td colspan="6"><div class="ah-loading">Loading…</div></td></tr>
                </tbody>
            </table>
        </div>
        <div class="ah-footer">
            <span class="ah-page-info" id="page-info">—</span>
            <div style="display:flex;gap:6px;">
                <button class="btn btn-gray btn-sm" id="btn-prev" onclick="changePage(-1)" disabled>◀ Prev</button>
                <button class="btn btn-gray btn-sm" id="btn-next" onclick="changePage(+1)" disabled>Next ▶</button>
            </div>
        </div>
    </div>

    {{-- ── My Activity pane ────────────────────────────────── --}}
    <div class="ah-pane" id="pane-mine">
        <div class="my-scroll" id="mine-scroll">
            <div class="ah-loading">Loading…</div>
        </div>
    </div>
</div>

{{-- ── Bid modal ────────────────────────────────────────────── --}}
<div class="ah-overlay" id="bid-overlay">
    <div class="ah-dlg">
        <div class="ah-dlg-head"><span class="ah-dlg-icon">🔨</span><span id="bid-dlg-title">Place a Bid</span></div>
        <div class="ah-dlg-body">
            <div id="bid-dlg-item" style="font-weight:700;color:#185D79;"></div>
            <div id="bid-dlg-sub" class="ah-dlg-sub"></div>
            <input class="ah-dlg-input" id="bid-amount-input" type="number" min="1" placeholder="Your bid (credits)">
        </div>
        <div class="ah-dlg-foot">
            <button class="btn btn-gray" onclick="closeBidDlg()">Cancel</button>
            <button class="btn btn-teal" id="bid-confirm-btn" onclick="submitBid()">Place Bid</button>
        </div>
    </div>
</div>

{{-- ── Confirm modal (cancel listing) ─────────────────────── --}}
<div class="ah-overlay" id="ah-overlay">
    <div class="ah-dlg">
        <div class="ah-dlg-head"><span class="ah-dlg-icon" id="ah-dlg-icon">?</span><span id="ah-dlg-title"></span></div>
        <div class="ah-dlg-body">
            <div id="ah-dlg-body"></div>
        </div>
        <div class="ah-dlg-foot">
            <button class="btn btn-gray" onclick="ahResolve(false)">Cancel</button>
            <button class="btn btn-red" id="ah-dlg-yes" onclick="ahResolve(true)">Confirm</button>
        </div>
    </div>
</div>

<script>
(function () {
const TOKEN        = @json($token);
const FURNI_URL    = @json($furniIconUrl);
// Furni icons use '_' where item_name has a '*' state/colour separator
// (e.g. "prizetrophy7*3" -> "prizetrophy7_3_icon.png"); fall back to the bare classname, then hide.
function furniIconSrc(n){ return `${FURNI_URL}/${String(n).replace(/\*/g,'_')}_icon.png`; }
function furniIconErr(img){
    const n  = img.getAttribute('data-n') || '';
    const fb = `${FURNI_URL}/${String(n).split('*')[0]}_icon.png`;
    if (img.getAttribute('data-fb')!=='1' && img.src.indexOf(fb)===-1){ img.setAttribute('data-fb','1'); img.src=fb; return; }
    img.onerror=null; img.style.visibility='hidden';
}
const BASE         = window.location.origin;
const LISTINGS_URL = @json(route('embed.auction.listings'));
const LIST_URL     = @json(route('embed.auction.list'));
const BID_URL      = @json(route('embed.auction.bid'));
const CANCEL_URL   = @json(route('embed.auction.cancel'));
const ADMIN_CANCEL_URL = @json(route('embed.auction.admin-cancel'));
const IS_ADMIN     = @json($isAdmin);
const MINE_URL     = @json(route('embed.auction.mine'));
const INV_URL      = @json(route('embed.auction.inventory'));

// ── State ────────────────────────────────────────────────────
let _page = 1, _pages = 1;
let _bidTarget = null; // { id, itemName, startBid, currentBid, hasBids }
let _ahResolve = null;

// ── Utilities ────────────────────────────────────────────────
const $  = id => document.getElementById(id);
const jst = j => JSON.stringify(j);
const post = async (url, body) => {
    const r = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: jst(body),
    });
    return { ok: r.ok, data: await r.json() };
};
const get = async url => {
    const r = await fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
    return { ok: r.ok, data: await r.json() };
};

function setStatus(msg, type = '') {
    const el = $('ah-status');
    el.textContent = msg;
    el.className   = 'ah-status' + (type ? ' ' + type : '');
}

function iconImg(itemName, size = 32) {
    return `<img class="l-icon" width="${size}" height="${size}" src="${furniIconSrc(itemName)}" data-n="${itemName}" onerror="furniIconErr(this)" alt="">`;
}

function timeLeft(endsAt) {
    const diff = Math.max(0, new Date(endsAt) - Date.now());
    if (!diff) return { text: 'Ended', cls: 'done' };
    const h = Math.floor(diff / 3600000);
    const m = Math.floor((diff % 3600000) / 60000);
    const s = Math.floor((diff % 60000) / 1000);
    if (h >= 24) { const d = Math.floor(h / 24); return { text: `${d}d ${h % 24}h`, cls: 'ok' }; }
    if (h >= 6)  return { text: `${h}h ${m}m`, cls: 'ok' };
    if (h >= 1)  return { text: `${h}h ${m}m`, cls: 'warn' };
    return { text: `${m}m ${s}s`, cls: 'hot' };
}

// ── Tabs ─────────────────────────────────────────────────────
window.showTab = function(tab) {
    document.querySelectorAll('.ah-tab').forEach((t, i) => t.classList.toggle('active', (i === 0) === (tab === 'browse')));
    document.querySelectorAll('.ah-pane').forEach(p => p.classList.remove('active'));
    $('pane-' + tab).classList.add('active');
    if (tab === 'mine') loadMine();
};

// ── Browse ───────────────────────────────────────────────────
let _countdownTimer = null;

async function loadListings(page) {
    if (_countdownTimer) clearInterval(_countdownTimer);
    _page = page;
    const q = ($('browse-search').value || '').trim();
    const url = `${LISTINGS_URL}?token=${encodeURIComponent(TOKEN)}&page=${page}&q=${encodeURIComponent(q)}`;
    $('listings-body').innerHTML = '<tr><td colspan="6"><div class="ah-loading">Loading…</div></td></tr>';

    const { ok, data } = await get(url);
    if (!ok) { $('listings-body').innerHTML = '<tr><td colspan="6" style="color:#dc2626;padding:10px">Failed to load listings.</td></tr>'; return; }

    _pages = data.pages;
    $('page-info').textContent = data.total ? `Page ${data.page} of ${data.pages} (${data.total} auctions)` : 'No auctions found';
    $('btn-prev').disabled = page <= 1;
    $('btn-next').disabled = page >= _pages;

    if (!data.listings.length) {
        $('listings-body').innerHTML = '<tr><td colspan="6" style="color:#6b7280;padding:12px;text-align:center;font-size:12px;">No active auctions. Check back later or list your own items!</td></tr>';
        return;
    }

    function renderRows() {
        $('listings-body').innerHTML = data.listings.map(l => {
            const tl  = timeLeft(l.ends_at);
            const bid = l.has_bids
                ? `<span class="bid-val">${l.current_bid} cr</span>`
                : `<span class="bid-start">Start: ${l.start_bid} cr</span>`;
            return `<tr>
                <td>${iconImg(l.item_name)}</td>
                <td><strong>${l.public_name}</strong>${l.quantity > 1 ? ` <span style="color:#6b7280">×${l.quantity}</span>` : ''}</td>
                <td class="r">${bid}</td>
                <td class="r"><span class="time-pill ${tl.cls}">${tl.text}</span></td>
                <td style="color:#5a6472;">${l.seller}</td>
                <td class="r"><button class="btn btn-teal btn-sm" onclick='openBidDlg(${JSON.stringify(l)})'>Bid</button>${ IS_ADMIN ? ` <button class="btn btn-sm" style="background:#b91c1c;color:#fff" onclick='adminCancel(${l.id})'>Cancel</button>` : '' }</td>
            </tr>`;
        }).join('');
    }

    renderRows();
    _countdownTimer = setInterval(renderRows, 1000);
}

window.changePage = d => loadListings(_page + d);

// Admin only: cancel any active auction (returns items to seller, refunds the bid).
window.adminCancel = async function(id) {
    if (!confirm('Cancel this auction? The item(s) return to the seller and any active bid is refunded.')) return;
    const { ok, data } = await post(ADMIN_CANCEL_URL, { token: TOKEN, auction_id: id });
    setStatus((data && data.message) || (ok ? 'Auction cancelled.' : 'Failed to cancel.'), ok ? 'ok' : 'err');
    if (ok) loadListings(_page);
};

$('browse-search').addEventListener('keydown', e => { if (e.key === 'Enter') loadListings(1); });

// ── Bid modal ─────────────────────────────────────────────────
window.openBidDlg = function(l) {
    _bidTarget = l;
    const minBid = l.has_bids ? l.current_bid + (l.current_bid >= 100 ? 5 : 1) : l.start_bid;
    $('bid-dlg-item').textContent   = l.public_name + (l.quantity > 1 ? ` ×${l.quantity}` : '');
    $('bid-dlg-sub').textContent    = l.has_bids
        ? `Current bid: ${l.current_bid} cr — yours must be ≥ ${minBid} cr`
        : `No bids yet. Starting bid: ${l.start_bid} cr`;
    const inp = $('bid-amount-input');
    inp.min   = minBid;
    inp.value = minBid;
    $('bid-overlay').classList.add('open');
    inp.focus(); inp.select();
};

window.closeBidDlg = function() {
    $('bid-overlay').classList.remove('open');
    _bidTarget = null;
};

window.submitBid = async function() {
    if (!_bidTarget) return;
    const amount = parseInt($('bid-amount-input').value, 10);
    const minBid = _bidTarget.has_bids ? _bidTarget.current_bid + (_bidTarget.current_bid >= 100 ? 5 : 1) : _bidTarget.start_bid;
    if (isNaN(amount) || amount < minBid) {
        setStatus(`Bid must be at least ${minBid} credits.`, 'err'); return;
    }
    $('bid-confirm-btn').disabled = true;
    const { ok, data } = await post(BID_URL, { token: TOKEN, auction_id: _bidTarget.id, amount });
    $('bid-confirm-btn').disabled = false;
    closeBidDlg();
    setStatus(data.message, ok ? 'ok' : 'err');
    if (ok) loadListings(_page);
};

document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { closeBidDlg(); ahResolve(false); }
    if (e.key === 'Enter' && $('bid-overlay').classList.contains('open')) submitBid();
});

// ── Confirm modal ─────────────────────────────────────────────
function ahConfirm(title, body, icon = '!') {
    return new Promise(resolve => {
        _ahResolve = resolve;
        $('ah-dlg-title').textContent = title;
        $('ah-dlg-body').textContent  = body;
        $('ah-dlg-icon').textContent  = icon;
        $('ah-overlay').classList.add('open');
        $('ah-dlg-yes').focus();
    });
}
window.ahResolve = function(v) {
    $('ah-overlay').classList.remove('open');
    if (_ahResolve) { _ahResolve(v); _ahResolve = null; }
};

// ── My Activity ───────────────────────────────────────────────
async function loadMine() {
    const scroll = $('mine-scroll');
    scroll.innerHTML = '<div class="ah-loading">Loading…</div>';

    const [mineRes, invRes] = await Promise.all([
        get(`${MINE_URL}?token=${encodeURIComponent(TOKEN)}`),
        get(`${INV_URL}?token=${encodeURIComponent(TOKEN)}`),
    ]);

    if (!mineRes.ok) { scroll.innerHTML = '<div class="ah-loading">Failed to load.</div>'; return; }

    const { selling, bidding } = mineRes.data;
    const inventory = invRes.ok ? invRes.data : [];

    scroll.innerHTML = '';

    // ── My Listings ──────────────────────────────────────────
    const sellingEl = document.createElement('div');
    sellingEl.className = 'my-section';
    sellingEl.innerHTML = `<div class="my-section-hd">My Listings (${selling.filter(r=>r.status==='active').length} active)</div>`;

    const activeSelling = selling.filter(r => r.status === 'active');
    if (!activeSelling.length) {
        sellingEl.innerHTML += '<div class="my-empty">No active listings.</div>';
    } else {
        activeSelling.forEach(r => {
            const tl  = timeLeft(r.ends_at);
            const div = document.createElement('div');
            div.className = 'my-row';
            div.innerHTML = `
                ${iconImg(r.item_name, 28)}
                <div class="my-row-name">${r.public_name}${r.quantity > 1 ? ` <span style="color:#9ca3af">×${r.quantity}</span>` : ''}</div>
                <div class="my-row-bid">${r.has_bids ? r.current_bid + ' cr' : 'Start: ' + r.start_bid + ' cr'}</div>
                <span class="time-pill ${tl.cls}" style="font-size:9px">${tl.text}</span>
                ${!r.has_bids ? `<button class="btn btn-red btn-sm" onclick="doCancel(${r.id}, '${r.public_name.replace(/'/g,"\\'")}')">Cancel</button>` : '<span style="font-size:10px;color:#6b7280">Bids placed</span>'}
            `;
            sellingEl.appendChild(div);
        });
    }
    scroll.appendChild(sellingEl);

    // ── Auctions I'm winning ─────────────────────────────────
    const biddingEl = document.createElement('div');
    biddingEl.className = 'my-section';
    biddingEl.innerHTML = `<div class="my-section-hd">Auctions I'm Winning (${bidding.length})</div>`;

    if (!bidding.length) {
        biddingEl.innerHTML += '<div class="my-empty">You\'re not leading any bids.</div>';
    } else {
        bidding.forEach(r => {
            const tl  = timeLeft(r.ends_at);
            const div = document.createElement('div');
            div.className = 'my-row';
            div.innerHTML = `
                ${iconImg(r.item_name, 28)}
                <div class="my-row-name">${r.public_name}${r.quantity > 1 ? ` <span style="color:#9ca3af">×${r.quantity}</span>` : ''}</div>
                <div class="my-row-bid">${r.current_bid} cr</div>
                <span class="time-pill ${tl.cls}" style="font-size:9px">${tl.text}</span>
                <span style="font-size:10px;color:#6b7280">${r.seller}</span>
            `;
            biddingEl.appendChild(div);
        });
    }
    scroll.appendChild(biddingEl);

    // ── List an Item ─────────────────────────────────────────
    const listEl = buildListForm(inventory);
    scroll.appendChild(listEl);
}

// ── Cancel listing ────────────────────────────────────────────
window.doCancel = async function(id, name) {
    const yes = await ahConfirm('Cancel Auction', `Cancel your auction for "${name}"? Items will be returned to your inventory.`, '✖');
    if (!yes) return;
    const { ok, data } = await post(CANCEL_URL, { token: TOKEN, auction_id: id });
    setStatus(data.message, ok ? 'ok' : 'err');
    if (ok) loadMine();
};

// ── List item form ────────────────────────────────────────────
function buildListForm(inventory) {
    const section = document.createElement('div');
    section.className = 'my-section';
    section.innerHTML = `<div class="my-section-hd">List an Item</div>`;

    if (!inventory.length) {
        section.innerHTML += '<div class="my-empty">Your inventory is empty.</div>';
        return section;
    }

    let selectedBase = null, selectedIds = [], selectedQty = 1, selectedDuration = 24;

    const form = document.createElement('div');
    form.className = 'list-form';

    // Inventory picker
    form.innerHTML = `
        <div class="form-row">
            <label>Select Item</label>
            <div class="inv-picker" id="inv-picker">
                ${inventory.map(it => `
                    <div class="inv-row" onclick="pickInvItem(${it.base_item_id}, ${JSON.stringify(it.instance_ids)}, '${it.item_name}', '${(it.public_name||it.item_name).replace(/'/g,"\\'")}', this)">
                        <img class="l-icon" width="24" height="24" src="${furniIconSrc(it.item_name)}" data-n="${it.item_name}" onerror="furniIconErr(this)" alt="">
                        <span class="inv-row-name">${it.public_name || it.item_name}</span>
                        <span class="inv-row-qty">×${it.quantity}</span>
                    </div>
                `).join('')}
            </div>
        </div>
        <div class="form-row" id="qty-row" style="display:none">
            <label>Quantity (you have <span id="max-qty">0</span>)</label>
            <input type="number" id="list-qty" min="1" value="1" style="max-width:80px">
        </div>
        <div class="form-row">
            <label>Starting Bid (credits)</label>
            <input type="number" id="list-start-bid" min="1" value="10" style="max-width:120px">
        </div>
        <div class="form-row">
            <label>Duration</label>
            <div class="duration-grid">
                ${[6,12,24,48].map(h => `<div class="dur-btn${h===24?' sel':''}" onclick="pickDur(${h}, this)">${h < 24 ? h+'h' : (h/24)+'d'}</div>`).join('')}
            </div>
        </div>
        <div class="form-row" style="text-align:right">
            <button class="btn btn-teal" id="list-submit-btn" onclick="submitList()" disabled>List Auction</button>
        </div>
    `;
    section.appendChild(form);

    window.pickInvItem = function(baseId, ids, itemName, pubName, el) {
        document.querySelectorAll('.inv-row').forEach(r => r.classList.remove('sel'));
        el.classList.add('sel');
        selectedBase  = baseId;
        selectedIds   = ids;
        $('max-qty').textContent = ids.length;
        $('qty-row').style.display = ids.length > 1 ? '' : 'none';
        $('list-qty').max   = ids.length;
        $('list-qty').value = 1;
        $('list-submit-btn').disabled = false;
    };

    window.pickDur = function(h, el) {
        document.querySelectorAll('.dur-btn').forEach(b => b.classList.remove('sel'));
        el.classList.add('sel');
        selectedDuration = h;
    };

    return section;
}

window.submitList = async function() {
    if (!selectedBase) return;
    const qty      = Math.max(1, Math.min(parseInt($('list-qty')?.value || '1', 10), selectedIds?.length || 1));
    const startBid = parseInt($('list-start-bid').value, 10);
    if (isNaN(startBid) || startBid < 1) { setStatus('Starting bid must be at least 1 credit.', 'err'); return; }

    const ids = (selectedIds || []).slice(0, qty);
    $('list-submit-btn').disabled = true;
    const { ok, data } = await post(LIST_URL, {
        token: TOKEN, base_item_id: selectedBase, item_ids: ids,
        start_bid: startBid, duration_hours: selectedDuration,
    });
    $('list-submit-btn').disabled = false;
    setStatus(data.message, ok ? 'ok' : 'err');
    if (ok) { selectedBase = null; selectedIds = []; loadMine(); }
};

// Make these accessible (referenced in onclick strings)
let selectedBase = null, selectedIds = [], selectedDuration = 24; // 24h default per spec

// ── Boot ──────────────────────────────────────────────────────
loadListings(1);

})();
</script>
</x-embed-layout>
