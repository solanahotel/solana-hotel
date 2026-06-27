<x-embed-layout title="Marketplace">
<style>
/* ── Palette ──────────────────────────────────────────────────────────────
   primary:   #1E7295   secondary: #185D79   light: #DFDFDF
   muted:     #B6BEC5   panel:     #CDD3D9
──────────────────────────────────────────────────────────────────────── */
.embed-wrap { padding: 0 !important; }
* { box-sizing: border-box; }
body { background: #DFDFDF; color: #222; font-family: 'Ubuntu', system-ui, sans-serif; }
.mp-root { display: flex; flex-direction: column; height: 100vh; overflow: hidden; background: #DFDFDF; }

/* ── Tab bar — Habbo catalog style ───────────────────────────────────── */
.mp-tab-bar { display: flex; justify-content: center; background: #185D79; padding: 4px 4px 0; gap: 2px; flex-shrink: 0; }
.mp-tab {
    padding: 5px 11px; font-size: 11px; font-weight: 700; cursor: pointer;
    border: none; border-radius: 4px 4px 0 0; white-space: nowrap;
    color: rgba(255,255,255,.7); background: #246E8E;
    box-shadow: inset 0 1px rgba(255,255,255,.18), inset 0 -1px rgba(0,0,0,.18);
    transition: color .1s, background .1s;
}
.mp-tab:hover  { color: #fff; background: #2D82A8; }
.mp-tab.active { background: #DFDFDF; color: #185D79; box-shadow: none; }

/* ── Items-tab subcategories ──────────────────────────────────────────── */
.mp-subtab-bar { display: flex; gap: 4px; padding: 6px 8px 0; background: #DFDFDF; flex-shrink: 0; }
.mp-subtab {
    flex: 1; padding: 5px 0; font-family: inherit; font-size: 11px; font-weight: 700;
    color: #5a6472; background: #CDD3D9; border: 1px solid #B6BEC5; border-bottom: none;
    border-radius: 4px 4px 0 0; cursor: pointer; transition: color .1s, background .1s;
}
.mp-subtab:hover  { background: #bcc4cb; color: #222; }
.mp-subtab.active { background: #fff; color: #185D79; border-color: #1E7295; }

/* ── Toast ────────────────────────────────────────────────────────────── */
.mp-toast { display: none; padding: 6px 14px; font-size: 11px; flex-shrink: 0; border-bottom: 1px solid #B6BEC5; }
.mp-toast.ok  { background: #d4edda; color: #155724; border-color: #c3e6cb; }
.mp-toast.err { background: #f8d7da; color: #721c24; border-color: #f5c6cb; }

/* ── Browse pane (Items / Credits) ───────────────────────────────────── */
.browse-pane { display: flex; flex-direction: column; flex: 1; min-height: 0; background: #DFDFDF; }
.search-bar { display: flex; gap: 6px; padding: 7px 10px; flex-shrink: 0;
              border-bottom: 1px solid #B6BEC5; background: #CDD3D9; }
.search-bar input  { flex: 1; background: #fff; border: 1px solid #B6BEC5; color: #222;
                     padding: 4px 9px; border-radius: 2px; font-size: 11px; outline: none; }
.search-bar input:focus { border-color: #1E7295; }
.search-bar button { background: #1E7295; color: #fff; border: 1px solid #155f7a;
                     padding: 4px 12px; border-radius: 2px; cursor: pointer; font-size: 11px; font-weight: 600; }
.search-bar button:hover { background: #185D79; }
.listings-list { flex: 1; overflow-y: auto; padding: 5px 8px; }
.listing-row { display: flex; align-items: center; gap: 7px; padding: 5px 9px;
               background: #fff; border-radius: 2px; margin-bottom: 4px;
               border: 1px solid #B6BEC5; border-bottom-color: #9aaab4; }
.listing-row:hover { background: #f4f7f9; border-color: #1E7295; }
.l-icon   { width: 30px; height: 30px; object-fit: contain; flex-shrink: 0; image-rendering: pixelated; }
.l-name   { flex: 1; font-size: 11px; color: #222; }
.l-qty    { font-size: 10px; color: #555; background: #CDD3D9; padding: 1px 6px;
            border-radius: 8px; white-space: nowrap; border: 1px solid #B6BEC5; }
.l-price  { font-size: 12px; font-weight: 700; min-width: 76px; text-align: right; white-space: nowrap; }
.l-seller { font-size: 10px; color: #666; min-width: 58px; text-align: right; }
.btn-buy  { background: #1E7295; color: #fff; border: 1px solid #155f7a; padding: 3px 9px;
            border-radius: 2px; cursor: pointer; font-size: 11px; font-weight: 600; white-space: nowrap; }
.btn-buy:hover { background: #185D79; }
.btn-cancel { background: #c0392b; color: #fff; border: 1px solid #962d22; padding: 3px 9px;
              border-radius: 2px; cursor: pointer; font-size: 11px; font-weight: 600; white-space: nowrap; }
.btn-cancel:hover { background: #a93226; }
.pagination { display: flex; justify-content: center; align-items: center; gap: 10px;
              padding: 7px; font-size: 11px; color: #555; flex-shrink: 0;
              border-top: 1px solid #B6BEC5; background: #CDD3D9; }
.pagination button { background: #fff; border: 1px solid #B6BEC5; color: #333;
                     padding: 2px 9px; border-radius: 2px; cursor: pointer; font-size: 11px; }
.pagination button:hover:not(:disabled) { background: #1E7295; color: #fff; border-color: #155f7a; }
.pagination button:disabled { opacity: .4; cursor: not-allowed; }
.empty-msg { text-align: center; color: #666; font-size: 11px; padding: 32px 20px; }

/* ── My Listings pane ─────────────────────────────────────────────────── */
.mine-pane { flex: 1; overflow-y: auto; min-height: 0; background: #DFDFDF; }
.mine-section { padding: 9px 10px; }
.mine-section + .mine-section { border-top: 1px solid #B6BEC5; }
.s-title { font-size: 10px; text-transform: uppercase; letter-spacing: .5px;
           color: #555; margin-bottom: 6px; font-weight: 700; }
.btn-list-trigger { width: 100%; padding: 7px; background: #fff;
                    border: 1px dashed #1E7295; color: #1E7295; border-radius: 2px;
                    cursor: pointer; font-size: 11px; font-weight: 600; }
.btn-list-trigger:hover { background: #e8f4fa; }
.btn-list-trigger.open  { background: #e8f4fa; border-style: solid; }
.inv-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(68px, 1fr));
            gap: 4px; max-height: 148px; overflow-y: auto; margin-top: 6px; padding: 2px; }
.inv-card { padding: 5px 4px; background: #fff; border-radius: 2px; cursor: pointer;
            text-align: center; border: 2px solid #B6BEC5; transition: border-color .1s; }
.inv-card:hover:not(.sel) { border-color: #1E7295; }
.inv-card.sel { border-color: #1E7295; background: #e8f4fa; }
.inv-icon { width: 40px; height: 40px; object-fit: contain; display: block; margin: 0 auto; image-rendering: pixelated; }
.inv-icon-fallback { font-size: 22px; line-height: 40px; display: block; text-align: center; height: 40px; }
.inv-name { font-size: 9px; color: #444; margin-top: 3px; word-break: break-word; line-height: 1.2; }
.inv-qty  { font-size: 9px; color: #c87800; font-weight: 700; margin-top: 1px; }
.list-form { background: #fff; border: 1px solid #B6BEC5; border-radius: 2px;
             padding: 9px; margin-top: 7px; }
.lf-title  { font-size: 12px; color: #222; font-weight: 700; margin-bottom: 7px; }
.lf-badge  { font-size: 10px; color: #1E7295; margin-left: 6px; font-weight: 400; }
.form-row  { display: flex; align-items: center; gap: 6px; margin-top: 6px; font-size: 11px; }
.form-row label { color: #555; width: 62px; flex-shrink: 0; }
.form-row input[type=number] { background: #fff; border: 1px solid #B6BEC5; color: #222;
                               padding: 3px 7px; border-radius: 2px; font-size: 11px;
                               width: 80px; outline: none; }
.form-row input[type=number]:focus { border-color: #1E7295; }
.unit-lbl  { font-size: 10px; color: #666; }
.btn-adj   { background: #CDD3D9; border: 1px solid #B6BEC5; color: #333;
             padding: 2px 8px; border-radius: 2px; cursor: pointer; font-size: 12px; }
.btn-adj:hover { background: #B6BEC5; }
.form-actions { display: flex; gap: 6px; margin-top: 9px; }
.btn-primary { background: #1E7295; color: #fff; border: 1px solid #155f7a;
               padding: 5px 14px; border-radius: 2px; cursor: pointer;
               font-size: 11px; font-weight: 700; }
.btn-primary:hover { background: #185D79; }
.btn-ghost  { background: #fff; border: 1px solid #B6BEC5; color: #555;
              padding: 5px 11px; border-radius: 2px; cursor: pointer; font-size: 11px; }
.btn-ghost:hover { background: #CDD3D9; }
.my-row { display: flex; align-items: center; gap: 7px; padding: 5px 7px;
          background: #fff; border-radius: 2px; margin-bottom: 3px; font-size: 11px;
          border: 1px solid #B6BEC5; border-bottom-color: #9aaab4; }
.my-icon { width: 26px; height: 26px; object-fit: contain; flex-shrink: 0; image-rendering: pixelated; }
.badge  { font-size: 10px; padding: 1px 7px; border-radius: 8px; white-space: nowrap;
          border: 1px solid; font-weight: 600; }
.badge.active    { background: #d4edda; color: #155724; border-color: #c3e6cb; }
.badge.sold      { background: #cce5ff; color: #004085; border-color: #b8daff; }
.badge.cancelled { background: #e2e3e5; color: #383d41; border-color: #d6d8db; }
.cr  { color: #c87800; font-weight: 700; }
.htl { color: #1E7295; font-weight: 700; }

/* ── Listing type selector ────────────────────────────────────────────── */
.listing-type-sel { display: none; gap: 6px; margin-top: 8px; }
.listing-type-btn { flex: 1; padding: 9px 6px; background: #fff; border: 2px solid #B6BEC5;
                    border-radius: 3px; cursor: pointer; text-align: center;
                    transition: border-color .1s, background .1s;
                    display: flex; flex-direction: column; align-items: center; gap: 2px; }
.listing-type-btn:hover:not(.disabled) { border-color: #1E7295; }
.listing-type-btn.sel { border-color: #1E7295; background: #e8f4fa; }
.listing-type-btn.disabled { opacity: .38; cursor: not-allowed; }
.ltype-icon  { font-size: 18px; line-height: 1; }
.ltype-label { font-size: 11px; font-weight: 700; color: #333; }
.ltype-desc  { font-size: 9px; color: #888; }
.listing-type-btn.sel .ltype-label { color: #1E7295; }
.listing-type-btn.sel .ltype-desc  { color: #4a9fc0; }
/* Auction-specific list form */
.lf-dur-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 4px; flex: 1; }
.lf-dur-btn  { padding: 4px; text-align: center; font-size: 10px; font-weight: 700;
               border: 1px solid #B6BEC5; border-radius: 2px; cursor: pointer;
               background: #fff; color: #1a1a1a; transition: background .1s; }
.lf-dur-btn.sel { background: #1E7295; color: #fff; border-color: #185D79; }

/* ── Auction pane ─────────────────────────────────────────────────────── */
.ah-outer { display: flex; flex-direction: column; flex: 1; overflow: hidden; background: #DFDFDF; }
.ah-subtab-bar { display: flex; gap: 2px; padding: 5px 7px 0; background: #CDD3D9;
                 border-bottom: 1px solid #B6BEC5; flex-shrink: 0; }
.ah-subtab { padding: 4px 10px; font-size: 10px; font-weight: 700; cursor: pointer;
             border: 1px solid #B6BEC5; border-bottom: none; border-radius: 3px 3px 0 0;
             background: #fff; color: #555; text-transform: uppercase; letter-spacing: .3px;
             white-space: nowrap; transition: background .1s, color .1s; }
.ah-subtab.active { background: #1E7295; color: #fff; border-color: #1E7295; }
.ah-subtab:hover:not(.active) { background: #e8f4fa; color: #1E7295; border-color: #1E7295; }
.ah-status { background: #185D79; color: rgba(255,255,255,.8); font-size: 11px;
             padding: 4px 10px; flex-shrink: 0; min-height: 24px; }
.ah-status.ok  { color: #6ee7b7; }
.ah-status.err { color: #fca5a5; }
.ah-pane { display: none; flex: 1; flex-direction: column; overflow: hidden; }
.ah-pane.active { display: flex; }
.ah-bar { background: #CDD3D9; border-bottom: 1px solid #B6BEC5; padding: 7px 10px;
          display: flex; gap: 6px; align-items: center; flex-shrink: 0; }
.ah-search { flex: 1; padding: 4px 8px; border: 1px solid #B6BEC5; border-radius: 2px;
             background: #fff; font-size: 11px; color: #222; outline: none; }
.ah-search:focus { border-color: #1E7295; }
.ah-table-wrap { flex: 1; overflow-y: auto; background: #fff; }
.ah-table { width: 100%; border-collapse: collapse; }
.ah-table th { background: #CDD3D9; color: #185D79; font-size: 10px; font-weight: 700;
               text-transform: uppercase; letter-spacing: .5px; padding: 6px 8px;
               text-align: left; position: sticky; top: 0; z-index: 1; white-space: nowrap; }
.ah-table th.r { text-align: right; }
.ah-table td { padding: 6px 8px; border-bottom: 1px solid #E8EAEC; vertical-align: middle; font-size: 11px; }
.ah-table tr:last-child td { border-bottom: none; }
.ah-table tr:hover td { background: #F0F4F7; }
.ah-table td.r { text-align: right; }
.ah-icon { width: 30px; height: 30px; object-fit: contain; image-rendering: pixelated; vertical-align: middle; }
.time-pill { font-size: 10px; font-weight: 700; padding: 2px 6px; border-radius: 8px; white-space: nowrap; }
.time-pill.ok   { background: #d1fae5; color: #065f46; }
.time-pill.warn { background: #fef3c7; color: #92400e; }
.time-pill.hot  { background: #fee2e2; color: #991b1b; }
.time-pill.done { background: #e5e7eb; color: #6b7280; }
.bid-val   { font-weight: 700; color: #185D79; }
.bid-start { color: #6b7280; font-size: 10px; }
.ah-footer { background: #CDD3D9; border-top: 1px solid #B6BEC5; padding: 5px 10px;
             display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; }
.ah-page-info { font-size: 11px; color: #5a6472; }
.btn-ah { padding: 3px 9px; border-radius: 2px; font-size: 11px; font-weight: 700;
          cursor: pointer; border: 1px solid transparent; }
.btn-ah:disabled { opacity: .45; cursor: not-allowed; }
.btn-teal { background: #1E7295; color: #fff; border-color: #185D79; }
.btn-teal:not(:disabled):hover { background: #185D79; }
.btn-red  { background: #dc2626; color: #fff; border-color: #b91c1c; }
.btn-red:not(:disabled):hover  { background: #b91c1c; }
.btn-gray-ah { background: #B6BEC5; color: #1a1a1a; border-color: #9ca8b0; }
.btn-gray-ah:not(:disabled):hover { background: #9ca8b0; }
.ah-mine-scroll { flex: 1; overflow-y: auto; padding: 10px; }
.ah-section { margin-bottom: 14px; }
.ah-section-hd { font-size: 10px; font-weight: 700; text-transform: uppercase;
                 letter-spacing: .6px; color: #185D79;
                 border-bottom: 2px solid #1E7295; padding-bottom: 4px; margin-bottom: 8px; }
.ah-empty { font-size: 11px; color: #9ca3af; padding: 6px 0; }
.ah-my-row { display: flex; align-items: center; gap: 8px; padding: 5px 6px;
             border-radius: 2px; border: 1px solid #B6BEC5; background: #fff; margin-bottom: 4px; }
.ah-my-row:hover { border-color: #9aaab4; }
.ah-list-form { background: #fff; border: 1px solid #B6BEC5; border-radius: 2px; padding: 10px; margin-top: 8px; }
.ah-list-form label { font-size: 10px; font-weight: 700; text-transform: uppercase;
                      letter-spacing: .5px; color: #5a6472; display: block; margin-bottom: 3px; }
.ah-list-form input[type=number] { width: 100%; padding: 4px 8px; border: 1px solid #B6BEC5;
                                    border-radius: 2px; font-size: 11px; background: #fff; outline: none; }
.ah-list-form input:focus { border-color: #1E7295; }
.ah-inv-picker { max-height: 110px; overflow-y: auto; border: 1px solid #B6BEC5;
                 border-radius: 2px; background: #fff; margin-bottom: 8px; }
.ah-inv-row { display: flex; align-items: center; gap: 6px; padding: 4px 8px; cursor: pointer; }
.ah-inv-row:hover { background: #F0F4F7; }
.ah-inv-row.sel { background: #e8f4fa; border-left: 3px solid #1E7295; }
.ah-inv-row-name { flex: 1; font-size: 11px; font-weight: 600; }
.ah-inv-row-qty  { font-size: 10px; color: #6b7280; }
.dur-grid { display: grid; grid-template-columns: repeat(4,1fr); gap: 4px; margin-top: 2px; }
.dur-btn { padding: 5px 4px; text-align: center; font-size: 10px; font-weight: 700;
           border: 1px solid #B6BEC5; border-radius: 2px; cursor: pointer;
           background: #fff; color: #1a1a1a; transition: background .1s, color .1s, border-color .1s; }
.dur-btn.sel { background: #1E7295; color: #fff; border-color: #185D79; }
.ah-form-row { margin-bottom: 8px; }
.ah-loading { display: flex; align-items: center; justify-content: center;
              height: 60px; color: #6b7280; font-size: 11px; }

/* ── Marketplace confirm modal ────────────────────────────────────────── */
.mp-overlay { display: none; position: fixed; inset: 0;
              background: rgba(0,0,0,.55); z-index: 9999;
              align-items: center; justify-content: center; }
.mp-overlay.open { display: flex; }
.mp-dialog { background: #DFDFDF; border: 2px solid #B6BEC5;
             border-top-color: #fff; border-left-color: #fff;
             width: 260px; border-radius: 2px; box-shadow: 3px 3px 0 #9aaab4;
             overflow: hidden; animation: mp-pop .1s ease-out; }
@keyframes mp-pop { from { transform: scale(.92); opacity: 0; } to { transform: scale(1); opacity: 1; } }
.mp-dialog-header { background: #1E7295; padding: 7px 12px; display: flex; align-items: center; gap: 7px; }
.mp-dialog-header-icon { width: 18px; height: 18px; border-radius: 50%;
                          background: rgba(255,255,255,.18); display: flex;
                          align-items: center; justify-content: center;
                          font-size: 11px; color: #fff; flex-shrink: 0; font-weight: 700; }
.mp-dialog-title  { font-size: 12px; font-weight: 700; color: #fff; }
.mp-dialog-body   { padding: 14px 14px 10px; font-size: 11px; color: #333; line-height: 1.5; }
.mp-dialog-footer { display: flex; justify-content: flex-end; gap: 6px; padding: 0 14px 12px; }

/* ── Auction bid / cancel modals ──────────────────────────────────────── */
.ah-overlay { display: none; position: fixed; inset: 0;
              background: rgba(0,0,0,.55); z-index: 9999;
              align-items: center; justify-content: center; }
.ah-overlay.open { display: flex; }
.ah-dlg { background: #fff; border-radius: 4px; overflow: hidden;
          width: 260px; box-shadow: 0 8px 32px rgba(0,0,0,.3); animation: dlgIn .12s ease-out; }
@keyframes dlgIn { from { transform: scale(.92); opacity: 0; } to { transform: scale(1); opacity: 1; } }
.ah-dlg-head { background: #1E7295; color: #fff; padding: 9px 12px;
               font-size: 12px; font-weight: 700; display: flex; align-items: center; gap: 7px; }
.ah-dlg-icon { font-size: 16px; }
.ah-dlg-body { padding: 13px; font-size: 12px; color: #374151; line-height: 1.5; }
.ah-dlg-sub  { font-size: 11px; color: #6b7280; margin-top: 4px; }
.ah-dlg-input { width: 100%; padding: 6px 10px; border: 2px solid #1E7295;
                border-radius: 3px; font-size: 13px; font-weight: 700;
                text-align: center; margin-top: 10px; color: #185D79; }
.ah-dlg-input:focus { outline: none; }
.ah-dlg-foot { display: flex; gap: 6px; padding: 0 13px 12px; justify-content: flex-end; }
</style>

{{-- Marketplace confirm modal --}}
<div class="mp-overlay" id="mp-overlay">
  <div class="mp-dialog" role="dialog" aria-modal="true">
    <div class="mp-dialog-header">
      <div class="mp-dialog-header-icon" id="mp-dlg-icon">?</div>
      <span class="mp-dialog-title" id="mp-dlg-title">Confirm</span>
    </div>
    <div class="mp-dialog-body" id="mp-dlg-body"></div>
    <div class="mp-dialog-footer">
      <button class="btn-ghost"   id="mp-dlg-no">Cancel</button>
      <button class="btn-primary" id="mp-dlg-yes">Confirm</button>
    </div>
  </div>
</div>

{{-- Auction bid modal --}}
<div class="ah-overlay" id="bid-overlay">
  <div class="ah-dlg">
    <div class="ah-dlg-head"><span class="ah-dlg-icon">🔨</span><span id="bid-dlg-title">Place a Bid</span></div>
    <div class="ah-dlg-body">
      <div id="bid-dlg-item" style="font-weight:700;color:#185D79;"></div>
      <div id="bid-dlg-sub" class="ah-dlg-sub"></div>
      <input class="ah-dlg-input" id="bid-amount-input" type="number" min="1" placeholder="Your bid (credits)">
    </div>
    <div class="ah-dlg-foot">
      <button class="btn-ah btn-gray-ah" onclick="closeBidDlg()">Cancel</button>
      <button class="btn-ah btn-teal" id="bid-confirm-btn" onclick="submitBid()">Place Bid</button>
    </div>
  </div>
</div>

{{-- Auction cancel confirm modal --}}
<div class="ah-overlay" id="ah-overlay">
  <div class="ah-dlg">
    <div class="ah-dlg-head">
      <span class="ah-dlg-icon" id="ah-dlg-icon">!</span>
      <span id="ah-dlg-title"></span>
    </div>
    <div class="ah-dlg-body"><div id="ah-dlg-body"></div></div>
    <div class="ah-dlg-foot">
      <button class="btn-ah btn-gray-ah" onclick="ahResolve(false)">Cancel</button>
      <button class="btn-ah btn-red" id="ah-dlg-yes" onclick="ahResolve(true)">Confirm</button>
    </div>
  </div>
</div>

<div class="mp-root">

  {{-- ── Main tab bar ──────────────────────────────────────────────────── --}}
  <div class="mp-tab-bar">
    <button class="mp-tab active" id="tab-items"   onclick="switchTab('items')">Items</button>
    <button class="mp-tab"        id="tab-credits"  onclick="switchTab('credits')">Credits</button>
    <button class="mp-tab"        id="tab-auction"  onclick="switchTab('auction')">Auction</button>
    <button class="mp-tab"        id="tab-mine"     onclick="switchTab('mine')">My Listings</button>
  </div>

  {{-- Toast --}}
  <div id="mp-toast" class="mp-toast"></div>

  {{-- ── Pane: Items / Credits ────────────────────────────────────────── --}}
  <div id="pane-browse" class="browse-pane">
    {{-- Items-tab subcategories (hidden on the Credits tab) --}}
    <div class="mp-subtab-bar" id="item-subtabs">
      <button class="mp-subtab active" id="sub-items"    onclick="switchItemCat('items')">Items</button>
      <button class="mp-subtab"        id="sub-clothing" onclick="switchItemCat('clothing')">Clothing</button>
      <button class="mp-subtab"        id="sub-effects"  onclick="switchItemCat('effects')">Effects</button>
    </div>
    <div class="search-bar">
      <input type="text" id="search-inp" placeholder="Search by item name…">
      <button onclick="search()">Search</button>
    </div>
    <div class="listings-list" id="listings-list">
      <div class="empty-msg">Loading…</div>
    </div>
    <div class="pagination">
      <button id="btn-prev" onclick="paginate(-1)" disabled>◄</button>
      <span id="page-lbl">—</span>
      <button id="btn-next" onclick="paginate(1)"  disabled>►</button>
    </div>
  </div>

  {{-- ── Pane: Auction ────────────────────────────────────────────────── --}}
  <div id="pane-auction" class="ah-outer" style="display:none;">
    <div class="ah-subtab-bar">
      <button class="ah-subtab active" id="ahtab-browse" onclick="showAuctionSubTab('browse')">Browse</button>
      <button class="ah-subtab"        id="ahtab-mine"   onclick="showAuctionSubTab('mine')">My Activity</button>
    </div>
    <div class="ah-status" id="ah-status"></div>
    {{-- Browse sub-pane --}}
    <div class="ah-pane active" id="ah-pane-browse">
      <div class="ah-bar">
        <input class="ah-search" id="ah-search-inp" placeholder="Search auctions…" autocomplete="off">
        <button class="btn-ah btn-teal" onclick="loadAuctionListings(1)" style="font-size:11px;padding:4px 10px;">Search</button>
      </div>
      <div class="ah-table-wrap">
        <table class="ah-table">
          <thead>
            <tr>
              <th style="width:34px;"></th>
              <th>Item</th>
              <th class="r">Bid</th>
              <th class="r">Time Left</th>
              <th>Seller</th>
              <th></th>
            </tr>
          </thead>
          <tbody id="ah-listings-body">
            <tr><td colspan="6"><div class="ah-loading">Loading…</div></td></tr>
          </tbody>
        </table>
      </div>
      <div class="ah-footer">
        <span class="ah-page-info" id="ah-page-info">—</span>
        <div style="display:flex;gap:5px;">
          <button class="btn-ah btn-gray-ah" id="ah-btn-prev" onclick="changeAuctionPage(-1)" disabled>◀ Prev</button>
          <button class="btn-ah btn-gray-ah" id="ah-btn-next" onclick="changeAuctionPage(+1)" disabled>Next ▶</button>
        </div>
      </div>
    </div>
    {{-- My Activity sub-pane --}}
    <div class="ah-pane" id="ah-pane-mine">
      <div class="ah-mine-scroll" id="ah-mine-scroll">
        <div class="ah-loading">Loading…</div>
      </div>
    </div>
  </div>

  {{-- ── Pane: My Listings ────────────────────────────────────────────── --}}
  <div id="pane-mine" class="mine-pane" style="display:none;">
    <div class="mine-section">
      <button class="btn-list-trigger" id="btn-list-trigger" onclick="togglePicker()">＋ List a New Item</button>
      <div id="inv-picker" style="display:none;">
        <div id="inv-grid" class="inv-grid"></div>
      </div>

      {{-- Listing type selector (shown after item is picked) --}}
      <div id="listing-type-sel" class="listing-type-sel">
        <button class="listing-type-btn" id="ltype-fixed" onclick="setListingType('fixed')">
          <span class="ltype-icon">🏷️</span>
          <span class="ltype-label">Fixed Price</span>
          <span class="ltype-desc">Instant sale</span>
        </button>
        <button class="listing-type-btn" id="ltype-auction" onclick="setListingType('auction')">
          <span class="ltype-icon">🔨</span>
          <span class="ltype-label">Auction</span>
          <span class="ltype-desc">Timed bidding</span>
        </button>
      </div>

      {{-- Fixed price form --}}
      <div id="list-form" style="display:none;" class="list-form">
        <div class="lf-title">
          Listing: <span id="lf-name">—</span>
          <span id="lf-badge" class="lf-badge"></span>
        </div>
        <div class="form-row">
          <label>Quantity</label>
          <button class="btn-adj" onclick="adjQty(-1)">−</button>
          <input type="number" id="lf-qty" value="1" min="1" max="1" style="width:56px;text-align:center;">
          <button class="btn-adj" onclick="adjQty(1)">+</button>
          <span class="unit-lbl">max: <span id="lf-qmax">1</span></span>
        </div>
        <div class="form-row">
          <label id="lf-price-lbl">Credits</label>
          <input type="number" id="lf-price" value="0" min="1">
          <span id="lf-unit" class="unit-lbl">cr</span>
        </div>
        <div class="form-actions">
          <button class="btn-primary" onclick="submitList()">List It</button>
          <button class="btn-ghost"   onclick="closeLF()">Cancel</button>
        </div>
      </div>

      {{-- Auction listing form (shown when Auction type is selected) --}}
      <div id="list-form-auction" style="display:none;" class="list-form">
        <div class="lf-title">
          Auction: <span id="lfa-name">—</span>
        </div>
        <div class="form-row">
          <label>Qty</label>
          <button class="btn-adj" onclick="adjLfaQty(-1)">−</button>
          <input type="number" id="lfa-qty" value="1" min="1" max="1" style="width:56px;text-align:center;">
          <button class="btn-adj" onclick="adjLfaQty(1)">+</button>
          <span class="unit-lbl">max <span id="lfa-qmax">1</span></span>
        </div>
        <div class="form-row">
          <label>Start Bid</label>
          <input type="number" id="lfa-bid" value="0" min="1" style="width:80px;">
          <span class="unit-lbl">cr</span>
        </div>
        <div class="form-row" style="align-items:flex-start;">
          <label style="padding-top:4px;">Duration</label>
          <div class="lf-dur-grid">
            <div class="lf-dur-btn"     onclick="pickLfaDur(6,this)">6h</div>
            <div class="lf-dur-btn"     onclick="pickLfaDur(12,this)">12h</div>
            <div class="lf-dur-btn sel" onclick="pickLfaDur(24,this)">1d</div>
            <div class="lf-dur-btn"     onclick="pickLfaDur(48,this)">2d</div>
          </div>
        </div>
        <div class="form-actions">
          <button class="btn-primary" onclick="submitFromListingsAuction()">List Auction</button>
          <button class="btn-ghost"   onclick="closeLF()">Cancel</button>
        </div>
      </div>

    </div>
    <div class="mine-section">
      <div class="s-title">Active</div>
      <div id="mine-active"></div>
    </div>
    <div class="mine-section">
      <div class="s-title">History</div>
      <div id="mine-history"></div>
    </div>
  </div>

</div>

<!-- Solana Hotel: @solana/web3.js for on-chain $HOTEL purchases (Buffer/global polyfill first). -->
<script src="https://bundle.run/buffer@6.0.3"></script>
<script>window.global = window.global || window; window.Buffer = window.Buffer || (window.buffer && window.buffer.Buffer);</script>
<script src="https://unpkg.com/@solana/web3.js@1.95.3/lib/index.iife.min.js"></script>

<script>
// ── Shared constants ──────────────────────────────────────────────────────
var TOKEN        = @json($token);
var EXPECTED     = @json($wallet);          // buyer's linked wallet (for $HOTEL purchases)
var IN_IFRAME    = (window.self !== window.top);
var WALLET       = null;                     // connected Phantom wallet (cached after first connect)
var FURNI_ICON_URL = @json($furniIconUrl);
var IS_ADMIN     = @json($isAdmin);
// Furni icon files use '_' where the item_name has a '*' state/colour separator
// (e.g. item_name "prizetrophy7*3" -> icon "prizetrophy7_3_icon.png"). Build the URL
// from the sanitised name; on miss, fall back to the bare classname, then hide.
function furniIconSrc(n){ return FURNI_ICON_URL+'/'+String(n).replace(/\*/g,'_')+'_icon.png'; }
function furniIconErr(img, mode){
    var n  = img.getAttribute('data-n') || '';
    var fb = FURNI_ICON_URL+'/'+String(n).split('*')[0]+'_icon.png';
    if (img.getAttribute('data-fb')!=='1' && img.src.indexOf(fb)===-1){ img.setAttribute('data-fb','1'); img.src=fb; return; }
    img.onerror=null;
    if (mode==='emoji'){ img.style.display='none'; if(img.nextElementSibling) img.nextElementSibling.style.display='block'; }
    else img.style.visibility='hidden';
}
var R = {
    listings:    @json(route('embed.market.listings')),
    inventory:   @json(route('embed.market.inventory')),
    list:        @json(route('embed.market.list')),
    buy:         @json(route('embed.market.buy')),
    hotelIntent: @json(route('embed.market.hotel.intent')),
    hotelConfirm:@json(route('embed.market.hotel.confirm')),
    cancel:      @json(route('embed.market.cancel')),
    adminCancel: @json(route('embed.market.admin-cancel')),
    myListings:  @json(route('embed.market.my-listings')),
    auctionList: @json(route('embed.auction.list')),
};

// ── Marketplace confirm modal ─────────────────────────────────────────────
var _dlgResolve = null;
function mpConfirm(title, message, icon, confirmLabel) {
    return new Promise(function(resolve) {
        _dlgResolve = resolve;
        document.getElementById('mp-dlg-title').textContent = title;
        document.getElementById('mp-dlg-body').textContent  = message;
        document.getElementById('mp-dlg-icon').textContent  = icon || '?';
        document.getElementById('mp-dlg-yes').textContent   = confirmLabel || 'Confirm';
        document.getElementById('mp-overlay').classList.add('open');
        document.getElementById('mp-dlg-yes').focus();
    });
}
document.getElementById('mp-dlg-yes').addEventListener('click', function() {
    document.getElementById('mp-overlay').classList.remove('open');
    if (_dlgResolve) { _dlgResolve(true);  _dlgResolve = null; }
});
document.getElementById('mp-dlg-no').addEventListener('click', function() {
    document.getElementById('mp-overlay').classList.remove('open');
    if (_dlgResolve) { _dlgResolve(false); _dlgResolve = null; }
});
document.getElementById('mp-overlay').addEventListener('click', function(e) {
    if (e.target === e.currentTarget) document.getElementById('mp-dlg-no').click();
});

// ── State ─────────────────────────────────────────────────────────────────
var tab = 'items', curPage = 1, totalPages = 1, srch = '';
var itemCat = 'items'; // Items-tab subcategory: items | clothing | effects
var inv = [], selItem = null, toastTimer;
var listingType = 'fixed', lfaDuration = 24;

// ── Helpers ───────────────────────────────────────────────────────────────
function toast(msg, ok, sticky) {
    var el = document.getElementById('mp-toast');
    el.textContent = msg;
    el.className   = 'mp-toast ' + (ok !== false ? 'ok' : 'err');
    el.style.display = 'block';
    clearTimeout(toastTimer);
    // sticky = stay until the next toast replaces it (used for the $HOTEL payment/confirm wait).
    if (!sticky) toastTimer = setTimeout(function() { el.style.display = 'none'; }, 5000);
}
async function GET(url, params) {
    var qs = new URLSearchParams(Object.assign({}, params || {}, { token: TOKEN }));
    var r  = await fetch(url + '?' + qs, { headers: { Accept: 'application/json' } });
    return [r.ok, await r.json()];
}
async function POST(url, body) {
    var r = await fetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify(Object.assign({}, body || {}, { token: TOKEN })),
    });
    return [r.ok, await r.json()];
}
var fmt  = function(s) { return s.replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();}); };
var pcr  = function(n) { return '<span class="cr">'+Number(n).toLocaleString()+' cr</span>'; };
var fhtl = function(n) { return parseFloat(n).toLocaleString('en-US', { maximumFractionDigits: 2 }); }; // 1000 -> "1,000"
var phtl = function(n) { return '<span class="htl">'+fhtl(n)+' HOTEL</span>'; };
var priceHtml = function(l) { return tab === 'credits' ? phtl(l.hotel_price) : pcr(l.price); };

// ── Tab switching ─────────────────────────────────────────────────────────
function switchTab(t) {
    tab = t;
    ['items','credits','auction','mine'].forEach(function(k) {
        document.getElementById('tab-'+k).classList.toggle('active', k === t);
    });
    document.getElementById('pane-browse').style.display  = (t==='items'||t==='credits') ? 'flex' : 'none';
    document.getElementById('pane-auction').style.display = t==='auction' ? 'flex' : 'none';
    document.getElementById('pane-mine').style.display    = t==='mine'    ? 'block' : 'none';
    // Subcategories only apply to the Items tab (Credits is credit-furni only).
    document.getElementById('item-subtabs').style.display = t==='items' ? 'flex' : 'none';
    if      (t === 'mine')    { loadMine(); }
    else if (t === 'auction') { loadAuctionListings(1); }
    else { curPage=1; srch=''; document.getElementById('search-inp').value=''; loadListings(); }
}

// Items-tab subcategory switching (items | clothing | effects).
function switchItemCat(c) {
    itemCat = c;
    ['items','clothing','effects'].forEach(function(k) {
        document.getElementById('sub-'+k).classList.toggle('active', k === c);
    });
    curPage=1; srch=''; document.getElementById('search-inp').value=''; loadListings();
}

// ── Listings ──────────────────────────────────────────────────────────────
async function loadListings() {
    document.getElementById('listings-list').innerHTML = '<div class="empty-msg">Loading…</div>';
    var currency = tab==='credits' ? 'hotel' : 'credits';
    var params   = { currency: currency, page: curPage };
    if (tab==='items') params.category = itemCat;
    if (srch) params.search = srch;
    var res = await GET(R.listings, params); var ok=res[0], data=res[1];
    if (!ok) { document.getElementById('listings-list').innerHTML='<div class="empty-msg">Failed to load. Try again.</div>'; return; }
    totalPages = data.pages || 1;
    document.getElementById('page-lbl').textContent = data.page+' / '+totalPages;
    document.getElementById('btn-prev').disabled = curPage <= 1;
    document.getElementById('btn-next').disabled = curPage >= totalPages;
    if (!data.listings.length) {
        var extra = tab==='credits' ? '<br><span style="font-size:10px;color:#555;">The Credits market trades Credit Furni for $HOTEL tokens.</span>' : '';
        document.getElementById('listings-list').innerHTML = '<div class="empty-msg">No listings yet.'+extra+'</div>';
        return;
    }
    document.getElementById('listings-list').innerHTML = data.listings.map(function(l) {
        var name=l.public_name||fmt(l.item_name);
        var priceArg = tab==='credits' ? l.hotel_price : l.price;
        return '<div class="listing-row">'+
            '<img class="l-icon" src="'+furniIconSrc(l.item_name)+'" data-n="'+l.item_name+'" onerror="furniIconErr(this)" alt="">'+
            '<div class="l-name">'+name+'</div>'+
            '<div class="l-qty">\xd7'+l.quantity+'</div>'+
            '<div class="l-price">'+priceHtml(l)+'</div>'+
            '<div class="l-seller">'+l.seller+'</div>'+
            '<button class="btn-buy" onclick="doBuy('+l.id+','+priceArg+',\''+name.replace(/'/g,"\\'")+'\')"  >Buy</button>'+
            (IS_ADMIN ? '<button class="btn-buy" style="background:#b91c1c;margin-left:4px" onclick="adminCancelMarket('+l.id+')">Cancel</button>' : '')+
            '</div>';
    }).join('');
}

// Admin only: cancel any active marketplace listing; item(s) return to the seller.
async function adminCancelMarket(id) {
    if (!confirm('Cancel this listing? The item(s) will be returned to the seller.')) return;
    var res = await POST(R.adminCancel, { listing_id: id });
    toast(res[1].message, res[0]);
    if (res[0]) loadListings();
}
async function doBuy(id, price, name) {
    if (tab === 'credits') { return hotelBuy(id, price, name); }   // $HOTEL listing → on-chain payment
    var ok  = await mpConfirm('Buy Item','Purchase '+name+' for '+Number(price).toLocaleString()+' cr?','🛒','Buy');
    if (!ok) return;
    var res = await POST(R.buy,{listing_id:id}); toast(res[1].message,res[0]); if(res[0]) loadListings();
}

// ── On-chain $HOTEL purchase (non-custodial: buyer signs the transfer with Phantom) ────────
var SLEEP = function(ms){ return new Promise(function(r){ setTimeout(r, ms); }); };
function popOutMarket(){ window.open(window.location.href, 'solmarket', 'width=900,height=760,menubar=no,toolbar=no'); }

async function ensureWallet(){
    if (WALLET) return WALLET;
    var p = window.solana;
    if (!p || !p.isPhantom){
        if (IN_IFRAME){ popOutMarket(); toast('Open the payment window that just appeared, then buy there.', false); }
        else toast('Phantom wallet not detected. Install the Phantom browser extension.', false);
        return null;
    }
    try {
        var resp = await p.connect();
        var w = resp.publicKey.toString();
        if (w !== EXPECTED){ toast('That Phantom wallet does not match your account wallet. Connect the one you logged in with.', false); return null; }
        WALLET = w; return w;
    } catch(e){
        if (IN_IFRAME){ popOutMarket(); toast('Could not connect inside the game window — use the payment window that opened.', false); }
        else toast('Wallet connection cancelled.', false);
        return null;
    }
}

// Build & send the $HOTEL transfer: 95% → seller ATA, 5% → treasury ATA, idempotent ATA creation,
// reference attached so the server can discover & validate the finalized tx (Solana Pay style).
async function sendHotelPayment(wallet, d){
    var web3 = window.solanaWeb3;
    // The token program is supplied by the server (standard SPL Token OR Token-2022). Building the
    // ATA + transfer instructions against the right program is mandatory — the wrong one fails.
    var TOKEN_PROGRAM = new web3.PublicKey(d.token_program);
    var ATA_PROGRAM   = new web3.PublicKey('ATokenGPvbdGVxr1b2hvZbsiqW5xWH25efTNsLJA8knL');
    var SYS  = web3.SystemProgram.programId;
    var mint = new web3.PublicKey(d.mint), buyer = new web3.PublicKey(wallet);
    var seller = new web3.PublicKey(d.seller_wallet), treasury = new web3.PublicKey(d.treasury);
    var decimals = (d.decimals & 0xff);
    // ATA is derived with the owning token program in the seeds (differs for Token-2022).
    function ata(owner){ return web3.PublicKey.findProgramAddressSync([owner.toBuffer(), TOKEN_PROGRAM.toBuffer(), mint.toBuffer()], ATA_PROGRAM)[0]; }
    var buyerAta = ata(buyer), sellerAta = ata(seller), treasuryAta = ata(treasury);
    function createAtaIx(owner, ataPk){
        return new web3.TransactionInstruction({ programId: ATA_PROGRAM, keys: [
            {pubkey: buyer, isSigner:true,  isWritable:true},
            {pubkey: ataPk, isSigner:false, isWritable:true},
            {pubkey: owner, isSigner:false, isWritable:false},
            {pubkey: mint,  isSigner:false, isWritable:false},
            {pubkey: SYS,   isSigner:false, isWritable:false},
            {pubkey: TOKEN_PROGRAM, isSigner:false, isWritable:false},
        ], data: Buffer.from([1]) }); // 1 = CreateIdempotent
    }
    function u64le(s){ var b = Buffer.alloc(8); b.writeBigUInt64LE(BigInt(s)); return b; }
    // TransferChecked (opcode 12): works for both token programs and is required for Token-2022.
    // keys: source, mint, destination, owner(signer)[, extra]   data: [12, amount u64 LE, decimals u8]
    function transferIx(destAta, amountStr, extra){
        var keys = [
            {pubkey: buyerAta, isSigner:false, isWritable:true},
            {pubkey: mint,     isSigner:false, isWritable:false},
            {pubkey: destAta,  isSigner:false, isWritable:true},
            {pubkey: buyer,    isSigner:true,  isWritable:false},
        ];
        if (extra) keys = keys.concat(extra);
        return new web3.TransactionInstruction({ programId: TOKEN_PROGRAM, keys: keys,
            data: Buffer.concat([Buffer.from([12]), u64le(amountStr), Buffer.from([decimals])]) });
    }
    var tx = new web3.Transaction();
    tx.add(createAtaIx(seller, sellerAta));
    tx.add(createAtaIx(treasury, treasuryAta));
    tx.add(transferIx(sellerAta,   d.seller_raw, [{pubkey: new web3.PublicKey(d.reference), isSigner:false, isWritable:false}]));
    tx.add(transferIx(treasuryAta, d.fee_raw));
    tx.feePayer = buyer;
    tx.recentBlockhash = d.blockhash;
    await window.solana.signAndSendTransaction(tx);
}

async function hotelBuy(id, price, name){
    var ok = await mpConfirm('Buy with $HOTEL','Purchase '+name+' for '+fhtl(price)+' $HOTEL?  95% to the seller, 5% fee to treasury.','🪙','Buy');
    if (!ok) return;
    if (typeof window.Buffer === 'undefined' || !window.solanaWeb3){ toast('Payment library still loading — try again in a moment.', false); return; }
    var wallet = await ensureWallet();
    if (!wallet) return;

    toast('Preparing your payment…', true, true);
    var intent = await POST(R.hotelIntent, { listing_id: id });
    if (!intent[0]){ toast((intent[1] && intent[1].message) || 'Could not start the purchase.', false); return; }
    var d = intent[1];

    try {
        toast('Approve the '+fhtl(price)+' $HOTEL payment in Phantom…', true, true);
        await sendHotelPayment(wallet, d);
    } catch(e){ toast('Payment cancelled or failed: '+((e && e.message) || e), false); return; }

    toast('Payment sent. Confirming on-chain (finalized)…', true, true);
    for (var i = 0; i < 40; i++){
        await SLEEP(3000);
        var v  = await POST(R.hotelConfirm, { intent_id: d.intent_id });
        var st = v[1] && v[1].status;
        if (st === 'granted'){ toast('Purchase complete — the item is in your inventory!', true); loadListings(); return; }
        if (st === 'invalid' || st === 'error'){ toast('Could not validate: '+((v[1] && v[1].message) || ''), false); return; }
        // pending → keep polling
    }
    toast('Still confirming — if $HOTEL left your wallet, the item will arrive shortly.', true);
}
function search()   { srch=document.getElementById('search-inp').value.trim(); curPage=1; loadListings(); }
function paginate(d){ curPage=Math.max(1,Math.min(totalPages,curPage+d)); loadListings(); }
document.getElementById('search-inp').addEventListener('keydown',function(e){if(e.key==='Enter')search();});

// ── My Listings ───────────────────────────────────────────────────────────
async function loadMine() {
    document.getElementById('mine-active').innerHTML='<div class="empty-msg" style="padding:8px;">Loading…</div>';
    document.getElementById('mine-history').innerHTML='';
    var res=await GET(R.myListings); var ok=res[0],data=res[1];
    if(!ok){document.getElementById('mine-active').innerHTML='<div class="empty-msg" style="padding:8px;">Failed to load.</div>';return;}
    var active=data.filter(function(l){return l.status==='active';});
    var history=data.filter(function(l){return l.status!=='active';});
    document.getElementById('mine-active').innerHTML = active.length
        ? active.map(function(l){
            var name=l.public_name||fmt(l.item_name);
            return '<div class="my-row"><img class="my-icon" src="'+furniIconSrc(l.item_name)+'" data-n="'+l.item_name+'" onerror="furniIconErr(this)" alt=""><div style="flex:1;">'+name+'</div><div class="l-qty">\xd7'+l.quantity+'</div><div>'+(l.currency==='credits'?pcr(l.price):phtl(l.hotel_price))+'</div><button class="btn-cancel" onclick="doCancel('+l.id+')">Cancel</button></div>';
        }).join('')
        : '<div class="empty-msg" style="padding:8px;">No active listings.</div>';
    document.getElementById('mine-history').innerHTML = history.length
        ? history.slice(0,25).map(function(l){
            var name=l.public_name||fmt(l.item_name);
            return '<div class="my-row"><img class="my-icon" src="'+furniIconSrc(l.item_name)+'" data-n="'+l.item_name+'" onerror="furniIconErr(this)" alt=""><div style="flex:1;">'+name+'</div><div class="l-qty">\xd7'+l.quantity+'</div><div>'+(l.currency==='credits'?pcr(l.price):phtl(l.hotel_price))+'</div><span class="badge '+l.status+'">'+l.status+'</span></div>';
        }).join('')
        : '<div class="empty-msg" style="padding:8px;">No history yet.</div>';
}
async function doCancel(id) {
    var ok=await mpConfirm('Cancel Listing','Cancel this listing? Your items will be returned to your inventory.','✕','Cancel Listing');
    if(!ok) return;
    var res=await POST(R.cancel,{listing_id:id}); toast(res[1].message,res[0]); if(res[0]) loadMine();
}

// ── Inventory picker & list form ──────────────────────────────────────────
async function togglePicker() {
    var picker=document.getElementById('inv-picker'),trigger=document.getElementById('btn-list-trigger');
    if(picker.style.display!=='none'){closeLF();return;}
    picker.style.display='block'; trigger.classList.add('open');
    document.getElementById('inv-grid').innerHTML='<div style="color:#555;font-size:11px;padding:10px;">Loading…</div>';
    var res=await GET(R.inventory); inv=res[0]?res[1]:[];
    if(!inv.length){document.getElementById('inv-grid').innerHTML='<div style="color:#555;font-size:11px;padding:10px;">Your inventory is empty.</div>';return;}
    document.getElementById('inv-grid').innerHTML=inv.map(function(it,i){
        var label=it.public_name||fmt(it.item_name);
        return '<div class="inv-card" id="ic-'+i+'" onclick="pickItem('+i+')">'+
            '<img class="inv-icon" src="'+furniIconSrc(it.item_name)+'" data-n="'+it.item_name+'" onerror="furniIconErr(this,\'emoji\')" alt="">'+
            '<span class="inv-icon-fallback" style="display:none;">'+(it.is_credit_furni?'💎':'🪑')+'</span>'+
            '<div class="inv-name">'+label+'</div><div class="inv-qty">\xd7'+it.quantity+'</div></div>';
    }).join('');
}
function populateFixedForm(item) {
    var isCr = item.is_credit_furni;
    document.getElementById('lf-name').textContent      = item.public_name || fmt(item.item_name);
    document.getElementById('lf-badge').textContent     = '';
    document.getElementById('lf-qty').value             = 1;
    document.getElementById('lf-qty').max               = item.quantity;
    document.getElementById('lf-qmax').textContent      = item.quantity;
    document.getElementById('lf-price').value           = '0';
    document.getElementById('lf-price').step            = isCr ? '0.000001' : '1';
    document.getElementById('lf-price').min             = isCr ? '0.000001' : '1';
    document.getElementById('lf-price-lbl').textContent = isCr ? 'HOTEL' : 'Credits';
    document.getElementById('lf-unit').textContent      = isCr ? 'HOTEL' : 'cr';
}
function populateAuctionListForm(item) {
    document.getElementById('lfa-name').textContent = item.public_name || fmt(item.item_name);
    document.getElementById('lfa-qty').max          = item.quantity;
    document.getElementById('lfa-qty').value        = 1;
    document.getElementById('lfa-qmax').textContent = item.quantity;
    document.getElementById('lfa-bid').value        = '0';
}
function setListingType(t) {
    if (t === 'auction' && selItem && selItem.is_credit_furni) return;
    listingType = t;
    ['fixed','auction'].forEach(function(k) {
        var el = document.getElementById('ltype-'+k);
        if (el) el.classList.toggle('sel', k === t);
    });
    document.getElementById('list-form').style.display         = t === 'fixed'   ? 'block' : 'none';
    document.getElementById('list-form-auction').style.display = t === 'auction' ? 'block' : 'none';
    if (t === 'fixed'   && selItem) populateFixedForm(selItem);
    if (t === 'auction' && selItem) populateAuctionListForm(selItem);
    var target = t === 'fixed' ? 'list-form' : 'list-form-auction';
    document.getElementById(target).scrollIntoView({behavior:'smooth',block:'nearest'});
}
function pickItem(i) {
    document.querySelectorAll('.inv-card').forEach(function(c){c.classList.remove('sel');});
    document.getElementById('ic-'+i).classList.add('sel');
    selItem = inv[i];
    // Credit furni can only go to the fixed price market, disable Auction option
    var aBtn = document.getElementById('ltype-auction');
    if (selItem.is_credit_furni) {
        aBtn.classList.add('disabled');
        aBtn.title = 'Credit items cannot be auctioned';
        listingType = 'fixed';
    } else {
        aBtn.classList.remove('disabled');
        aBtn.title = '';
    }
    // Show type selector, hide both forms until type chosen
    document.getElementById('listing-type-sel').style.display = 'flex';
    document.getElementById('list-form').style.display         = 'none';
    document.getElementById('list-form-auction').style.display = 'none';
    // Apply current listing type (auto-selects fixed for credit items)
    setListingType(listingType);
    document.getElementById('listing-type-sel').scrollIntoView({behavior:'smooth',block:'nearest'});
}
function adjLfaQty(d) {
    var el = document.getElementById('lfa-qty');
    el.value = Math.max(1, Math.min(parseInt(el.max)||1, (parseInt(el.value)||1)+d));
}
function pickLfaDur(h, el) {
    document.querySelectorAll('.lf-dur-btn').forEach(function(b){b.classList.remove('sel');});
    el.classList.add('sel');
    lfaDuration = h;
}
async function submitFromListingsAuction() {
    if (!selItem) return;
    var qty      = parseInt(document.getElementById('lfa-qty').value)||0;
    var startBid = parseInt(document.getElementById('lfa-bid').value)||0;
    if (qty < 1 || qty > selItem.quantity) { toast('Invalid quantity.', false); return; }
    if (startBid < 1) { toast('Starting bid must be at least 1.', false); return; }
    var itemIds = selItem.instance_ids.slice(0, qty);
    var res = await POST(R.auctionList, {
        base_item_id:   selItem.base_item_id,
        item_ids:       itemIds,
        start_bid:      startBid,
        duration_hours: lfaDuration,
    });
    toast(res[1].message, res[0]);
    if (res[0]) { closeLF(); loadMine(); switchTab('auction'); window.showAuctionSubTab('mine'); }
}
function adjQty(d){var el=document.getElementById('lf-qty');el.value=Math.max(1,Math.min(parseInt(el.max)||1,(parseInt(el.value)||1)+d));}
function closeLF(){
    selItem = null;
    document.getElementById('list-form').style.display           = 'none';
    document.getElementById('list-form-auction').style.display   = 'none';
    document.getElementById('listing-type-sel').style.display    = 'none';
    document.getElementById('inv-picker').style.display          = 'none';
    document.getElementById('btn-list-trigger').classList.remove('open');
    document.querySelectorAll('.inv-card').forEach(function(c){c.classList.remove('sel');});
    // Reset type buttons
    var fb = document.getElementById('ltype-fixed');
    var ab = document.getElementById('ltype-auction');
    if (fb) fb.classList.remove('sel');
    if (ab) ab.classList.remove('sel', 'disabled');
}
async function submitList() {
    if(!selItem) return;
    var qty=parseInt(document.getElementById('lf-qty').value)||0;
    var price=parseFloat(document.getElementById('lf-price').value)||0;
    if(qty<1||qty>selItem.quantity){toast('Invalid quantity.',false);return;}
    if(price<=0){toast('Price must be greater than 0.',false);return;}
    var currency=selItem.is_credit_furni?'hotel':'credits';
    var itemIds=selItem.instance_ids.slice(0,qty);
    var body={base_item_id:selItem.base_item_id,item_ids:itemIds,currency:currency};
    if(currency==='credits'){body.price=Math.floor(price);}else{body.hotel_price=price;}
    var res=await POST(R.list,body); toast(res[1].message,res[0]); if(res[0]){closeLF();loadMine();}
}

// ── Global keyboard handler ───────────────────────────────────────────────
document.addEventListener('keydown', function(e) {
    if(document.getElementById('mp-overlay').classList.contains('open')){
        if(e.key==='Escape') document.getElementById('mp-dlg-no').click();
        if(e.key==='Enter')  document.getElementById('mp-dlg-yes').click();
    }
    if(document.getElementById('bid-overlay').classList.contains('open')){
        if(e.key==='Escape') closeBidDlg();
        if(e.key==='Enter')  submitBid();
    }
    if(document.getElementById('ah-overlay').classList.contains('open')){
        if(e.key==='Escape') ahResolve(false);
    }
});

// ── Auction section ───────────────────────────────────────────────────────
(function() {
    var AH = {
        LISTINGS: @json(route('embed.auction.listings')),
        LIST:     @json(route('embed.auction.list')),
        BID:      @json(route('embed.auction.bid')),
        CANCEL:   @json(route('embed.auction.cancel')),
        ADMIN_CANCEL: @json(route('embed.auction.admin-cancel')),
        MINE:     @json(route('embed.auction.mine')),
        INV:      @json(route('embed.auction.inventory')),
    };
    var _page=1, _pages=1, _bidTarget=null, _ahConfirmResolve=null, _ctTimer=null;
    var _selBase=null, _selIds=[], _selDuration=24;
    var EL = function(id){return document.getElementById(id);};

    var ahPost = async function(url, body) {
        var r=await fetch(url,{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(body)});
        return {ok:r.ok,data:await r.json()};
    };
    var ahGet = async function(url) {
        var r=await fetch(url,{headers:{'Accept':'application/json'}});
        return {ok:r.ok,data:await r.json()};
    };

    function setStatus(msg,type){var el=EL('ah-status');if(!el)return;el.textContent=msg;el.className='ah-status'+(type?' '+type:'');}

    function iconImg(n,s){s=s||30;return '<img class="ah-icon" width="'+s+'" height="'+s+'" src="'+furniIconSrc(n)+'" data-n="'+n+'" onerror="furniIconErr(this)" alt="">';}

    function timeLeft(endsAt) {
        var diff=Math.max(0,new Date(endsAt)-Date.now());
        if(!diff) return{text:'Ended',cls:'done'};
        var h=Math.floor(diff/3600000),m=Math.floor((diff%3600000)/60000),s=Math.floor((diff%60000)/1000);
        if(h>=24){var d=Math.floor(h/24);return{text:d+'d '+(h%24)+'h',cls:'ok'};}
        if(h>=6) return{text:h+'h '+m+'m',cls:'ok'};
        if(h>=1) return{text:h+'h '+m+'m',cls:'warn'};
        return{text:m+'m '+s+'s',cls:'hot'};
    }

    window.showAuctionSubTab = function(t) {
        ['browse','mine'].forEach(function(k){
            var tab=EL('ahtab-'+k),pane=EL('ah-pane-'+k);
            if(tab)  tab.classList.toggle('active',k===t);
            if(pane) pane.classList.toggle('active',k===t);
        });
        if(t==='mine') loadAuctionMine();
    };

    window.loadAuctionListings = async function(page) {
        if(_ctTimer){clearInterval(_ctTimer);_ctTimer=null;}
        _page=page;
        var q=(EL('ah-search-inp')?EL('ah-search-inp').value:'').trim();
        var url=AH.LISTINGS+'?token='+encodeURIComponent(TOKEN)+'&page='+page+'&q='+encodeURIComponent(q);
        EL('ah-listings-body').innerHTML='<tr><td colspan="6"><div class="ah-loading">Loading…</div></td></tr>';
        var result=await ahGet(url);
        if(!result.ok){EL('ah-listings-body').innerHTML='<tr><td colspan="6" style="color:#c0392b;padding:10px;font-size:11px;">Failed to load.</td></tr>';return;}
        var data=result.data; _pages=data.pages;
        EL('ah-page-info').textContent=data.total?'Page '+data.page+' of '+data.pages+' ('+data.total+' auctions)':'No auctions found';
        EL('ah-btn-prev').disabled=page<=1; EL('ah-btn-next').disabled=page>=_pages;
        if(!data.listings.length){EL('ah-listings-body').innerHTML='<tr><td colspan="6" style="color:#6b7280;padding:12px;text-align:center;font-size:11px;">No active auctions. List yours in My Activity!</td></tr>';return;}
        function renderRows(){
            if(!EL('ah-listings-body')) return;
            EL('ah-listings-body').innerHTML=data.listings.map(function(l){
                var tl=timeLeft(l.ends_at);
                var bid=l.has_bids?'<span class="bid-val">'+l.current_bid+' cr</span>':'<span class="bid-start">Start: '+l.start_bid+' cr</span>';
                return '<tr><td>'+iconImg(l.item_name)+'</td><td><strong>'+l.public_name+'</strong>'+(l.quantity>1?' <span style="color:#6b7280">\xd7'+l.quantity+'</span>':'')+'</td><td class="r">'+bid+'</td><td class="r"><span class="time-pill '+tl.cls+'">'+tl.text+'</span></td><td style="color:#5a6472;">'+l.seller+'</td><td class="r"><button class="btn-ah btn-teal" style="font-size:10px;padding:2px 8px;" onclick=\'openBidDlg('+JSON.stringify(l)+')\'>Bid</button>'+(IS_ADMIN?' <button class="btn-ah" style="font-size:10px;padding:2px 8px;background:#b91c1c;color:#fff" onclick="adminCancelAuction('+l.id+')">Cancel</button>':'')+'</td></tr>';
            }).join('');
        }
        renderRows(); _ctTimer=setInterval(renderRows,1000);
    };

    window.changeAuctionPage = function(d){loadAuctionListings(_page+d);};
    EL('ah-search-inp')&&EL('ah-search-inp').addEventListener('keydown',function(e){if(e.key==='Enter')loadAuctionListings(1);});

    window.openBidDlg = function(l) {
        _bidTarget=l;
        var minBid=l.has_bids?l.current_bid+(l.current_bid>=100?5:1):l.start_bid;
        EL('bid-dlg-item').textContent=l.public_name+(l.quantity>1?' \xd7'+l.quantity:'');
        EL('bid-dlg-sub').textContent=l.has_bids?'Current bid: '+l.current_bid+' cr — yours must be ≥ '+minBid+' cr':'No bids yet. Starting bid: '+l.start_bid+' cr';
        var inp=EL('bid-amount-input'); inp.min=minBid; inp.value=minBid;
        EL('bid-overlay').classList.add('open'); inp.focus(); inp.select();
    };
    window.closeBidDlg = function(){EL('bid-overlay').classList.remove('open');_bidTarget=null;};
    window.submitBid = async function() {
        if(!_bidTarget) return;
        var amount=parseInt(EL('bid-amount-input').value,10);
        var minBid=_bidTarget.has_bids?_bidTarget.current_bid+(_bidTarget.current_bid>=100?5:1):_bidTarget.start_bid;
        if(isNaN(amount)||amount<minBid){setStatus('Bid must be at least '+minBid+' credits.','err');return;}
        EL('bid-confirm-btn').disabled=true;
        var r=await ahPost(AH.BID,{token:TOKEN,auction_id:_bidTarget.id,amount:amount});
        EL('bid-confirm-btn').disabled=false;
        closeBidDlg(); setStatus(r.data.message,r.ok?'ok':'err');
        if(r.ok) loadAuctionListings(_page);
    };

    function ahConfirm(title,body,icon){
        return new Promise(function(resolve){
            _ahConfirmResolve=resolve;
            EL('ah-dlg-title').textContent=title; EL('ah-dlg-body').textContent=body; EL('ah-dlg-icon').textContent=icon||'!';
            EL('ah-overlay').classList.add('open'); EL('ah-dlg-yes').focus();
        });
    }
    window.ahResolve = function(v){EL('ah-overlay').classList.remove('open');if(_ahConfirmResolve){_ahConfirmResolve(v);_ahConfirmResolve=null;}};

    async function loadAuctionMine() {
        var scroll=EL('ah-mine-scroll'); if(!scroll) return;
        scroll.innerHTML='<div class="ah-loading">Loading…</div>';
        var results=await Promise.all([
            ahGet(AH.MINE+'?token='+encodeURIComponent(TOKEN)),
            ahGet(AH.INV +'?token='+encodeURIComponent(TOKEN)),
        ]);
        var mineRes=results[0],invRes=results[1];
        if(!mineRes.ok){scroll.innerHTML='<div class="ah-loading">Failed to load.</div>';return;}
        var selling=mineRes.data.selling, bidding=mineRes.data.bidding;
        var inventory=invRes.ok?invRes.data.filter(function(it){return !it.is_credit_furni;}):[]; // credit furni blocked
        scroll.innerHTML='';

        // My listings
        var sellingEl=document.createElement('div'); sellingEl.className='ah-section';
        var activeSelling=selling.filter(function(r){return r.status==='active';});
        sellingEl.innerHTML='<div class="ah-section-hd">My Listings ('+activeSelling.length+' active)</div>';
        if(!activeSelling.length){sellingEl.innerHTML+='<div class="ah-empty">No active auction listings.</div>';}
        else{activeSelling.forEach(function(r){
            var tl=timeLeft(r.ends_at),div=document.createElement('div'); div.className='ah-my-row';
            div.innerHTML=iconImg(r.item_name,26)+'<div style="flex:1;font-size:11px;font-weight:600;">'+r.public_name+(r.quantity>1?' \xd7'+r.quantity:'')+'</div>'+
                '<div style="font-size:11px;font-weight:700;color:#185D79;">'+(r.has_bids?r.current_bid+' cr':'Start: '+r.start_bid+' cr')+'</div>'+
                '<span class="time-pill '+tl.cls+'" style="font-size:9px;">'+tl.text+'</span>'+
                (!r.has_bids?'<button class="btn-ah btn-red" style="font-size:10px;padding:2px 8px;" onclick="doAuctionCancel('+r.id+',\''+r.public_name.replace(/'/g,"\\'")+'\')">Cancel</button>':'<span style="font-size:10px;color:#6b7280;">Bids placed</span>');
            sellingEl.appendChild(div);
        });}
        scroll.appendChild(sellingEl);

        // Winning bids
        var biddingEl=document.createElement('div'); biddingEl.className='ah-section';
        biddingEl.innerHTML='<div class="ah-section-hd">Auctions I\'m Winning ('+bidding.length+')</div>';
        if(!bidding.length){biddingEl.innerHTML+='<div class="ah-empty">You\'re not leading any bids.</div>';}
        else{bidding.forEach(function(r){
            var tl=timeLeft(r.ends_at),div=document.createElement('div'); div.className='ah-my-row';
            div.innerHTML=iconImg(r.item_name,26)+'<div style="flex:1;font-size:11px;font-weight:600;">'+r.public_name+(r.quantity>1?' \xd7'+r.quantity:'')+'</div>'+
                '<div style="font-size:11px;font-weight:700;color:#185D79;">'+r.current_bid+' cr</div>'+
                '<span class="time-pill '+tl.cls+'" style="font-size:9px;">'+tl.text+'</span>'+
                '<span style="font-size:10px;color:#6b7280;">'+r.seller+'</span>';
            biddingEl.appendChild(div);
        });}
        scroll.appendChild(biddingEl);

        // List an item
        var listEl=document.createElement('div'); listEl.className='ah-section';
        listEl.innerHTML='<div class="ah-section-hd">List an Item for Auction</div>';
        if(!inventory.length){listEl.innerHTML+='<div class="ah-empty">No auctionable items in inventory. (Credit items cannot be auctioned.)</div>';}
        else{
            _selBase=null; _selIds=[]; _selDuration=24;
            var form=document.createElement('div'); form.className='ah-list-form';
            form.innerHTML=
                '<div class="ah-form-row"><label>Select Item</label><div class="ah-inv-picker" id="ah-inv-picker">'+
                inventory.map(function(it){return '<div class="ah-inv-row" onclick="pickAuctionInvItem('+it.base_item_id+','+JSON.stringify(it.instance_ids)+',this)"><img width="22" height="22" src="'+furniIconSrc(it.item_name)+'" data-n="'+it.item_name+'" onerror="furniIconErr(this)" alt=""><span class="ah-inv-row-name">'+(it.public_name||it.item_name)+'</span><span class="ah-inv-row-qty">\xd7'+it.quantity+'</span></div>';}).join('')+
                '</div></div>'+
                '<div class="ah-form-row" id="ah-qty-row" style="display:none;"><label>Quantity (max: <span id="ah-max-qty">0</span>)</label><input type="number" id="ah-list-qty" min="1" value="1" style="max-width:80px;"></div>'+
                '<div class="ah-form-row"><label>Starting Bid (credits)</label><input type="number" id="ah-list-bid" min="1" value="10" style="max-width:120px;"></div>'+
                '<div class="ah-form-row"><label>Duration</label><div class="dur-grid">'+
                [6,12,24,48].map(function(h){return '<div class="dur-btn'+(h===24?' sel':'')+'" onclick="pickAuctionDur('+h+',this)">'+(h<24?h+'h':(h/24)+'d')+'</div>';}).join('')+
                '</div></div>'+
                '<div class="ah-form-row" style="text-align:right;"><button class="btn-ah btn-teal" id="ah-list-btn" onclick="submitAuctionList()" disabled>List Auction</button></div>';
            listEl.appendChild(form);
        }
        scroll.appendChild(listEl);
    }

    window.doAuctionCancel = async function(id,name){
        var yes=await ahConfirm('Cancel Auction','Cancel your auction for "'+name+'"? Items will be returned to your inventory.','✖');
        if(!yes) return;
        var r=await ahPost(AH.CANCEL,{token:TOKEN,auction_id:id});
        setStatus(r.data.message,r.ok?'ok':'err'); if(r.ok) loadAuctionMine();
    };

    // Admin only: cancel any active auction (returns items to seller, refunds the bid).
    window.adminCancelAuction = async function(id){
        if(!confirm('Cancel this auction? The item(s) return to the seller and any active bid is refunded.')) return;
        var r=await ahPost(AH.ADMIN_CANCEL,{token:TOKEN,auction_id:id});
        setStatus(r.data.message,r.ok?'ok':'err'); if(r.ok) loadAuctionListings(_page);
    };

    window.pickAuctionInvItem = function(baseId,ids,el){
        document.querySelectorAll('.ah-inv-row').forEach(function(r){r.classList.remove('sel');});
        el.classList.add('sel'); _selBase=baseId; _selIds=ids;
        EL('ah-max-qty').textContent=ids.length;
        EL('ah-qty-row').style.display=ids.length>1?'':'none';
        EL('ah-list-qty').max=ids.length; EL('ah-list-qty').value=1;
        EL('ah-list-btn').disabled=false;
    };

    window.pickAuctionDur = function(h,el){
        document.querySelectorAll('.dur-btn').forEach(function(b){b.classList.remove('sel');});
        el.classList.add('sel'); _selDuration=h;
    };

    window.submitAuctionList = async function(){
        if(!_selBase) return;
        var qty=Math.max(1,Math.min(parseInt((EL('ah-list-qty')||{value:'1'}).value,10),_selIds.length||1));
        var startBid=parseInt(EL('ah-list-bid').value,10);
        if(isNaN(startBid)||startBid<1){setStatus('Starting bid must be at least 1 credit.','err');return;}
        var ids=_selIds.slice(0,qty);
        EL('ah-list-btn').disabled=true;
        var r=await ahPost(AH.LIST,{token:TOKEN,base_item_id:_selBase,item_ids:ids,start_bid:startBid,duration_hours:_selDuration});
        EL('ah-list-btn').disabled=false;
        setStatus(r.data.message,r.ok?'ok':'err');
        if(r.ok){_selBase=null;_selIds=[];loadAuctionMine();}
    };

})();

// ── Init ──────────────────────────────────────────────────────────────────
loadListings();
</script>
</x-embed-layout>
