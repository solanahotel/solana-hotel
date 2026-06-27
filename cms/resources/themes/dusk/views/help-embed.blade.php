<x-embed-layout title="Help & Support">
<style>
    .embed-wrap { padding: 0 !important; }
    html, body { background:#20232c; }

    .shg { display:flex; flex-direction:column; height:100vh; font-family:'Nunito',system-ui,sans-serif; color:#dfe3ea; }

    /* ── top tabs (shop-style) ─────────────────────────── */
    .shg-tabs { display:flex; gap:4px; padding:8px 10px 0; background:#191b22; border-bottom:1px solid #2c2f3a; flex:0 0 auto; }
    .shg-tab { appearance:none; border:1px solid transparent; border-bottom:none; background:transparent; color:#9aa0ad;
        font-family:inherit; font-weight:800; font-size:13px; padding:8px 18px; border-radius:8px 8px 0 0; cursor:pointer; transition:.15s; }
    .shg-tab:hover { color:#e8eaf0; }
    .shg-tab.is-active { background:#20232c; color:#fff; border-color:#2c2f3a; }
    .shg-tab .shg-tabdot { display:inline-block; width:7px; height:7px; border-radius:50%; background:#5fd6a6; margin-right:6px; vertical-align:middle; }

    .shg-body { flex:1 1 auto; min-height:0; display:flex; }
    .shg-panel { display:none; flex:1 1 auto; min-height:0; }
    .shg-panel.is-active { display:flex; }

    /* ── guide: left nav + content ─────────────────────── */
    .shg-nav { flex:0 0 188px; background:#191b22; border-right:1px solid #2c2f3a; overflow-y:auto; padding:8px 6px; }
    .shg-navitem { display:flex; align-items:center; justify-content:flex-start; gap:8px; width:100%; text-align:left; appearance:none; border:none; background:transparent;
        color:#aeb4c0; font-family:inherit; font-weight:700; font-size:12px; padding:7px 9px; border-radius:8px; cursor:pointer; transition:.12s; line-height:1; }
    .shg-navitem:hover { background:#23262f; color:#fff; }
    .shg-navitem.is-active { background:#2f3340; color:#fff; }
    .shg-navicon { font-size:13px; width:18px; height:18px; display:inline-flex; align-items:center; justify-content:center; flex:0 0 auto; }
    .shg-navimg { width:18px; height:18px; object-fit:contain; flex:0 0 auto; }
    .shg-navlabel { white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

    .shg-content { flex:1 1 auto; min-width:0; overflow-y:auto; padding:18px 22px 26px; text-align:center; }
    .shg-cat { display:none; }
    .shg-cat.is-active { display:block; animation:shgFade .18s ease; }
    @keyframes shgFade { from { opacity:0; transform:translateY(4px); } to { opacity:1; transform:none; } }

    .shg-content h3 { font-size:17px; font-weight:800; color:#fff; margin:0 0 10px; }
    .shg-content h4 { font-size:12px; font-weight:800; text-transform:uppercase; letter-spacing:.6px; color:#8b91a0; margin:18px 0 8px; }
    .shg-content p { font-size:13.5px; line-height:1.6; color:#cfd4dd; margin:0 0 12px; }
    .shg-content ul, .shg-content ol { margin:0 0 12px; padding:0; list-style-position:inside; }
    .shg-content li { font-size:13.5px; line-height:1.65; color:#cfd4dd; margin-bottom:5px; }
    .shg-content b { color:#fff; }
    .shg-content code { background:#15161b; border:1px solid #2c2f3a; border-radius:5px; padding:1px 6px; font-size:12px; color:#9fd6c4; font-family:ui-monospace,Menlo,monospace; }
    .shg-tip { margin-top:14px; background:#1d2733; border:1px solid #2a3a4a; border-left:3px solid #5fb8ee; border-radius:8px; padding:10px 12px; font-size:12.5px; color:#bcd3e6; }

    /* ── commands table ────────────────────────────────── */
    .shg-cmd-group { margin-top:16px; }
    .shg-cmd-table { width:100%; border-collapse:collapse; margin-bottom:6px; }
    .shg-cmd-table { text-align:left; }
    .shg-cmd-table td { padding:7px 8px; border-bottom:1px solid #262932; vertical-align:top; font-size:12.5px; text-align:left; }
    .shg-cmd-name { width:165px; vertical-align:top; }
    .shg-cmd-name code { display:inline-block; background:#15161b; border:1px solid #2c2f3a; border-radius:5px; padding:2px 7px; color:#9fd6c4; font-size:11.5px; white-space:normal; word-break:break-word; }
    .shg-cmd-desc { color:#cfd4dd; line-height:1.45; }
    .shg-sc { display:inline-block; margin-left:6px; font-size:9px; font-weight:800; letter-spacing:.4px; color:#1a1a1a; background:#ffc93c; border-radius:4px; padding:1px 5px; vertical-align:middle; }
    .shg-cmd-note { font-size:11.5px; color:#8b91a0; margin-top:6px; }

    /* ── support: stub (guest) ─────────────────────────── */
    .shg-support-stub { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; padding:30px; color:#aeb4c0; }
    .shg-support-stub .ic { font-size:40px; margin-bottom:10px; }
    .shg-support-stub h3 { color:#fff; font-size:18px; margin:0 0 8px; }

    /* ── support center ────────────────────────────────── */
    .shg-support { flex:1 1 auto; min-height:0; display:flex; }
    .shg-sup-view { flex:1 1 auto; min-height:0; display:flex; flex-direction:column; padding:16px 18px 18px; }
    .shg-sup-view[hidden] { display:none; }
    .shg-sup-modes { display:flex; gap:6px; margin-bottom:12px; background:#15161b; border:1px solid #2c2f3a; border-radius:10px; padding:4px; }
    .shg-mode { flex:1 1 auto; appearance:none; border:none; background:transparent; color:#9aa0ad; font-family:inherit; font-weight:800; font-size:12px; padding:7px 10px; border-radius:7px; cursor:pointer; transition:.14s; }
    .shg-mode:hover { color:#fff; }
    .shg-mode.is-active { background:#2f3340; color:#fff; }
    .shg-sup-head { display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; }
    .shg-sup-view h3 { font-size:16px; font-weight:800; color:#fff; margin:0; }
    .shg-sup-sub { font-size:12.5px; color:#9aa0ad; margin:6px 0 14px; line-height:1.5; }

    .shg-btn { appearance:none; border:1px solid #3a3f4e; background:#2a2d39; color:#e8eaf0; font-family:inherit; font-weight:700; font-size:12.5px;
        padding:8px 14px; border-radius:9px; cursor:pointer; transition:.14s; }
    .shg-btn:hover { background:#333748; }
    .shg-btn--primary { background:#5b6bff; border-color:#5b6bff; color:#fff; }
    .shg-btn--primary:hover { background:#4a5bf0; }
    .shg-btn:disabled { opacity:.5; cursor:not-allowed; }
    .shg-back { align-self:flex-start; background:none; border:none; color:#9aa0ad; font-family:inherit; font-weight:700; font-size:13px; cursor:pointer; padding:0 0 10px; }
    .shg-back:hover { color:#fff; }

    .shg-sup-tickets { flex:1 1 auto; overflow-y:auto; display:flex; flex-direction:column; gap:8px; }
    .shg-sup-empty { color:#8b91a0; font-size:13px; text-align:center; padding:30px 10px; }
    .shg-ticket { display:flex; align-items:center; gap:10px; background:#1d1f27; border:1px solid #2a2d38; border-radius:10px; padding:11px 13px; cursor:pointer; text-align:left; transition:.14s; }
    .shg-ticket:hover { border-color:#3a3f4e; background:#212430; }
    .shg-ticket-main { flex:1 1 auto; min-width:0; }
    .shg-ticket-subj { font-size:13px; font-weight:700; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .shg-ticket-meta { font-size:11px; color:#8b91a0; margin-top:3px; display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
    .shg-unread-dot { margin-right:9px; }
    .shg-ticket-badge { flex:0 0 auto; font-size:10px; font-weight:800; letter-spacing:.3px; padding:3px 8px; border-radius:999px; }
    .shg-ticket-badge.open { color:#1f3b2e; background:#5fd6a6; }
    .shg-ticket-badge.closed { color:#9aa0ad; background:#2a2d38; }
    .shg-ticket-badge.needs { color:#3a2e10; background:#ffc93c; }
    .shg-ticket-badge.waiting { color:#9aa0ad; background:#2a2d38; }

    .shg-input, .shg-textarea { width:100%; background:#15161b; border:1px solid #2c2f3a; border-radius:9px; color:#fff; font-family:inherit; font-size:13px; padding:10px 12px; margin-bottom:10px; }
    .shg-select { appearance:none; cursor:pointer; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%239aa0ad' stroke-width='3'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 12px center; padding-right:32px; }
    .shg-select option { background:#1d1f27; color:#fff; }

    .shg-cat-chip { display:inline-block; font-size:10px; font-weight:700; color:#bcd3e6; background:#1d2733; border:1px solid #2a3a4a; border-radius:999px; padding:2px 8px; }
    .shg-unread-dot { flex:0 0 auto; width:9px; height:9px; border-radius:50%; background:#ff5d5d; box-shadow:0 0 0 2px rgba(255,93,93,.2); }
    .shg-mode { position:relative; }
    .shg-mode-count { display:inline-block; min-width:17px; height:17px; line-height:17px; padding:0 5px; margin-left:6px; font-size:10px; font-weight:800; color:#3a2e10; background:#ffc93c; border-radius:999px; vertical-align:middle; }
    .shg-mode-count[hidden] { display:none; }
    .shg-textarea { min-height:120px; resize:vertical; line-height:1.5; }
    .shg-input:focus, .shg-textarea:focus, .shg-chat-textarea:focus { outline:none; border-color:#5b6bff; }
    .shg-sup-err { color:#ff8f8f; font-size:12px; margin-bottom:8px; min-height:1px; }

    /* chat */
    .shg-sup-chatview { padding:0; }
    .shg-chat-head { display:flex; align-items:center; gap:10px; padding:11px 14px; border-bottom:1px solid #2c2f3a; flex:0 0 auto; }
    .shg-chat-head .shg-back { padding:0; font-size:18px; }
    .shg-chat-subj { flex:1 1 auto; min-width:0; font-size:13.5px; font-weight:800; color:#fff; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .shg-chat-status { font-size:10px; font-weight:800; padding:3px 8px; border-radius:999px; flex:0 0 auto; }
    .shg-chat-status.open { color:#1f3b2e; background:#5fd6a6; }
    .shg-chat-status.closed { color:#9aa0ad; background:#2a2d38; }
    .shg-ban { position:relative; flex:0 0 auto; }
    .shg-ban-toggle { appearance:none; border:1px solid #4a3036; background:#2a1e22; color:#ffb98f; font-family:inherit; font-weight:700; font-size:11px; padding:5px 10px; border-radius:8px; cursor:pointer; }
    .shg-ban-toggle:hover { background:#3a2620; }
    .shg-unban { border-color:#2a4a3a; background:#1e2a22; color:#9fe6c4; }
    .shg-ban-menu { position:absolute; top:110%; right:0; z-index:20; background:#1d1f27; border:1px solid #2c2f3a; border-radius:9px; padding:4px; display:flex; flex-direction:column; min-width:110px; box-shadow:0 8px 24px rgba(0,0,0,.45); }
    .shg-ban-menu button { appearance:none; border:none; background:transparent; color:#dfe3ea; font-family:inherit; font-size:12px; font-weight:600; text-align:left; padding:7px 10px; border-radius:6px; cursor:pointer; }
    .shg-ban-menu button:hover { background:#2f3340; }
    .shg-close-ticket { appearance:none; border:1px solid #4a3036; background:#2a1e22; color:#ff9d9d; font-family:inherit; font-weight:700; font-size:11px; padding:5px 10px; border-radius:8px; cursor:pointer; flex:0 0 auto; }
    .shg-close-ticket:hover { background:#3a2026; }
    .shg-close-ticket[hidden] { display:none; }

    .shg-chat-log { flex:1 1 auto; min-height:0; overflow-y:auto; padding:14px; display:flex; flex-direction:column; gap:10px; }
    .shg-msg { max-width:78%; display:flex; flex-direction:column; gap:3px; }
    .shg-msg.me { align-self:flex-end; align-items:flex-end; }
    .shg-msg.staff { align-self:flex-start; align-items:flex-start; }
    .shg-msg-bubble { padding:8px 12px; border-radius:14px; font-size:13px; line-height:1.45; white-space:pre-wrap; word-break:break-word; }
    .shg-msg.me .shg-msg-bubble { background:#5b6bff; color:#fff; border-bottom-right-radius:4px; }
    .shg-msg.staff .shg-msg-bubble { background:#262932; color:#e8eaf0; border-bottom-left-radius:4px; }
    .shg-msg-meta { font-size:10px; color:#7a808c; padding:0 4px; }

    .shg-chat-foot { flex:0 0 auto; display:flex; gap:8px; padding:10px 12px; border-top:1px solid #2c2f3a; align-items:flex-end; }
    .shg-chat-textarea { flex:1 1 auto; background:#15161b; border:1px solid #2c2f3a; border-radius:10px; color:#fff; font-family:inherit; font-size:13px; padding:9px 12px; resize:none; min-height:38px; max-height:90px; line-height:1.4; }
    .shg-chat-foot[hidden] { display:none; }
    .shg-chat-note { flex:0 0 auto; text-align:center; font-size:11.5px; color:#8b91a0; padding:0 12px 10px; min-height:1px; }
</style>

<div class="shg">
    <div class="shg-tabs">
        <button class="shg-tab" data-tab="guide">Guide</button>
        <button class="shg-tab" data-tab="support"><span class="shg-tabdot"></span>Support</button>
    </div>

    <div class="shg-body">
        {{-- GUIDE --}}
        <div class="shg-panel shg-panel--guide" data-panel="guide">
            <div class="shg-nav">
                @foreach ($categories as $i => $cat)
                    <button class="shg-navitem {{ $i === 0 ? 'is-active' : '' }}" data-cat="{{ $cat['id'] }}">
                        @if (str_contains($cat['icon'], '/'))
                            <img class="shg-navimg" src="{{ $cat['icon'] }}" alt="">
                        @else
                            <span class="shg-navicon">{!! $cat['icon'] !!}</span>
                        @endif
                        <span class="shg-navlabel">{!! $cat['title'] !!}</span>
                    </button>
                @endforeach
            </div>
            <div class="shg-content">
                @foreach ($categories as $i => $cat)
                    <div class="shg-cat {{ $i === 0 ? 'is-active' : '' }}" data-cat="{{ $cat['id'] }}">
                        @if ($cat['body'] === '__COMMANDS__')
                            <h3>Commands</h3>
                            <p>These are the commands available to Members and Solana Club members.</p>
                            @foreach ($commands as $grp)
                                <h4 class="shg-cmd-group">{{ $grp['group'] }}</h4>
                                <table class="shg-cmd-table">
                                    @foreach ($grp['items'] as $cmd)
                                        <tr>
                                            <td class="shg-cmd-name"><code>{{ $cmd[0] }}</code>@if ($cmd[2])<span class="shg-sc">SC</span>@endif</td>
                                            <td class="shg-cmd-desc">{{ $cmd[1] }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endforeach
                            <p class="shg-cmd-note">Some commands only work in a room you own. Staff commands are not listed here.</p>
                        @else
                            {!! $cat['body'] !!}
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- SUPPORT CENTER — live-chat tickets --}}
        <div class="shg-panel shg-panel--support" data-panel="support">
            @if ($isGuest)
                <div class="shg-support-stub">
                    <div class="ic">💬</div>
                    <h3>Support Center</h3>
                    <p>Connect your wallet to open a ticket and chat with our team.</p>
                </div>
            @else
                <div class="shg-support">
                    {{-- list --}}
                    <div class="shg-sup-view" data-view="list">
                        @if ($isStaff)
                            <div class="shg-sup-modes">
                                <button class="shg-mode is-active" data-mode="user">My tickets</button>
                                <button class="shg-mode" data-mode="staff">Staff inbox<span class="shg-mode-count" id="sup-staff-count" hidden>0</span></button>
                            </div>
                        @endif
                        <div class="shg-sup-head">
                            <h3 id="sup-list-title">Your tickets</h3>
                            <button class="shg-btn shg-btn--primary" id="sup-new-btn">+ New ticket</button>
                        </div>
                        <div class="shg-sup-tickets" id="sup-tickets">
                            <div class="shg-sup-empty">Loading…</div>
                        </div>
                    </div>

                    {{-- new ticket --}}
                    <div class="shg-sup-view" data-view="new" hidden>
                        <button class="shg-back" data-back>‹ Back</button>
                        <h3>Open a new ticket</h3>
                        <p class="shg-sup-sub">Ask us anything. A bug, a question, a report, whatever you need. We reply right here.</p>
                        <select id="sup-category" class="shg-input shg-select">
                            <option value="">Choose a category…</option>
                            @foreach (\App\Http\Controllers\Help\SupportEmbedController::CATEGORIES as $cat)
                                <option value="{{ $cat }}">{{ $cat }}</option>
                            @endforeach
                        </select>
                        <input id="sup-subject" class="shg-input" type="text" maxlength="120" placeholder="Subject — what is it about?">
                        <textarea id="sup-message" class="shg-textarea" maxlength="2000" placeholder="Describe it in a bit more detail…"></textarea>
                        <div class="shg-sup-err" id="sup-new-err"></div>
                        <button class="shg-btn shg-btn--primary" id="sup-create-btn">Send ticket</button>
                    </div>

                    {{-- chat --}}
                    <div class="shg-sup-view shg-sup-chatview" data-view="chat" hidden>
                        <div class="shg-chat-head">
                            <button class="shg-back" data-back>‹</button>
                            <span class="shg-chat-subj" id="sup-chat-subj"></span>
                            <span class="shg-cat-chip" id="sup-chat-cat" hidden></span>
                            <span class="shg-chat-status" id="sup-chat-status"></span>
                            @if ($isStaff)
                                <div class="shg-ban" id="sup-ban" hidden>
                                    <button class="shg-ban-toggle" id="sup-ban-btn">Ban</button>
                                    <button class="shg-ban-toggle shg-unban" id="sup-unban-btn" hidden>Unban</button>
                                    <div class="shg-ban-menu" id="sup-ban-menu" hidden>
                                        <button data-days="7">7 days</button>
                                        <button data-days="30">30 days</button>
                                        <button data-days="0">Permanent</button>
                                    </div>
                                </div>
                            @endif
                            <button class="shg-close-ticket" id="sup-close-btn">Close</button>
                        </div>
                        <div class="shg-chat-log" id="sup-chat-log"></div>
                        <div class="shg-chat-foot">
                            <textarea id="sup-reply" class="shg-chat-textarea" maxlength="2000" placeholder="Type a message…"></textarea>
                            <button class="shg-btn shg-btn--primary" id="sup-send-btn">Send</button>
                        </div>
                        <div class="shg-chat-note" id="sup-chat-note"></div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
(function () {
    const initialTab = @json($tab);
    const TOKEN = new URLSearchParams(location.search).get('token') || '';

    /* ── tabs ─────────────────────────────────────────── */
    function showTab(tab) {
        document.querySelectorAll('.shg-tab').forEach(t => t.classList.toggle('is-active', t.dataset.tab === tab));
        document.querySelectorAll('.shg-panel').forEach(p => p.classList.toggle('is-active', p.dataset.panel === tab));
        if (tab === 'support') { Support.enter(); } else { Support.leave(); }
    }
    document.querySelectorAll('.shg-tab').forEach(t => t.addEventListener('click', () => showTab(t.dataset.tab)));

    /* ── guide category nav ───────────────────────────── */
    function showCat(id) {
        document.querySelectorAll('.shg-navitem').forEach(n => n.classList.toggle('is-active', n.dataset.cat === id));
        document.querySelectorAll('.shg-cat').forEach(c => c.classList.toggle('is-active', c.dataset.cat === id));
        const content = document.querySelector('.shg-content'); if (content) content.scrollTop = 0;
    }
    document.querySelectorAll('.shg-navitem').forEach(n => n.addEventListener('click', () => showCat(n.dataset.cat)));

    /* ── support center (live-chat tickets) ───────────── */
    const Support = (function () {
        const root = document.querySelector('.shg-support');
        if (!root) return { enter(){}, leave(){} }; // guest stub

        const IS_STAFF = @json($isStaff ?? false);
        const STAFF_START = @json($staffStart ?? false);
        const $ = id => document.getElementById(id);
        const views = root.querySelectorAll('.shg-sup-view');
        let pollTimer = null, currentId = null, lastCount = -1, staffMode = false;

        // user-side endpoints vs staff-side endpoints
        const EP = () => staffMode
            ? { list: '/embed/support/staff/tickets', get: '/embed/support/staff/ticket', msg: '/embed/support/staff/message', close: '/embed/support/staff/close' }
            : { list: '/embed/support/tickets', get: '/embed/support/ticket', msg: '/embed/support/ticket/message', close: '/embed/support/ticket/close' };

        function view(name) {
            views.forEach(v => v.hidden = (v.dataset.view !== name));
            if (name !== 'chat') stopPoll();
        }
        async function api(url, body) {
            const opts = { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } };
            if (body) { opts.method = 'POST'; opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify({ token: TOKEN, ...body }); }
            const res = await fetch(url, opts);
            let data = {}; try { data = await res.json(); } catch (e) {}
            return { ok: res.ok, status: res.status, data };
        }

        function setMode(mode) {
            staffMode = (mode === 'staff');
            root.querySelectorAll('.shg-mode').forEach(m => m.classList.toggle('is-active', m.dataset.mode === mode));
            const title = $('sup-list-title'); if (title) title.textContent = staffMode ? 'Staff inbox' : 'Your tickets';
            const nb = $('sup-new-btn'); if (nb) nb.hidden = staffMode;
            currentId = null; view('list'); loadTickets();
        }

        async function loadTickets() {
            const box = $('sup-tickets');
            box.innerHTML = '<div class="shg-sup-empty">Loading…</div>';
            const { ok, data } = await api(`${EP().list}?token=${encodeURIComponent(TOKEN)}`);
            if (!ok) { box.innerHTML = '<div class="shg-sup-empty">Could not load tickets.</div>'; return; }
            if (!data.tickets.length) {
                box.innerHTML = '<div class="shg-sup-empty">' + (staffMode ? 'No open tickets right now.' : 'No tickets yet. Open one and we will help you out.') + '</div>';
                return;
            }
            box.innerHTML = '';
            data.tickets.forEach(t => {
                const el = document.createElement('button'); el.className = 'shg-ticket';
                let badge;
                if (staffMode) badge = t.needs_reply ? '<span class="shg-ticket-badge needs">Needs reply</span>' : '<span class="shg-ticket-badge waiting">Replied</span>';
                else badge = `<span class="shg-ticket-badge ${t.open ? 'open' : 'closed'}">${t.open ? 'Open' : 'Closed'}</span>`;
                const dot = (!staffMode && t.unread) ? '<span class="shg-unread-dot" title="New staff reply"></span>' : '';
                const chip = t.category ? '<span class="shg-cat-chip"></span>' : '';
                el.innerHTML = `${dot}<div class="shg-ticket-main"><div class="shg-ticket-subj"></div><div class="shg-ticket-meta">${chip}<span class="shg-ticket-when"></span></div></div>${badge}`;
                el.querySelector('.shg-ticket-subj').textContent = t.subject;
                if (chip) el.querySelector('.shg-cat-chip').textContent = t.category;
                el.querySelector('.shg-ticket-when').textContent = (staffMode ? (t.user + ' · ') : '') + (t.updated ? ('updated ' + t.updated) : '');
                el.addEventListener('click', () => openChat(t.id));
                box.appendChild(el);
            });
            updateStaffCount();
        }

        async function updateStaffCount() {
            if (!IS_STAFF) return;
            const badge = $('sup-staff-count'); if (!badge) return;
            const { ok, data } = await api(`/embed/support/unread?token=${encodeURIComponent(TOKEN)}`);
            if (ok && data.staff > 0) { badge.textContent = data.staff; badge.hidden = false; } else badge.hidden = true;
        }

        async function openChat(id) {
            currentId = id; lastCount = -1; view('chat');
            $('sup-chat-log').innerHTML = '<div class="shg-sup-empty">Loading…</div>';
            await refresh(); startPoll();
        }
        async function refresh() {
            if (currentId == null) return;
            const { ok, data } = await api(`${EP().get}?token=${encodeURIComponent(TOKEN)}&id=${currentId}`);
            if (ok) render(data);
        }
        function render(t) {
            $('sup-chat-subj').textContent = staffMode && t.user ? `${t.subject} · ${t.user}` : t.subject;
            const catEl = $('sup-chat-cat');
            if (catEl) { if (t.category) { catEl.textContent = t.category; catEl.hidden = false; } else { catEl.hidden = true; } }
            const st = $('sup-chat-status'); st.textContent = t.open ? 'Open' : 'Closed'; st.className = 'shg-chat-status ' + (t.open ? 'open' : 'closed');
            $('sup-close-btn').hidden = !t.open;
            const ban = $('sup-ban');
            if (ban) {
                ban.hidden = !staffMode;
                if (staffMode) {
                    $('sup-ban-btn').hidden = !!t.owner_banned;
                    $('sup-unban-btn').hidden = !t.owner_banned;
                    $('sup-ban-menu').hidden = true;
                }
            }
            const log = $('sup-chat-log');
            if (t.messages.length !== lastCount) {
                lastCount = t.messages.length; log.innerHTML = '';
                t.messages.forEach(m => {
                    const mine = staffMode ? m.staff : !m.staff;   // viewer's own messages sit on the right
                    const el = document.createElement('div'); el.className = 'shg-msg ' + (mine ? 'me' : 'staff');
                    const b = document.createElement('div'); b.className = 'shg-msg-bubble'; b.textContent = m.body;
                    const mt = document.createElement('div'); mt.className = 'shg-msg-meta'; mt.textContent = `${m.author} · ${m.time || ''}`;
                    el.appendChild(b); el.appendChild(mt); log.appendChild(el);
                });
                log.scrollTop = log.scrollHeight;
            }
            const foot = root.querySelector('.shg-chat-foot'), note = $('sup-chat-note'), reply = $('sup-reply'), send = $('sup-send-btn');
            if (!t.open) { foot.hidden = true; note.textContent = 'This ticket is closed.'; }
            else if (staffMode) { foot.hidden = false; reply.disabled = false; send.disabled = false; note.textContent = 'Replying as staff.'; }
            else if (t.can_send) { foot.hidden = false; reply.disabled = false; send.disabled = false; note.textContent = ''; }
            else { foot.hidden = false; reply.disabled = true; send.disabled = true; note.textContent = 'You can send again once a staff member replies.'; }
        }
        async function send() {
            const reply = $('sup-reply'), msg = reply.value.trim(); if (!msg) return;
            $('sup-send-btn').disabled = true;
            const { ok, data } = await api(EP().msg, { id: currentId, message: msg });
            if (ok) { reply.value = ''; await refresh(); } else { $('sup-chat-note').textContent = data.message || 'Could not send.'; $('sup-send-btn').disabled = false; }
        }

        $('sup-new-btn').addEventListener('click', () => { $('sup-category').value = ''; $('sup-subject').value = ''; $('sup-message').value = ''; $('sup-new-err').textContent = ''; view('new'); });
        $('sup-create-btn').addEventListener('click', async () => {
            const category = $('sup-category').value, subject = $('sup-subject').value.trim(), message = $('sup-message').value.trim(), err = $('sup-new-err');
            if (!category) { err.textContent = 'Please choose a category.'; return; }
            if (subject.length < 3) { err.textContent = 'Please add a subject.'; return; }
            if (message.length < 3) { err.textContent = 'Please add a message.'; return; }
            $('sup-create-btn').disabled = true;
            const { ok, data } = await api('/embed/support/tickets', { subject, message, category });
            $('sup-create-btn').disabled = false;
            if (ok) openChat(data.id); else err.textContent = data.message || 'Could not create the ticket.';
        });
        $('sup-send-btn').addEventListener('click', send);
        $('sup-reply').addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); send(); } });
        $('sup-close-btn').addEventListener('click', async () => { if (currentId != null) { await api(EP().close, { id: currentId }); await refresh(); } });
        root.querySelectorAll('[data-back]').forEach(b => b.addEventListener('click', () => { currentId = null; stopPoll(); view('list'); loadTickets(); }));

        // staff: ban / unban the ticket owner from opening tickets
        const banBtn = $('sup-ban-btn'), banMenu = $('sup-ban-menu'), unbanBtn = $('sup-unban-btn');
        if (banBtn) {
            banBtn.addEventListener('click', e => { e.stopPropagation(); banMenu.hidden = !banMenu.hidden; });
            banMenu.querySelectorAll('button').forEach(b => b.addEventListener('click', async () => {
                banMenu.hidden = true;
                if (currentId != null) { await api('/embed/support/staff/ban', { id: currentId, days: Number(b.dataset.days) }); await refresh(); }
            }));
            unbanBtn.addEventListener('click', async () => { if (currentId != null) { await api('/embed/support/staff/unban', { id: currentId }); await refresh(); } });
            document.addEventListener('click', () => { banMenu.hidden = true; });
        }
        root.querySelectorAll('.shg-mode').forEach(m => m.addEventListener('click', () => setMode(m.dataset.mode)));

        function startPoll() { stopPoll(); pollTimer = setInterval(refresh, 4000); }
        function stopPoll() { if (pollTimer) { clearInterval(pollTimer); pollTimer = null; } }

        return {
            enter() { setMode(IS_STAFF && STAFF_START ? 'staff' : 'user'); },
            leave() { stopPoll(); },
        };
    })();

    showTab(initialTab === 'support' ? 'support' : 'guide');
})();
</script>
</x-embed-layout>
