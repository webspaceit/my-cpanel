<div class="page-head">
    <h1>&#128220; Logs &amp; Metrics</h1>
</div>

<!-- Access log stats (when available) -->
<?php if ($stats): ?>
<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent, #3b5648);">&#128200;</div>
        <div><div class="stat-value"><?php echo number_format($stats['requests_today']); ?></div><div class="stat-label">Requests Today</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#4f8a5f;">&#10004;</div>
        <div><div class="stat-value"><?php echo (int)($stats['status'][200] ?? 0); ?></div><div class="stat-label">HTTP 200</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#a2484f;">&#9888;</div>
        <div><div class="stat-value"><?php echo (int)(($stats['status'][404] ?? 0) + ($stats['status'][500] ?? 0)); ?></div><div class="stat-label">4xx / 5xx Errors</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--gold-dark, #b8862f);">&#9881;</div>
        <div><div class="stat-value"><?php echo htmlspecialchars(key($stats['methods']) ?: '—'); ?></div><div class="stat-label">Top Method</div></div>
    </div>
</div>

<?php if ($stats['top_paths']): ?>
<div class="panel" style="margin-bottom:24px;">
    <div class="panel-head">&#128200; Today&rsquo;s Top Paths &mdash; <?php echo htmlspecialchars($stats['day']); ?></div>
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead><tr><th>Path</th><th style="text-align:right;">Requests</th></tr></thead>
            <tbody>
                <?php foreach ($stats['top_paths'] as $path => $count): ?>
                <tr>
                    <td style="font-size:13px;word-break:break-all;"><?php echo htmlspecialchars($path); ?></td>
                    <td style="text-align:right;"><?php echo (int)$count; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>

<!-- Log sources overview -->
<div class="grid" style="margin-bottom:24px;">
    <?php foreach ($sources as $s): ?>
    <div class="stat-card" style="cursor:pointer;" onclick="selectSource('<?php echo htmlspecialchars($s['key']); ?>')">
        <div class="stat-icon" style="background:<?php echo $s['exists'] ? '#4f8a5f' : '#aaa'; ?>;">
            <?php echo $s['exists'] ? '&#128220;' : '&#10060;'; ?>
        </div>
        <div>
            <div class="stat-value" style="font-size:15px;"><?php echo htmlspecialchars($s['label']); ?></div>
            <div class="stat-label">
                <?php if ($s['exists']): ?>
                    <?php echo number_format($s['size'] / 1024, 1); ?> KB &middot; <?php echo htmlspecialchars($s['mtime']); ?>
                <?php else: ?>
                    Not found
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Log viewer -->
<div class="panel">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <span>&#128270; Log Viewer</span>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <select id="log-select" style="width:auto;" onchange="loadLog()">
                <?php foreach ($sources as $s): ?>
                <option value="<?php echo htmlspecialchars($s['key']); ?>" <?php echo !$s['exists'] ? 'disabled' : ''; ?>>
                    <?php echo htmlspecialchars($s['label']); ?>
                    <?php echo !$s['exists'] ? ' (not found)' : ''; ?>
                </option>
                <?php endforeach; ?>
            </select>
            <input type="text" id="log-q" placeholder="Filter lines…"
                   style="width:200px;"
                   onkeydown="if(event.key==='Enter') loadLog()">
            <button class="btn btn-secondary btn-sm" onclick="loadLog()">&#128269; Load</button>
            <button class="btn btn-secondary btn-sm" onclick="loadLog(true)">&#128229; Export</button>
        </div>
    </div>
    <div class="panel-body" style="padding:10px 18px 6px;">
        <div id="log-meta" style="font-size:12px;color:var(--muted);margin-bottom:8px;"><?php echo $initial ? htmlspecialchars($initial['file'] . '  |  ' . $initial['size_h'] . '  |  modified ' . $initial['mtime'] . '  |  ' . count($initial['lines']) . ' line(s) shown', ENT_QUOTES, 'UTF-8') : ''; ?></div>
    </div>
    <pre id="log-view" data-auto="<?php echo $initial ? '0' : '1'; ?>"
         style="margin:0;padding:16px 18px 20px;font-size:12.5px;background:#0b1511;color:#e8eaed;
                border-radius:0 0 10px 10px;white-space:pre-wrap;word-break:break-all;
                max-height:520px;overflow-y:auto;min-height:80px;"><?php echo $initial ? htmlspecialchars(implode("\n", $initial['lines']), ENT_QUOTES, 'UTF-8') : 'Select a log source above to load entries.'; ?></pre>
</div>

<script>
const MAX_LINES = 500;

function selectSource(key) {
    const sel = document.getElementById('log-select');
    sel.value = key;
    loadLog();
}

function loadLog(exportRaw) {
    const key   = document.getElementById('log-select').value;
    const q     = document.getElementById('log-q').value.trim();
    const url   = window.BASE_URL + '/logs/view?log=' + encodeURIComponent(key)
                + '&lines=' + MAX_LINES + '&q=' + encodeURIComponent(q) + '&v=' + Date.now();

    const view  = document.getElementById('log-view');
    const meta  = document.getElementById('log-meta');
    view.textContent = 'Loading…';

    fetch(url)
        .then(r => r.json())
        .then(d => {
            if (!d.success) { toast(d.error, 'err'); view.textContent = 'Error: ' + d.error; return; }

            meta.textContent = (d.file || '') + '  |  ' + d.size_h
                + '  |  modified ' + d.mtime
                + (d.filter ? '  |  filter: "' + d.filter + '"' : '')
                + '  |  ' + d.lines.length + ' line(s) shown';

            if (exportRaw) {
                const blob = new Blob([d.lines.join('\n')], { type: 'text/plain' });
                const a    = document.createElement('a');
                a.href     = URL.createObjectURL(blob);
                a.download = key + '.log';
                a.click();
                URL.revokeObjectURL(a.href);
                view.textContent = d.lines.length ? d.lines.join('\n') : '(empty)';
                return;
            }
            view.textContent = d.lines.length ? d.lines.join('\n') : '(no matching lines)';
            view.scrollTop   = view.scrollHeight;
        })
        .catch(err => { toast(err.message, 'err'); view.textContent = 'Request failed.'; });
}

/* Auto-load first available source only if content was not rendered server-side */
document.addEventListener('DOMContentLoaded', () => {
    const view = document.getElementById('log-view');
    if (view && view.dataset.auto === '0') return;
    const sel = document.getElementById('log-select');
    const first = [...sel.options].find(o => !o.disabled);
    if (first) { sel.value = first.value; loadLog(); }
});
</script>
