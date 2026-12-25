<?php
/**
 * Shared styles and helpers for the Database Services pages.
 */
?>
<style>
.dbs-toolbar { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:12px; font-size:13px; }
.dbs-toolbar-left, .dbs-toolbar-right { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
.dbs-toolbar-right { flex-wrap:nowrap; white-space:nowrap; }
.dbs-toolbar select.dbs-per { width:auto; flex:0 0 auto; padding:2px 24px 2px 8px; font-size:12px; }
.dbs-toolbar input.dbs-jump { width:56px; flex:0 0 56px; padding:3px 6px; }
.dbs-search-row { margin-bottom:12px; display:none; }
.dbs-search-row.open { display:block; }
.dbs-ico { background:none; border:none; cursor:pointer; font-size:15px; line-height:1; padding:2px 4px; color:var(--accent, #3b5648); }
.dbs-ico:hover { opacity:.75; }
.dbs-ico.cancel { color:#b8862f; }
.dbs-ico.save { color:#c47a1a; }
.dbs-inline { width:100%; min-width:160px; padding:4px 8px; font-size:13px; }
.dbs-note { font-size:12.5px; color:var(--muted, #7a8590); margin-top:10px; line-height:1.55; }
.dbs-pw-row { display:flex; align-items:center; gap:6px; }
.dbs-pw-row input { flex:1; }
.dbs-meter { height:5px; background:#e6e9ee; border-radius:3px; margin-top:7px; overflow:hidden; }
.dbs-meter > i { display:block; height:100%; width:0; border-radius:3px; background:#a2484f; transition:width .3s, background .3s; }
.dbs-strength-lbl { font-size:11.5px; color:var(--muted, #7a8590); margin-top:4px; min-height:14px; }
.dbs-user-edit .dbs-pwline { margin-top:6px; font-size:12px; color:var(--muted, #7a8590); display:flex; align-items:center; gap:6px; }
.dbs-user-edit .dbs-pwline input { flex:1; min-width:120px; padding:3px 6px; font-size:12px; }
.dbs-banner { border-radius:8px; padding:12px 16px; margin-bottom:18px; font-size:13.5px; }
.dbs-banner.off { background:#fdecea; border:1px solid #f5c6cb; color:#a12633; }
.dbs-banner.on { background:#eaf6ec; border:1px solid #b8dfc0; color:#1e6b35; }
.dbs-err { border-color:#f5c6cb; background:#fdecea; margin-bottom:20px; }
.dbs-err .panel-body { color:#a12633; font-size:14px; }
.dbs-info { display:inline-flex; align-items:center; justify-content:center; width:16px; height:16px; background:var(--accent, #3b5648); color:#fff; border-radius:50%; font-size:10px; font-weight:700; margin-left:4px; cursor:default; vertical-align:middle; }
</style>
<script>
function dbsEsc(s) {
    var d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML;
}
function dbsScore(v) {
    var s = 0;
    if (v.length >= 8) s++;
    if (v.length >= 12) s++;
    if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
    if (/[0-9]/.test(v)) s++;
    if (/[^A-Za-z0-9]/.test(v)) s++;
    return Math.min(s, 5);
}
function dbsMeter(inputId, barId, lblId) {
    var inp = document.getElementById(inputId), bar = document.getElementById(barId), lbl = document.getElementById(lblId);
    if (!inp || !bar) return;
    var v = inp.value, sc = v ? dbsScore(v) : 0;
    var col = sc <= 1 ? '#a2484f' : sc <= 2 ? '#b8862f' : sc <= 3 ? '#c9a227' : '#4f8a5f';
    bar.style.width = (sc * 20) + '%';
    bar.style.background = col;
    if (lbl) lbl.textContent = v ? ('Strength: ' + sc + ' / 5') : '';
}
function dbsGenPass(inputId, barId, lblId) {
    var chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789!@#$%^&*';
    var arr = new Uint8Array(16), pwd = '';
    crypto.getRandomValues(arr);
    for (var i = 0; i < arr.length; i++) pwd += chars[arr[i] % chars.length];
    var inp = document.getElementById(inputId);
    if (inp) { inp.value = pwd; inp.type = 'text'; }
    dbsMeter(inputId, barId, lblId);
}
function dbsToggleVis(inputId) {
    var i = document.getElementById(inputId);
    if (i) i.type = i.type === 'password' ? 'text' : 'password';
}
function dbsToggleSearch() {
    var row = document.getElementById('dbs-search-row');
    if (!row) return;
    row.classList.toggle('open');
    var inp = document.getElementById('dbs-search');
    if (row.classList.contains('open') && inp) inp.focus();
}
function dbsPager(cfg) {
    var table = document.querySelector(cfg.table);
    if (!table) return null;
    var state = { page: 1 };
    function rows() { return Array.prototype.slice.call(table.querySelectorAll('tbody tr.dbs-row')); }
    function perPage() {
        var el = document.querySelector(cfg.per);
        return parseInt(el ? el.value : '50', 10) || 50;
    }
    function visible() {
        var q = cfg.search ? (document.querySelector(cfg.search).value || '').toLowerCase().trim() : '';
        return rows().filter(function (r) {
            return !q || r.textContent.toLowerCase().indexOf(q) !== -1;
        });
    }
    function render() {
        var pp = perPage(), vis = visible(), total = vis.length;
        var tp = Math.max(1, Math.ceil(total / pp));
        if (state.page > tp) state.page = tp;
        if (state.page < 1) state.page = 1;
        rows().forEach(function (r) { r.style.display = 'none'; });
        vis.forEach(function (r, i) {
            if (i >= (state.page - 1) * pp && i < state.page * pp) r.style.display = '';
        });
        if (cfg.found) { var f = document.querySelector(cfg.found); if (f) f.textContent = total; }
        if (cfg.info) { var inf = document.querySelector(cfg.info); if (inf) inf.textContent = 'Page ' + state.page + ' of ' + tp; }
    }
    function go() {
        var j = document.querySelector(cfg.jump);
        var v = parseInt(j ? j.value : '', 10);
        if (v > 0) state.page = v;
        render();
    }
    var per = document.querySelector(cfg.per);
    if (per) per.addEventListener('change', function () { state.page = 1; render(); });
    var btn = document.querySelector(cfg.go);
    if (btn) btn.addEventListener('click', go);
    if (cfg.jump) {
        var j = document.querySelector(cfg.jump);
        if (j) j.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); go(); } });
    }
    if (cfg.search) {
        var s = document.querySelector(cfg.search);
        if (s) s.addEventListener('input', function () { state.page = 1; render(); });
    }
    render();
    return { render: render };
}
</script>
