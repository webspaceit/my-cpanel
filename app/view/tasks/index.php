<div class="page-head">
    <h1>&#9881; Tasks</h1>
</div>

<div class="panel" style="margin-bottom:16px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
        <span>Task List</span>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="tasksRefresh()">&#8635; Refresh</button>
            <button type="button" class="btn btn-secondary btn-sm" onclick="tasksExport()">Export as HTML</button>
            <button type="button" class="btn btn-danger btn-sm" onclick="tasksClear()">Clear Task</button>
        </div>
    </div>
    <div class="panel-body" style="padding:0;">
        <table class="data" id="tasks-table">
            <thead>
                <tr>
                    <th>Task ID</th>
                    <th>Action</th>
                    <th>Status</th>
                    <th>Progress</th>
                    <th>Started</th>
                    <th>Completed</th>
                    <th>Log</th>
                </tr>
            </thead>
            <tbody id="tasks-body">
                <tr><td colspan="7" class="muted" style="text-align:center;padding:16px;">Loading…</td></tr>
            </tbody>
        </table>
    </div>
</div>

<script>
(function () {
    const base = (document.body && document.body.dataset.base) || '';
    let tasks = [];
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])); }

    async function api(path, opts) {
        const r = await fetch(base + path, Object.assign({ credentials: 'same-origin' }, opts || {}));
        return r.json();
    }

    window.tasksRefresh = async function () {
        try {
            const j = await api('/api/tasks');
            tasks = (j && j.tasks) ? j.tasks : [];
            render();
        } catch (e) {
            toast('Failed to load tasks', 'err');
        }
    };

    function render() {
        const body = document.getElementById('tasks-body');
        if (!tasks.length) {
            body.innerHTML = '<tr><td colspan="7" class="muted" style="text-align:center;padding:16px;">No tasks found.</td></tr>';
            return;
        }
        body.innerHTML = tasks.map(t => {
            const prog = Math.max(0, Math.min(100, parseInt(t.progress || 0, 10)));
            const status = t.status || '—';
            const statusColor = /complete/i.test(status) ? '#4f8a5f' : (/fail/i.test(status) ? '#a2484f' : '#b8862f');
            return `<tr>
                <td class="mono" style="font-size:12px;">${esc(t.id)}</td>
                <td>${esc(t.action)}</td>
                <td><span style="color:${statusColor};font-weight:600;">${esc(status)}</span></td>
                <td>
                    <div style="background:#e5e5e5;border-radius:4px;overflow:hidden;height:12px;width:120px;">
                        <div style="background:var(--accent,#3b5648);height:100%;width:${prog}%;"></div>
                    </div>
                    <span style="font-size:11px;">${prog}%</span>
                </td>
                <td style="font-size:12px;">${esc(t.started_at || '')}</td>
                <td style="font-size:12px;">${esc(t.completed_at || '')}</td>
                <td><button type="button" class="btn btn-secondary btn-sm" onclick="tasksLog('${esc(t.id)}')">Logs</button></td>
            </tr>`;
        }).join('');
    }

    window.tasksLog = async function (id) {
        try {
            const j = await api('/api/tasks/' + encodeURIComponent(id) + '/log');
            if (!j || !j.success) { toast((j && j.error) || 'Failed', 'err'); return; }
            openModal({
                title: 'Task Log',
                submit: 'Close',
                wide: true,
                fields: [{ id: 'tasklog', type: 'textarea', label: 'Log', value: j.log || '(no log)', rows: 14 }],
                onSave: function () { return 'close'; }
            });
        } catch (e) {
            toast('Failed to load log', 'err');
        }
    };

    window.tasksClear = async function () {
        const ok = await confirmDialog('Clear all tasks? This removes all task records.');
        if (!ok) return;
        try {
            const j = await api('/api/tasks/clear', { method: 'POST', headers: { 'X-CSRF': (document.querySelector('meta[name=csrf]')||{}).content || '' } });
            if (j && j.success) { toast('Tasks cleared', 'ok'); tasksRefresh(); }
            else toast((j && j.error) || 'Failed', 'err');
        } catch (e) { toast('Failed', 'err'); }
    };

    window.tasksExport = function () {
        const rows = tasks.map(t => `<tr><td>${esc(t.id)}</td><td>${esc(t.action)}</td><td>${esc(t.status)}</td><td>${t.progress}%</td><td>${esc(t.started_at||'')}</td><td>${esc(t.completed_at||'')}</td></tr>`).join('');
        const html = `<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Tasks</title><style>table{border-collapse:collapse;width:100%;}th,td{border:1px solid #ccc;padding:6px;font-size:12px;}th{background:#eee;}</style></head><body><h2>Tasks</h2><table><thead><tr><th>Task ID</th><th>Action</th><th>Status</th><th>Progress</th><th>Started</th><th>Completed</th></tr></thead><tbody>${rows}</tbody></table></body></html>`;
        const blob = new Blob([html], { type: 'text/html' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url; a.download = 'tasks.html'; a.click();
        URL.revokeObjectURL(url);
    };

    tasksRefresh();
    setInterval(() => { if (!document.hidden) tasksRefresh(); }, 5000);
})();
</script>
