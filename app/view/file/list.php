<?php
/* Normalise current dir */
$currentDir = ltrim($currentDir ?? '.', '/\\');
if ($currentDir === '') $currentDir = '.';

/* Breadcrumb parts */
$crumbs = [];
if ($currentDir !== '.') {
    $parts = explode('/', str_replace('\\', '/', $currentDir));
    $built = '';
    foreach ($parts as $p) {
        $built = $built === '' ? $p : $built . '/' . $p;
        $crumbs[] = ['label' => $p, 'path' => $built];
    }
}

/* Parent dir */
$parentDir = $currentDir === '.' ? null : (dirname($currentDir) === '.' ? '.' : dirname($currentDir));

/* Label of the folder this login can see */
$rootLabel = trim((string) ($rootPath ?? ''));
if ($rootLabel === '') $rootLabel = 'root';
?>

<!DOCTYPE html><!-- file manager standalone shell — overrides normal layout -->
<?php
/* We ARE inside the normal layout (header+footer already included).
   Just output the content div contents. */
?>

<div id="fm-wrap">

<!-- ============================================================
     TOOLBAR
     ============================================================ -->
<div id="fm-toolbar">
    <button class="fm-btn" onclick="fmNewFolder()"     title="New folder">  &#128193; New folder</button>
    <button class="fm-btn" onclick="fmNewFile()"       title="New file">    &#128196; New file</button>
    <div class="fm-sep"></div>
    <button class="fm-btn" id="btn-copy"  onclick="fmCopy()"   title="Copy"   disabled>&#128203; Copy</button>
    <button class="fm-btn" id="btn-cut"   onclick="fmCut()"    title="Cut"    disabled>&#9986;   Cut</button>
    <button class="fm-btn" id="btn-paste" onclick="fmPaste()"  title="Paste"  disabled>&#128203; Paste</button>
    <div class="fm-sep"></div>
    <label class="fm-btn" title="Upload files">
        &#8593; Upload files
        <input type="file" id="upload-input" multiple style="display:none" onchange="fmUpload(this.files)">
    </label>
    <button class="fm-btn" id="btn-dl"     onclick="fmDownload()"  title="Download"  disabled>&#8595; Download</button>
    <div class="fm-sep"></div>
    <button class="fm-btn" id="btn-delete" onclick="fmDelete()"    title="Delete"    disabled>&#128465; Delete</button>
    <button class="fm-btn" id="btn-rename" onclick="fmRename()"    title="Rename"    disabled>&#9998; Rename</button>
    <button class="fm-btn" id="btn-edit"   onclick="fmEdit()"      title="Edit file" disabled>&#9997; Edit file</button>
    <div class="fm-sep"></div>
    <button class="fm-btn" id="btn-zip"    onclick="fmZip()"       title="Compress to zip" disabled>&#128230; Zip</button>
    <button class="fm-btn" id="btn-unzip"  onclick="fmUnzip()"     title="Extract zip" disabled>&#128230; Unzip</button>
    <div class="fm-sep"></div>
    <button class="fm-btn" id="btn-perms"  onclick="fmChmod()"     title="Change mode" disabled>&#128274; Change mode</button>
    <div class="fm-sep"></div>
    <button class="fm-btn" onclick="fmToggleSearch()" title="Find">&#128270; Find</button>
    <div style="margin-left:auto;">
        <input type="text" id="fm-search-box" placeholder="Search in current folder…"
               style="display:none;width:240px;padding:5px 10px;border:1px solid #ccc;border-radius:6px;font-size:13px;"
               onkeydown="if(event.key==='Enter') fmSearch()">
    </div>
</div>

<!-- Upload progress bar -->
<div id="fm-upload-bar" style="display:none;padding:4px 12px;background:#e8f4ff;border-bottom:1px solid #cce0f5;font-size:13px;">
    <span id="fm-upload-msg">Uploading…</span>
    <div style="height:4px;background:#d0e6f8;border-radius:3px;margin-top:4px;overflow:hidden;">
        <div id="fm-upload-fill" style="height:100%;width:0;background:var(--accent, #3b5648);transition:width .2s;"></div>
    </div>
</div>

<!-- ============================================================
     NAV BAR (breadcrumbs + reload + select all)
     ============================================================ -->
<div id="fm-nav">
    <button class="fm-nav-btn" id="btn-fm-tree" onclick="fmToggleTree()" title="Folders">&#9776; Folders</button>
    <button class="fm-nav-btn" onclick="fmGoDir('.')" title="Home">&#8962; Home</button>
    <?php if ($parentDir !== null): ?>
    <button class="fm-nav-btn" onclick="fmGoDir('<?php echo htmlspecialchars($parentDir); ?>')" title="Up">
        &#8593; Parent folder
    </button>
    <?php endif; ?>
    <button class="fm-nav-btn" onclick="fmReload()" title="Reload">&#8635; Reload</button>
    <div class="fm-sep"></div>
    <button class="fm-nav-btn" onclick="fmSelectAll()">&#9745; Select all</button>
    <button class="fm-nav-btn" onclick="fmSelectNone()">&#9744; Select none</button>
    <div class="fm-sep"></div>
    <!-- Breadcrumbs -->
    <div id="fm-crumbs">
        <a href="javascript:void(0)" onclick="fmGoDir('.')" class="fm-crumb">
            <span style="font-size:15px;">&#128193;</span> <?php echo htmlspecialchars($rootLabel); ?>
        </a>
        <?php foreach ($crumbs as $crumb): ?>
        <span class="fm-crumb-sep">›</span>
        <a href="javascript:void(0)"
           onclick="fmGoDir('<?php echo htmlspecialchars($crumb['path']); ?>')"
           class="fm-crumb"><?php echo htmlspecialchars($crumb['label']); ?></a>
        <?php endforeach; ?>
    </div>
</div>

<!-- ============================================================
     BODY: sidebar tree + file list
     ============================================================ -->
<div id="fm-body">

    <!-- Sidebar tree -->
    <div id="fm-tree">
        <div id="fm-tree-inner">
            <div class="fm-tree-node fm-tree-root <?php echo $currentDir === '.' ? 'fm-tree-active' : ''; ?>"
                 onclick="fmGoDir('.')">
                <span class="fm-tree-icon">&#128193;</span>
                <span class="fm-tree-label"><?php echo htmlspecialchars($rootLabel); ?></span>
            </div>
            <?php
            function renderTree(array $nodes, string $currentDir, int $depth = 0): void {
                foreach ($nodes as $n) {
                    $active = ($n['path'] === $currentDir || strpos($currentDir, $n['path'] . '/') === 0);
                    $pad    = 14 + $depth * 14;
                    echo '<div class="fm-tree-node' . ($active ? ' fm-tree-active' : '') . '"'
                       . ' style="padding-left:' . $pad . 'px"'
                       . ' onclick="fmGoDir(\'' . htmlspecialchars($n['path'], ENT_QUOTES) . '\')">'
                       . '<span class="fm-tree-icon">&#128193;</span>'
                       . '<span class="fm-tree-label">' . htmlspecialchars($n['name']) . '</span>'
                       . '</div>';
                    if (!empty($n['children']))
                        renderTree($n['children'], $currentDir, $depth + 1);
                }
            }
            renderTree($tree, $currentDir);
            ?>
        </div>
    </div>

    <!-- File list -->
    <div id="fm-files">
        <table id="fm-table">
            <thead>
                <tr>
                    <th style="width:32px;">
                        <input type="checkbox" id="chk-all" onchange="fmToggleAll(this)">
                    </th>
                    <th class="fm-sortable" data-col="name"     onclick="fmSort('name')">
                        Name <span class="fm-sort-arrow" id="sort-name">&#8597;</span>
                    </th>
                    <th class="fm-sortable" data-col="perms"    onclick="fmSort('perms_str')">
                        Mode <span class="fm-sort-arrow" id="sort-perms_str"></span>
                    </th>
                    <th class="fm-sortable" data-col="modified" onclick="fmSort('modified')">
                        Modified <span class="fm-sort-arrow" id="sort-modified"></span>
                    </th>
                    <th class="fm-sortable" data-col="size"     onclick="fmSort('size')">
                        Size <span class="fm-sort-arrow" id="sort-size"></span>
                    </th>
                    <th>Kind</th>
                </tr>
            </thead>
            <tbody id="fm-tbody">
                <?php foreach ($files as $f): ?>
                <?php
                $fPath   = htmlspecialchars($f['path'],  ENT_QUOTES);
                $fName   = htmlspecialchars($f['name'],  ENT_QUOTES);
                $isDir   = $f['type'] === 'dir';
                $sizeStr = $isDir ? '—'
                         : ($f['size'] > 1048576  ? number_format($f['size']/1048576,2).' MB'
                         : ($f['size'] > 1024     ? number_format($f['size']/1024,1).' KB'
                                                   : $f['size'].' B'));
                $modStr  = date('M d, Y g:i A', $f['modified']);
                $icon    = $isDir ? '&#128193;' : iconForExt($f['ext'] ?? '');
                ?>
                <tr class="fm-row" data-path="<?php echo $fPath; ?>"
                    data-name="<?php echo $fName; ?>"
                    data-type="<?php echo $f['type']; ?>"
                    data-size="<?php echo $f['size']; ?>"
                    data-modified="<?php echo $f['modified']; ?>"
                    data-perms="<?php echo htmlspecialchars($f['perms_str']); ?>"
                    ondblclick="fmRowDblClick(this)"
                    onclick="fmRowClick(event, this)">
                    <td onclick="event.stopPropagation()">
                        <input type="checkbox" class="fm-chk" onchange="fmCheckChange()"
                               value="<?php echo $fPath; ?>">
                    </td>
                    <td class="fm-name-cell">
                        <span class="fm-icon"><?php echo $icon; ?></span>
                        <span class="fm-filename"><?php echo htmlspecialchars($f['name']); ?></span>
                    </td>
                    <td class="fm-mono"><?php echo htmlspecialchars($f['perms_str']); ?></td>
                    <td class="fm-muted"><?php echo $modStr; ?></td>
                    <td><?php echo $sizeStr; ?></td>
                    <td class="fm-muted"><?php echo $isDir ? 'Folder' : strtoupper($f['ext'] ?: 'File'); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (empty($files)): ?>
        <div id="fm-empty">This folder is empty.</div>
        <?php endif; ?>

        <!-- Status bar -->
        <div id="fm-status">
            <span id="fm-status-text">
                <?php echo count($files); ?> item<?php echo count($files) !== 1 ? 's' : ''; ?>
            </span>
            <span id="fm-status-sel" style="display:none;margin-left:16px;"></span>
        </div>
    </div><!-- /fm-files -->
</div><!-- /fm-body -->

</div><!-- /fm-wrap -->

<!-- ============================================================
     Context menu
     ============================================================ -->
<div id="fm-ctx" style="display:none;">
    <div class="fm-ctx-item" onclick="fmCtxOpen()">  &#128065; Open</div>
    <div class="fm-ctx-item" onclick="fmEdit()">      &#9997; Edit</div>
    <div class="fm-ctx-item" onclick="fmRename()">    &#9998; Rename</div>
    <div class="fm-ctx-sep"></div>
    <div class="fm-ctx-item" onclick="fmCopy()">      &#128203; Copy</div>
    <div class="fm-ctx-item" onclick="fmCut()">       &#9986; Cut</div>
    <div class="fm-ctx-item" onclick="fmPaste()">     &#128203; Paste</div>
    <div class="fm-ctx-sep"></div>
    <div class="fm-ctx-item" onclick="fmDownload()">  &#8595; Download</div>
    <div class="fm-ctx-item" id="ctx-zip" onclick="fmZip()">    &#128230; Zip</div>
    <div class="fm-ctx-item" id="ctx-unzip" onclick="fmUnzip()"> &#128230; Unzip</div>
    <div class="fm-ctx-item" onclick="fmChmod()">     &#128274; Change mode</div>
    <div class="fm-ctx-sep"></div>
    <div class="fm-ctx-item fm-ctx-danger" onclick="fmDelete()">&#128465; Delete</div>
</div>

<?php
function iconForExt(string $ext): string {
    return match($ext) {
        'php','js','ts','jsx','tsx','css','html','htm','xml','json','yaml','yml',
        'sql','sh','bat','py','rb','go','rs','c','cpp','h','java','kt' => '&#128196;',
        'jpg','jpeg','png','gif','webp','svg','ico','bmp'              => '&#128444;',
        'mp4','mov','avi','mkv','webm'                                 => '&#127916;',
        'mp3','wav','ogg','flac'                                       => '&#127925;',
        'zip','gz','tar','bz2','7z','rar'                              => '&#128230;',
        'pdf'                                                          => '&#128209;',
        'doc','docx','xls','xlsx','ppt','pptx','odt','ods'            => '&#128209;',
        'txt','log','md','csv'                                         => '&#128203;',
        default                                                        => '&#128196;',
    };
}
?>

<!-- ============================================================
     CSS
     ============================================================ -->
<style>
/* Page frame: cream gap around a rounded file manager card */
.content { padding: 16px 20px !important; background: var(--content-bg); }

#fm-wrap {
    display: flex;
    flex-direction: column;
    gap: 12px;
    height: calc(100vh - 86px);
    font-size: 13px;
    font-family: inherit;
}
#fm-wrap input[type="checkbox"] { accent-color: var(--accent); }
#fm-upload-bar { background: #f1f3e8 !important; border-bottom: 1px solid var(--border) !important; color: #33463c; }
#fm-upload-bar > div { background: #e3e6da !important; }
#fm-upload-fill { background: var(--accent) !important; }
#fm-search-box { border-color: var(--border) !important; border-radius: 999px !important; padding: 6px 12px !important; }

/* Toolbar */
#fm-toolbar {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 8px 12px;
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 14px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
    flex-wrap: wrap;
}
.fm-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 11px;
    background: none;
    border: 1px solid transparent;
    border-radius: 8px;
    cursor: pointer;
    font-size: 12.5px;
    font-weight: 500;
    color: #33463c;
    white-space: nowrap;
    transition: background .12s, border-color .12s, color .12s;
}
.fm-btn:hover:not([disabled]) { background: #f1f3e8; border-color: var(--gold, #e3b04b); color: var(--accent-dark); }
.fm-btn[disabled] { opacity: .4; cursor: not-allowed; }
.fm-sep { width: 1px; height: 20px; background: var(--border); margin: 0 4px; }

/* Nav bar */
#fm-nav {
    display: flex;
    align-items: center;
    gap: 4px;
    padding: 8px 12px;
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 14px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
    flex-wrap: wrap;
}
.fm-nav-btn {
    background: none;
    border: 1px solid transparent;
    border-radius: 8px;
    padding: 5px 10px;
    cursor: pointer;
    font-size: 12.5px;
    font-weight: 500;
    color: #33463c;
}
.fm-nav-btn:hover { background: #f1f3e8; border-color: var(--gold, #e3b04b); color: var(--accent-dark); }
#fm-crumbs { display: flex; align-items: center; gap: 4px; margin-left: 6px; }
.fm-crumb { color: var(--accent-dark); font-weight: 600; text-decoration: none; font-size: 13px; }
.fm-crumb:hover { color: #b8862c; text-decoration: underline; }
.fm-crumb-sep { color: #a7b0a4; }

/* Body */
#fm-body {
    display: flex;
    gap: 12px;
    flex: 1;
    min-height: 0;
    overflow: hidden;
}

/* Folder tree card */
#fm-tree {
    width: 230px;
    min-width: 170px;
    overflow-y: auto;
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 14px;
    padding: 6px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
    flex-shrink: 0;
}
#fm-tree-inner { padding: 2px 0; }
.fm-tree-node {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 7px 10px;
    cursor: pointer;
    border-radius: 999px;
    font-size: 13px;
    color: #33463c;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.fm-tree-node:hover   { background: #f1f3e8; }
.fm-tree-active       { background: var(--sidebar-bg); color: #fff; font-weight: 600; }
.fm-tree-active:hover { background: var(--sidebar-bg); }
.fm-tree-root         { font-weight: 600; padding-left: 10px; }
.fm-tree-icon         { font-size: 14px; flex-shrink: 0; }
.fm-tree-label        { overflow: hidden; text-overflow: ellipsis; }

/* File list card */
#fm-files {
    flex: 1;
    min-width: 0;
    overflow: auto;
    display: flex;
    flex-direction: column;
    position: relative;
    background: var(--card-bg);
    border: 1px solid var(--border);
    border-radius: 14px;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.04);
}

#fm-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
#fm-table thead th {
    position: sticky;
    top: 0;
    background: #f5f6ee;
    border-bottom: 1px solid var(--border);
    padding: 10px 12px;
    text-align: left;
    font-size: 12px;
    font-weight: 600;
    color: var(--muted);
    text-transform: uppercase;
    white-space: nowrap;
    user-select: none;
    z-index: 2;
}
.fm-sortable { cursor: pointer; }
.fm-sortable:hover { background: #ecefe2; }
.fm-sort-arrow { font-size: 10px; color: #a7b0a4; }

#fm-table td {
    padding: 9px 12px;
    border-bottom: 1px solid #eef0e6;
    vertical-align: middle;
    white-space: nowrap;
}
.fm-row { cursor: pointer; }
.fm-row:hover td { background: #f6f7ee; }
.fm-row.fm-selected td { background: #f7edd6; }

.fm-name-cell {
    display: flex;
    align-items: center;
    gap: 8px;
    min-width: 180px;
    max-width: 360px;
    overflow: hidden;
}
.fm-icon { font-size: 16px; flex-shrink: 0; }
.fm-filename { overflow: hidden; text-overflow: ellipsis; }
.fm-mono  { font-family: Consolas, monospace; color: #566158; font-size: 12px; }
.fm-muted { color: var(--muted); }

#fm-empty {
    text-align: center;
    color: var(--muted);
    padding: 60px 20px;
    font-size: 15px;
}

#fm-status {
    position: sticky;
    bottom: 0;
    background: #fafbf5;
    border-top: 1px solid var(--border);
    padding: 7px 14px;
    font-size: 12px;
    color: var(--muted);
    margin-top: auto;
}

/* Context menu */
#fm-ctx {
    position: fixed;
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(0,0,0,.15);
    min-width: 160px;
    z-index: 500;
    padding: 5px 0;
}
.fm-ctx-item {
    padding: 8px 16px;
    cursor: pointer;
    font-size: 13px;
    color: #33463c;
    display: flex;
    align-items: center;
    gap: 8px;
}
.fm-ctx-item:hover { background: #f1f3e8; }
.fm-ctx-danger { color: var(--danger); }
.fm-ctx-sep { height: 1px; background: var(--border); margin: 3px 0; }

/* Inline rename input */
.fm-rename-input {
    border: 1px solid var(--accent);
    border-radius: 8px;
    padding: 3px 8px;
    font-size: 13px;
    width: 200px;
    outline: none;
}

/* Drag-over highlight */
#fm-files.fm-dragover { background: #f1f3e8; outline: 3px dashed var(--gold); outline-offset: -3px; }

/* Mobile: collapse the folder tree into a toggleable drawer */
#btn-fm-tree { display: none; }
@media (max-width: 860px) {
    #btn-fm-tree { display: inline-flex; }
    #fm-body { position: relative; }
    #fm-tree {
        position: absolute;
        left: 0;
        top: 0;
        bottom: 0;
        z-index: 40;
        display: none;
        width: 240px;
        min-width: 240px;
        box-shadow: 4px 0 14px rgba(0, 0, 0, .15);
    }
    #fm-tree.fm-tree-open { display: block; }
    #fm-toolbar { padding: 5px 6px; gap: 1px; }
    #fm-search-box { width: 170px !important; }
    #fm-table { min-width: 620px; }
}
@media (max-width: 480px) {
    #fm-nav .fm-nav-btn { padding: 4px 6px; }
    #fm-nav { gap: 2px; padding: 4px 6px; }
    #fm-crumbs .fm-crumb { max-width: 92px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
}
</style>

<!-- ============================================================
     JavaScript
     ============================================================ -->
<script>
const FM_BASE  = document.body.dataset.base || '';
const FM_API   = FM_BASE + '/api/files';
const CSRF_HDR = { 'X-CSRF': (document.querySelector('meta[name="csrf"]') || {}).content || '' };

let fmCurrentDir = <?php echo json_encode($currentDir); ?>;
let fmSortCol    = 'name';
let fmSortAsc    = true;

/* Clipboard is kept in sessionStorage so Copy/Cut + Paste works after opening another folder */
const FM_CLIP_KEY = 'fmClipboard';
function fmClipboardLoad() {
    try {
        const c = JSON.parse(sessionStorage.getItem(FM_CLIP_KEY) || 'null');
        if (c && Array.isArray(c.paths)) return { op: c.op || null, paths: c.paths };
    } catch (e) {}
    return { op: null, paths: [] };
}
let fmClipboard = fmClipboardLoad();  /* op: 'copy'|'cut' */
function fmClipboardSave()  { try { sessionStorage.setItem(FM_CLIP_KEY, JSON.stringify(fmClipboard)); } catch (e) {} }
function fmClipboardClear() { fmClipboard = { op: null, paths: [] }; try { sessionStorage.removeItem(FM_CLIP_KEY); } catch (e) {} }

/* ---- Navigation ---- */
function fmGoDir(dir) {
    window.location.href = FM_BASE + '/files?dir=' + encodeURIComponent(dir);
}
function fmReload() { window.location.reload(); }

/* Mobile: toggle folder tree drawer */
function fmToggleTree() {
    const t = document.getElementById('fm-tree');
    if (t) t.classList.toggle('fm-tree-open');
}

/* ---- Selection ---- */
function fmSelectedPaths() {
    return [...document.querySelectorAll('.fm-chk:checked')].map(c => c.value);
}
function fmSelectedRows() {
    return [...document.querySelectorAll('.fm-row.fm-selected')];
}
function fmCheckChange() {
    /* sync row highlight with checkbox */
    document.querySelectorAll('.fm-chk').forEach(c => {
        c.closest('tr').classList.toggle('fm-selected', c.checked);
    });
    updateToolbar();
    updateStatus();
}
function fmToggleAll(master) {
    document.querySelectorAll('.fm-chk').forEach(c => {
        c.checked = master.checked;
        c.closest('tr').classList.toggle('fm-selected', master.checked);
    });
    updateToolbar();
    updateStatus();
}
function fmSelectAll()  { document.getElementById('chk-all').checked = true;  fmToggleAll(document.getElementById('chk-all')); }
function fmSelectNone() { document.getElementById('chk-all').checked = false; fmToggleAll(document.getElementById('chk-all')); }

function fmRowClick(e, row) {
    if (e.target.type === 'checkbox') return;
    if (e.shiftKey || e.ctrlKey || e.metaKey) {
        row.classList.toggle('fm-selected');
        const chk = row.querySelector('.fm-chk');
        if (chk) chk.checked = row.classList.contains('fm-selected');
    } else {
        document.querySelectorAll('.fm-row.fm-selected').forEach(r => {
            r.classList.remove('fm-selected');
            const c = r.querySelector('.fm-chk'); if (c) c.checked = false;
        });
        row.classList.add('fm-selected');
        const chk = row.querySelector('.fm-chk'); if (chk) chk.checked = true;
    }
    updateToolbar(); updateStatus();
}

function fmRowDblClick(row) {
    if (row.dataset.type === 'dir') {
        fmGoDir(row.dataset.path);
    } else {
        fmOpenInEditor(row.dataset.path);
    }
}

function updateToolbar() {
    const sel  = fmSelectedPaths();
    const one  = sel.length === 1;
    const any  = sel.length > 0;
    const selRow = document.querySelector('.fm-row.fm-selected');
    const isFile = one && selRow?.dataset.type === 'file';
    const isZip  = isFile && /\.zip$/i.test(selRow.dataset.name || '');
    setBtn('btn-copy',   any);
    setBtn('btn-cut',    any);
    setBtn('btn-delete', any);
    setBtn('btn-rename', one);
    setBtn('btn-dl',     one && isFile);
    setBtn('btn-edit',   one && isFile);
    setBtn('btn-zip',    any);
    setBtn('btn-unzip',  isZip);
    setBtn('btn-perms',  any);
    setBtn('btn-paste',  fmClipboard.paths.length > 0);
}
function setBtn(id, enabled) {
    const el = document.getElementById(id);
    if (el) el.disabled = !enabled;
}
function updateStatus() {
    const sel = fmSelectedPaths();
    const selEl = document.getElementById('fm-status-sel');
    if (sel.length > 0) {
        selEl.style.display = 'inline';
        selEl.textContent   = sel.length + ' selected';
    } else {
        selEl.style.display = 'none';
    }
}

/* ---- New folder ---- */
function fmNewFolder() {
    openModal({
        title: '&#128193; New Folder',
        fields: [{ id: 'fm-dir-name', label: 'Folder Name', type: 'text', placeholder: 'my-folder' }],
        submit: 'Create Folder',
        onSave: () => {
            const name = document.getElementById('fm-dir-name').value.trim();
            if (!name) throw new Error('Folder name is required.');
            /* Build clean path: currentDir/name, strip leading dot-slash */
            const dir  = fmCurrentDir === '.' ? '' : fmCurrentDir.replace(/^\.\//, '');
            const path = dir ? dir + '/' + name : name;
            return fmApi('mkdir', { path });
        }
    });
}

/* ---- New file ---- */
async function fmNewFile() {
    openModal({
        title: '&#128196; New File',
        fields: [{ id: 'fm-file-name', label: 'File Name', type: 'text', placeholder: 'index.php' }],
        submit: 'Create File',
        onSave: () => {
            const name = document.getElementById('fm-file-name').value.trim();
            if (!name) throw new Error('File name is required.');
            const dir  = fmCurrentDir === '.' ? '' : fmCurrentDir.replace(/^\.\//, '');
            const path = dir ? dir + '/' + name : name;
            return fmApi('touch', { path });
        }
    });
}

/* ---- Rename ---- */
async function fmRename() {
    const paths = fmSelectedPaths();
    if (paths.length !== 1) return;
    const row    = document.querySelector('.fm-row.fm-selected');
    const oldName = row.dataset.name;
    const nameCell = row.querySelector('.fm-name-cell');
    const origHtml = nameCell.innerHTML;

    /* inline rename */
    nameCell.innerHTML = '';
    const inp = document.createElement('input');
    inp.className = 'fm-rename-input';
    inp.value     = oldName;
    nameCell.appendChild(inp);
    inp.focus(); inp.select();

    async function commit() {
        const newName = inp.value.trim();
        if (!newName || newName === oldName) { nameCell.innerHTML = origHtml; return; }
        fmApi('rename', { path: paths[0], name: newName })
            .then(() => fmReload())
            .catch(e => { toast(e.message, 'err'); nameCell.innerHTML = origHtml; });
    }
    inp.addEventListener('keydown', e => {
        if (e.key === 'Enter')  commit();
        if (e.key === 'Escape') nameCell.innerHTML = origHtml;
    });
    inp.addEventListener('blur', commit);
}

/* ---- Copy / Cut / Paste ---- */
async function fmCopy() {
    const paths = fmSelectedPaths();
    if (!paths.length) return;
    fmClipboard = { op: 'copy', paths };
    fmClipboardSave();
    toast('Copied ' + paths.length + ' item(s). Open the target folder and click Paste.');
    setBtn('btn-paste', true);
}
async function fmCut() {
    const paths = fmSelectedPaths();
    if (!paths.length) return;
    fmClipboard = { op: 'cut', paths };
    fmClipboardSave();
    toast('Cut ' + paths.length + ' item(s). Open the target folder and click Paste.');
    setBtn('btn-paste', true);
}
async function fmPaste() {
    if (!fmClipboard.paths.length) {
        toast('Nothing to paste. Select files and click Copy or Cut first.', 'warn');
        return;
    }
    const op       = fmClipboard.op === 'cut' ? 'cut' : 'copy';
    const endpoint = op === 'cut' ? 'move' : 'copy';
    fmApi(endpoint, { paths: fmClipboard.paths, dest: fmCurrentDir })
        .then(() => {
            if (op === 'cut') fmClipboardClear();
            toast(op === 'cut' ? 'Moved successfully' : 'Pasted successfully');
            fmReload();
        })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Delete ---- */
async function fmDelete() {
    const paths = fmSelectedPaths();
    if (!paths.length) return;
    const names = paths.map(p => p.split('/').pop()).join(', ');
    if (!(await confirmDialog('Delete ' + paths.length + ' item(s)?\n' + names + '\n\nThis cannot be undone.'))) return;
    fmApi('delete', { paths })
        .then(() => { toast('Deleted ' + paths.length + ' item(s)'); fmReload(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Download ---- */
function fmDownload() {
    const paths = fmSelectedPaths();
    if (paths.length === 1)
        window.location.href = FM_BASE + '/files/download?file=' + encodeURIComponent(paths[0]);
}

/* ---- Zip / Unzip ---- */
function fmZip() {
    const paths = fmSelectedPaths();
    if (!paths.length) { toast('Select files or folders first', 'warn'); return; }
    const firstName = paths[0].split('/').pop();
    const base      = paths.length === 1
        ? firstName.replace(/\.zip$/i, '')
        : (fmCurrentDir.split('/').filter(Boolean).pop() || 'archive');
    const defaultName = (base || 'archive') + '.zip';
    openModal({
        title: '&#128230; Compress to Zip',
        fields: [{
            id: 'fm-zip-name', label: 'Zip file name', type: 'text', value: defaultName,
            placeholder: 'archive.zip',
            hint: paths.length > 1
                ? 'All selected items go into one zip file in this folder.'
                : 'The zip file is created in this folder.'
        }],
        submit: 'Zip',
        onSave: async () => {
            const name = document.getElementById('fm-zip-name').value.trim();
            if (!name) throw new Error('Zip file name is required.');
            await fmApi('zip', { paths, name, dir: fmCurrentDir });
            toast('Zip file created');
            closeModal();
            setTimeout(() => fmReload(), 350);
            return 'close';
        }
    });
}

function fmUnzip() {
    const paths = fmSelectedPaths();
    if (paths.length !== 1) { toast('Select one zip file to unzip', 'warn'); return; }
    const name = paths[0].split('/').pop();
    if (!/\.zip$/i.test(name)) { toast('Select a .zip file to unzip', 'warn'); return; }
    openModal({
        title: '&#128230; Unzip ' + name,
        fields: [{
            id: 'fm-unzip-folder', label: 'Extract to folder', type: 'text', value: '',
            placeholder: 'Leave empty for this folder',
            hint: 'Leave empty to extract into the current folder. Or type a new folder name, e.g. ' + name.replace(/\.zip$/i, '') + '.'
        }],
        submit: 'Unzip',
        onSave: async () => {
            const folder = document.getElementById('fm-unzip-folder').value.trim();
            await fmApi('unzip', { path: paths[0], dir: fmCurrentDir, folder });
            toast('Zip file extracted');
            closeModal();
            setTimeout(() => fmReload(), 350);
            return 'close';
        }
    });
    /* He can leave the folder empty to extract into the current folder */
    const folderInput = document.getElementById('fm-unzip-folder');
    if (folderInput) folderInput.removeAttribute('required');
}

/* ---- Edit ---- */
function fmEdit() {
    const paths = fmSelectedPaths();
    if (paths.length === 1)
        fmOpenInEditor(paths[0]);
}
function fmCtxOpen() {
    const row = document.querySelector('.fm-row.fm-selected');
    if (!row) return;
    if (row.dataset.type === 'dir') fmGoDir(row.dataset.path);
    else fmOpenInEditor(row.dataset.path);
}
function fmOpenInEditor(path) {
    window.location.href = FM_BASE + '/files/view?file=' + encodeURIComponent(path);
}

/* ---- chmod ---- */
function fmChmod() {
    const paths = fmSelectedPaths();
    if (!paths.length) return;
    openModal({
        title: '&#128274; Change Mode',
        fields: [
            { id: 'chmod-mode', label: 'Permissions (octal, e.g. 0755)', type: 'text', value: '0644' }
        ],
        submit: 'Apply',
        onSave: () => fmApi('chmod', { paths, mode: document.getElementById('chmod-mode').value.trim() })
    });
}

/* ---- Upload (file input) ---- */
function fmSize(bytes) {
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
    if (bytes >= 1024)    return Math.round(bytes / 1024) + ' KB';
    return bytes + ' B';
}

function fmUpload(fileList) {
    if (!fileList || !fileList.length) return;
    const input   = document.getElementById('upload-input');
    const bar     = document.getElementById('fm-upload-bar');
    const msg     = document.getElementById('fm-upload-msg');
    const fill    = document.getElementById('fm-upload-fill');
    const files   = [...fileList];
    const total   = files.length;
    const PARALLEL = 3;                 /* one slow connection per file, so run 3 at once */
    const bytes    = files.map(f => f.size);
    const loaded   = new Array(total).fill(0);
    let index = 0, done = 0, failed = 0, finished = 0, lastError = '';
    bar.style.display = 'block';

    /* Reset the input so the same file can be picked again */
    if (input) setTimeout(() => { input.value = ''; }, 0);

    function totalSize() { return bytes.reduce((a, b) => a + b, 0); }
    function redraw() {
        const sent = loaded.reduce((a, b) => a + b, 0);
        const sz   = totalSize();
        if (!sz) return;
        const pct  = Math.round(sent / sz * 100);
        fill.style.width = pct + '%';
        msg.textContent = 'Uploading ' + total + ' file' + (total > 1 ? 's' : '') +
                          ': ' + pct + '% (' + fmSize(sent) + ' / ' + fmSize(sz) + ')';
    }

    function finish() {
        fill.style.width = '100%';
        msg.textContent = done + ' uploaded' + (failed ? ', ' + failed + ' failed' + (lastError ? ' (' + lastError + ')' : '') : '') + '.';
        setTimeout(() => { bar.style.display = 'none'; fmReload(); }, 1500);
    }

    function sendOne(i) {
        const file = files[i];
        const fd = new FormData();
        fd.append('file', file);
        fd.append('directory', fmCurrentDir);

        /* XHR (not fetch) so upload progress is visible */
        const xhr = new XMLHttpRequest();
        xhr.open('POST', FM_BASE + '/files/upload');
        if (CSRF_HDR['X-CSRF']) xhr.setRequestHeader('X-CSRF', CSRF_HDR['X-CSRF']);
        xhr.upload.onprogress = function (e) {
            if (!e.lengthComputable) return;
            loaded[i] = e.loaded;
            if (total > 1) redraw();
            else {
                const pct = Math.round(e.loaded / e.total * 100);
                fill.style.width = pct + '%';
                msg.textContent = 'Uploading: ' + file.name + ' — ' + pct +
                                  '% (' + fmSize(e.loaded) + ' / ' + fmSize(e.total) + ')';
            }
        };
        function next() {
            finished++;
            if (finished === total) { finish(); return; }
            if (index < total) { sendOne(index++); }
            redraw();
        }
        xhr.onload = function () {
            let d = {};
            try { d = JSON.parse(xhr.responseText); } catch (err) { d = {}; }
            if (xhr.status >= 200 && xhr.status < 300 && d.success) { done++; loaded[i] = bytes[i]; }
            else { failed++; lastError = d.error || ('HTTP ' + xhr.status); }
            next();
        };
        xhr.onerror = function () {
            failed++;
            lastError = 'Network error';
            next();
        };
        xhr.send(fd);
    }

    redraw();
    while (index < Math.min(PARALLEL, total)) sendOne(index++);
}

/* ---- Drag-and-drop upload ---- */
const filesPane = document.getElementById('fm-files');
filesPane.addEventListener('dragover', e => { e.preventDefault(); filesPane.classList.add('fm-dragover'); });
filesPane.addEventListener('dragleave', ()  => filesPane.classList.remove('fm-dragover'));
filesPane.addEventListener('drop', e => {
    e.preventDefault();
    filesPane.classList.remove('fm-dragover');
    fmUpload(e.dataTransfer.files);
});

/* ---- Search ---- */
function fmToggleSearch() {
    const box = document.getElementById('fm-search-box');
    if (box.style.display === 'none') { box.style.display = 'inline-block'; box.focus(); }
    else { box.style.display = 'none'; fmReload(); }
}
function fmSearch() {
    const q = document.getElementById('fm-search-box').value.trim();
    if (!q) return;
    fetch(FM_API + '/search?q=' + encodeURIComponent(q) + '&dir=' + encodeURIComponent(fmCurrentDir))
        .then(r => r.json())
        .then(d => {
            if (!d.success) { toast(d.error, 'err'); return; }
            renderFileRows(d.results);
            document.getElementById('fm-status-text').textContent = d.count + ' result(s) for "' + q + '"';
        })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Sort ---- */
function fmSort(col) {
    if (fmSortCol === col) fmSortAsc = !fmSortAsc;
    else { fmSortCol = col; fmSortAsc = true; }
    document.querySelectorAll('.fm-sort-arrow').forEach(a => a.textContent = '');
    const arrow = document.getElementById('sort-' + col);
    if (arrow) arrow.textContent = fmSortAsc ? ' ▲' : ' ▼';

    const tbody = document.getElementById('fm-tbody');
    const rows  = [...tbody.querySelectorAll('.fm-row')];
    rows.sort((a, b) => {
        let va = a.dataset[col] ?? a.dataset.name;
        let vb = b.dataset[col] ?? b.dataset.name;
        const aDir = a.dataset.type === 'dir', bDir = b.dataset.type === 'dir';
        if (aDir !== bDir) return aDir ? -1 : 1;
        if (col === 'size' || col === 'modified') {
            va = parseFloat(va); vb = parseFloat(vb);
        }
        const cmp = va < vb ? -1 : va > vb ? 1 : 0;
        return fmSortAsc ? cmp : -cmp;
    });
    rows.forEach(r => tbody.appendChild(r));
}

/* ---- Context menu ---- */
document.getElementById('fm-tbody').addEventListener('contextmenu', e => {
    const row = e.target.closest('.fm-row');
    if (!row) return;
    e.preventDefault();
    if (!row.classList.contains('fm-selected')) {
        fmSelectNone();
        row.classList.add('fm-selected');
        const chk = row.querySelector('.fm-chk'); if (chk) chk.checked = true;
        updateToolbar();
    }
    const ctx = document.getElementById('fm-ctx');
    /* Zip is shown for any selection; Unzip only for one .zip file */
    const selRows = fmSelectedRows();
    const zipItem = document.getElementById('ctx-zip');
    if (zipItem) zipItem.style.display = selRows.length ? '' : 'none';
    const unzipItem = document.getElementById('ctx-unzip');
    const oneZip = selRows.length === 1 && selRows[0].dataset.type === 'file'
        && /\.zip$/i.test(selRows[0].dataset.name || '');
    if (unzipItem) unzipItem.style.display = oneZip ? '' : 'none';
    ctx.style.display = 'block';
    ctx.style.left    = Math.min(e.clientX, window.innerWidth  - 180) + 'px';
    ctx.style.top     = Math.min(e.clientY, window.innerHeight - 300) + 'px';
});
document.addEventListener('click',       () => document.getElementById('fm-ctx').style.display = 'none');
document.addEventListener('contextmenu', e => { if (!e.target.closest('#fm-tbody')) document.getElementById('fm-ctx').style.display = 'none'; });

/* ---- Render rows from JSON (search results) ---- */
function renderFileRows(files) {
    const tbody = document.getElementById('fm-tbody');
    tbody.innerHTML = files.map(f => {
        const isDir   = f.type === 'dir';
        const sizeStr = isDir ? '—'
            : (f.size > 1048576 ? (f.size/1048576).toFixed(2)+' MB'
            : (f.size > 1024    ? (f.size/1024).toFixed(1)+' KB'
                                : f.size+' B'));
        const modStr  = new Date(f.modified * 1000).toLocaleString();
        const icon    = isDir ? '&#128193;' : '&#128196;';
        return `<tr class="fm-row" data-path="${esc(f.path)}" data-name="${esc(f.name)}"
                    data-type="${f.type}" data-size="${f.size}" data-modified="${f.modified}"
                    data-perms="${esc(f.perms_str)}"
                    ondblclick="fmRowDblClick(this)" onclick="fmRowClick(event,this)">
            <td onclick="event.stopPropagation()"><input type="checkbox" class="fm-chk" onchange="fmCheckChange()" value="${esc(f.path)}"></td>
            <td class="fm-name-cell"><span class="fm-icon">${icon}</span><span class="fm-filename">${esc(f.name)}</span></td>
            <td class="fm-mono">${esc(f.perms_str)}</td>
            <td class="fm-muted">${modStr}</td>
            <td>${sizeStr}</td>
            <td class="fm-muted">${isDir ? 'Folder' : (f.ext||'File').toUpperCase()}</td>
        </tr>`;
    }).join('');
}
function esc(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

/* ---- Generic API call ---- */
function fmApi(endpoint, data) {
    return fetch(FM_API + '/' + endpoint, {
        method:  'POST',
        headers: { 'Content-Type': 'application/json', ...CSRF_HDR },
        body:    JSON.stringify(data)
    }).then(async r => {
        const j = await r.json().catch(() => ({}));
        if (!r.ok) throw new Error(j.error || 'Request failed');
        return j;
    });
}

/* initial toolbar state */
updateToolbar();
</script>
