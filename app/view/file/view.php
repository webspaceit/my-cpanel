<?php
$ext      = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$language = match($ext) {
    'php'                       => 'php',
    'js','jsx','ts','tsx','mjs' => 'javascript',
    'css','scss','less'         => 'css',
    'html','htm'                => 'html',
    'json'                      => 'json',
    'xml'                       => 'xml',
    'sql'                       => 'sql',
    'sh','bash'                 => 'bash',
    'py'                        => 'python',
    'rb'                        => 'ruby',
    'md'                        => 'markdown',
    'yaml','yml'                => 'yaml',
    default                     => 'plaintext',
};
$backDir = $currentDir ?? dirname($path);
?>

<div id="editor-wrap">

    <!-- Editor toolbar -->
    <div id="editor-toolbar">
        <a class="ed-btn" href="<?php echo $base; ?>/files?dir=<?php echo urlencode($backDir); ?>">
            &#8592; Back
        </a>
        <div class="ed-sep"></div>
        <button class="ed-btn ed-btn-primary" id="btn-save" onclick="editorSave()">
            &#128190; Save
        </button>
        <button class="ed-btn" onclick="editorSaveClose()">
            &#128190; Save &amp; Close
        </button>
        <div class="ed-sep"></div>
        <a class="ed-btn" href="<?php echo $base; ?>/files/download?file=<?php echo urlencode($path); ?>">
            &#8595; Download
        </a>
        <div class="ed-sep"></div>
        <label style="font-size:12.5px;color:#666;display:flex;align-items:center;gap:6px;margin:0;">
            <input type="checkbox" id="ed-wrap" onchange="toggleWrap()" checked style="width:auto;cursor:pointer;">
            Word wrap
        </label>
        <div class="ed-sep"></div>
        <span id="ed-status" style="font-size:12px;color:#888;"></span>
        <div style="margin-left:auto;font-size:12.5px;color:#666;">
            <span style="background:#f0f4f8;padding:3px 10px;border-radius:4px;font-family:monospace;">
                <?php echo htmlspecialchars($path); ?>
            </span>
            &nbsp;
            <span class="ed-lang-badge"><?php echo strtoupper($language); ?></span>
        </div>
    </div>

    <!-- Line numbers + editor -->
    <div id="ed-body">
        <div id="ed-lines" aria-hidden="true"></div>
        <textarea id="ed-content"
                  spellcheck="false"
                  autocomplete="off"
                  autocorrect="off"
                  autocapitalize="off"
                  oninput="editorChange()"
                  onscroll="syncLines()"
                  onkeydown="editorKeydown(event)"><?php echo htmlspecialchars($content); ?></textarea>
    </div>

    <!-- Status bar -->
    <div id="ed-statusbar">
        <span id="ed-cursor">Ln 1, Col 1</span>
        <span id="ed-enc">UTF-8</span>
        <span id="ed-unsaved" style="display:none;color:var(--gold-dark, #b8862f);">● Unsaved changes</span>
        <span style="margin-left:auto;">&#127744; <?php echo htmlspecialchars(basename($path)); ?></span>
    </div>

</div>

<style>
/* Page frame: cream gap around a rounded editor card */
.content { padding: 16px 20px !important; background: var(--content-bg); }

#editor-wrap {
    display: flex;
    flex-direction: column;
    height: calc(100vh - 86px);
    background: #0b1511;
    border-radius: 16px;
    overflow: hidden;
    font-family: Consolas, 'Fira Code', 'Courier New', monospace;
}

/* Toolbar */
#editor-toolbar {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 6px 12px;
    background: #282c34;
    border-bottom: 1px solid #3a3f4a;
    flex-wrap: wrap;
    flex-shrink: 0;
}
.ed-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 11px;
    background: #3a3f4a;
    border: 1px solid #4a5060;
    border-radius: 5px;
    color: #d7e3ee;
    cursor: pointer;
    font-size: 12.5px;
    text-decoration: none;
    transition: background .12s;
}
.ed-btn:hover        { background: #4a5568; }
.ed-btn-primary      { background: var(--accent, #3b5648); border-color: #4a6a58; color: #fff; }
.ed-btn-primary:hover{ background: var(--accent-dark, #2c4235); }
.ed-sep {
    width: 1px; height: 20px;
    background: #4a5060;
    margin: 0 4px;
}
.ed-lang-badge {
    background: color-mix(in srgb, var(--gold) 16%, transparent);
    color: var(--gold, #e3b04b);
    border: 1px solid color-mix(in srgb, var(--gold) 40%, transparent);
    border-radius: 4px;
    padding: 2px 8px;
    font-size: 11px;
    font-family: sans-serif;
    font-weight: 600;
}

/* Editor body */
#ed-body {
    flex: 1;
    display: flex;
    overflow: hidden;
    position: relative;
}

#ed-lines {
    width: 48px;
    min-width: 48px;
    overflow: hidden;
    padding: 12px 0;
    text-align: right;
    background: #21252b;
    color: #4a5568;
    font-size: 13px;
    line-height: 1.6;
    user-select: none;
    flex-shrink: 0;
    border-right: 1px solid #3a3f4a;
    padding-right: 8px;
}

#ed-content {
    flex: 1;
    background: #0b1511;
    color: #abb2bf;
    border: none;
    outline: none;
    resize: none;
    padding: 12px 16px;
    font-size: 13px;
    line-height: 1.6;
    tab-size: 4;
    font-family: inherit;
    caret-color: #528bff;
    overflow: auto;
    white-space: pre;
}
#ed-content.wrap { white-space: pre-wrap; }

/* Status bar */
#ed-statusbar {
    display: flex;
    align-items: center;
    gap: 18px;
    padding: 4px 14px;
    background: #21252b;
    border-top: 1px solid #3a3f4a;
    font-size: 12px;
    color: #7a8590;
    font-family: sans-serif;
    flex-shrink: 0;
}
</style>

<script>
const ED_PATH    = <?php echo json_encode($path); ?>;
const ED_BASE    = document.body.dataset.base || '';
const CSRF_H     = { 'X-CSRF': (document.querySelector('meta[name="csrf"]') || {}).content || '' };
let   edDirty    = false;

/* ---- Line numbers ---- */
function updateLines() {
    const ta    = document.getElementById('ed-content');
    const lines = ta.value.split('\n');
    const nums  = lines.map((_, i) => i + 1).join('\n');
    document.getElementById('ed-lines').textContent = nums;
    /* match line height width */
    const w = String(lines.length).length * 9 + 16;
    document.getElementById('ed-lines').style.width    = w + 'px';
    document.getElementById('ed-lines').style.minWidth = w + 'px';
}

function syncLines() {
    const ta = document.getElementById('ed-content');
    document.getElementById('ed-lines').scrollTop = ta.scrollTop;
}

/* ---- Cursor position ---- */
function updateCursor() {
    const ta    = document.getElementById('ed-content');
    const txt   = ta.value.substring(0, ta.selectionStart);
    const lines = txt.split('\n');
    const ln    = lines.length;
    const col   = lines[lines.length - 1].length + 1;
    document.getElementById('ed-cursor').textContent = 'Ln ' + ln + ', Col ' + col;
}

/* ---- Change ---- */
function editorChange() {
    edDirty = true;
    document.getElementById('ed-unsaved').style.display = 'inline';
    updateLines();
    syncLines();
}

/* ---- Save ---- */
function editorSave() {
    const btn = document.getElementById('btn-save');
    const sta = document.getElementById('ed-status');
    btn.disabled   = true;
    btn.textContent = '&#128190; Saving…';
    sta.textContent = 'Saving…';

    fetch(ED_BASE + '/api/files/save', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json', ...CSRF_H },
        body:    JSON.stringify({ path: ED_PATH, content: document.getElementById('ed-content').value })
    })
    .then(async r => {
        const j = await r.json().catch(() => ({}));
        if (!r.ok) throw new Error(j.error || 'Save failed');
        edDirty = false;
        document.getElementById('ed-unsaved').style.display = 'none';
        sta.textContent = '✓ Saved ' + new Date().toLocaleTimeString();
        btn.innerHTML   = '&#128190; Save';
        btn.disabled    = false;
    })
    .catch(e => {
        toast('Save failed: ' + e.message, 'err');
        btn.innerHTML = '&#128190; Save';
        btn.disabled  = false;
        sta.textContent = '';
    });
}

function editorSaveClose() {
    const ta = document.getElementById('ed-content');
    fetch(ED_BASE + '/api/files/save', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json', ...CSRF_H },
        body:    JSON.stringify({ path: ED_PATH, content: ta.value })
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) window.location.href = ED_BASE + '/files?dir=' + encodeURIComponent(<?php echo json_encode($currentDir); ?>);
        else toast('Save failed: ' + (d.error || 'unknown error'), 'err');
    })
    .catch(e => toast('Save failed: ' + e.message, 'err'));
}

/* ---- Key bindings ---- */
function editorKeydown(e) {
    /* Ctrl+S / Cmd+S = save */
    if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); editorSave(); return; }

    /* Tab = insert 4 spaces (not change focus) */
    if (e.key === 'Tab') {
        e.preventDefault();
        const ta    = document.getElementById('ed-content');
        const start = ta.selectionStart;
        const end   = ta.selectionEnd;
        ta.value    = ta.value.substring(0, start) + '    ' + ta.value.substring(end);
        ta.selectionStart = ta.selectionEnd = start + 4;
        editorChange();
    }
}

/* ---- Word wrap toggle ---- */
function toggleWrap() {
    const checked = document.getElementById('ed-wrap').checked;
    document.getElementById('ed-content').classList.toggle('wrap', checked);
}

/* ---- Warn on leaving with unsaved changes ---- */
window.addEventListener('beforeunload', e => {
    if (edDirty) { e.preventDefault(); e.returnValue = ''; }
});

/* ---- Cursor tracking ---- */
const ta = document.getElementById('ed-content');
ta.addEventListener('keyup',   updateCursor);
ta.addEventListener('mouseup', updateCursor);
ta.addEventListener('click',   updateCursor);

/* ---- Init ---- */
updateLines();
toggleWrap();
updateCursor();
</script>
