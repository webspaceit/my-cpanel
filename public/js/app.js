const BASE_PATH = document.body.dataset.base || '';
window.BASE_URL = BASE_PATH;
const API = BASE_PATH + '/api';
const CSRF = (document.querySelector('meta[name="csrf"]') || {}).content || '';

function csrfHeaders() {
    return CSRF ? { 'X-CSRF': CSRF } : {};
}

function hideToast() {
    clearTimeout(toast._t);
    const el = document.getElementById('toast');
    if (el) el.classList.add('hidden');
}

function toast(message, type = 'ok') {
    const el = document.getElementById('toast');
    if (!el) return alert(message);
    const kind = type === 'err' ? 'err' : (type === 'warn' ? 'warn' : 'ok');
    const icons = {
        ok: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>',
        err: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6v8"/><path d="M12 18h.01"/></svg>',
        warn: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 6v8"/><path d="M12 18h.01"/></svg>'
    };
    clearTimeout(toast._t);
    el.className = 'toast ' + kind;
    el.setAttribute('role', 'status');
    el.innerHTML = '<span class="toast-ico" aria-hidden="true">' + icons[kind] + '</span>'
        + '<span class="toast-msg"></span>'
        + '<button type="button" class="toast-x" aria-label="Close">&times;</button>'
        + '<span class="toast-bar"><i></i></span>';
    el.querySelector('.toast-msg').textContent = message;
    el.querySelector('.toast-x').addEventListener('click', hideToast);
    const ms = Math.max(3500, Math.min(9000, 3000 + String(message).length * 45));
    el.querySelector('.toast-bar > i').style.animationDuration = ms + 'ms';
    toast._t = setTimeout(hideToast, ms);
}

function apiRequest(endpoint, method = 'GET', data = null) {
    const opts = { method, headers: { 'Content-Type': 'application/json', ...csrfHeaders() } };
    if (data && method !== 'GET') opts.body = JSON.stringify(data);
    return fetch(API + endpoint, opts).then(async res => {
        const body = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(body.error || 'Request failed');
        return body;
    });
}

/* ---------- Change password ---------- */
function openChangePassword() {
    openModal({
        title: 'Change Password',
        fields: [
            { id: 'pw-current', label: 'Current Password', type: 'password' },
            { id: 'pw-new', label: 'New Password (min 8 chars)', type: 'password' }
        ],
        submit: 'Update Password',
        onSave: () => apiRequest('/account/password', 'POST', {
            current: document.getElementById('pw-current').value,
            new_password: document.getElementById('pw-new').value
        })
    });
}

/* ---------- Generic modal ---------- */
let modalOnSave = null;

function decodeEntities(text) {
    const ta = document.createElement('textarea');
    ta.innerHTML = String(text == null ? '' : text);
    return ta.value;
}

function openModal(opts) {
    const fields = document.getElementById('modal-fields');
    document.getElementById('modal-title').textContent = decodeEntities(opts.title || '');
    document.getElementById('modal-submit').textContent = opts.submit || 'Save';
    modalOnSave = opts.onSave || null;

    fields.innerHTML = (opts.fields || []).map(f => {
        const val = f.value != null ? f.value : '';
        const ph = f.placeholder ? ` placeholder="${f.placeholder}"` : '';
        const step = f.type === 'number' ? ' step="1"' : '';
        const hint = f.hint ? `<div class="fm-hint">${f.hint}</div>` : '';
        const label = `<label for="${f.id}">${f.label || f.id}</label>`;
        if (f.type === 'select') {
            const optsHtml = (f.options || []).map(o =>
                `<option value="${o.value}" ${String(val) === String(o.value) ? 'selected' : ''}>${o.label}</option>`
            ).join('');
            return `<div class="fm-field">${label}<select id="${f.id}">${optsHtml}</select>${hint}</div>`;
        }
        if (f.type === 'textarea') {
            return `<div class="fm-field">${label}<textarea id="${f.id}" rows="${f.rows || 6}" required>${val}</textarea>${hint}</div>`;
        }
        if (f.type === 'password') {
            return `<div class="fm-field">${label}<div class="fm-pass-wrap"><input type="password" id="${f.id}" value="${val}"${ph} autocomplete="new-password" required><button type="button" class="fm-eye" onclick="toggleFmPass(this)" title="Show or hide password" aria-label="Show or hide password">&#128065;</button></div>${hint}</div>`;
        }
        return `<div class="fm-field">${label}<input type="${f.type || 'text'}" id="${f.id}" value="${val}"${ph}${step} required>${hint}</div>`;
    }).join('');

    const overlay = document.getElementById('modal-overlay');
    overlay.classList.remove('hidden');
    const first = fields.querySelector('input');
    if (first) first.focus();
}

function toggleFmPass(btn) {
    const input = btn && btn.parentElement ? btn.parentElement.querySelector('input') : null;
    if (!input) return;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.style.color = show ? '#3b5648' : 'var(--muted)';
}

async function closeModal() {
    const overlay = document.getElementById('modal-overlay');
    if (overlay) overlay.classList.add('hidden');
    modalOnSave = null;
}

async function genericSubmit(e) {
    e.preventDefault();
    if (!modalOnSave) return false;
    return Promise.resolve()
        .then(modalOnSave)
        .then(result => {
            if (result === 'close') { closeModal(); return; }
            if (result && result.success && result.provisioned === false) {
                toast(result.message || 'Saved, but the website was not set up on the server', 'warn');
            } else if (result && result.success && result.ssl === false) {
                toast(result.message || 'Saved, but the SSL certificate was not issued', 'warn');
            } else {
                toast('Saved');
            }
            closeModal();
            setTimeout(() => location.reload(), 350);
        })
        .catch(err => toast(err.message, 'err'));
}

/* ---------- User Management ---------- */
async function openCreateUser() {
    openModal({
        title: 'New User',
        fields: [
            { id: 'user-name', label: 'Name', type: 'text' },
            { id: 'user-email', label: 'Email', type: 'email' }
        ],
        submit: 'Create',
        onSave: () => apiRequest('/users', 'POST', {
            name: document.getElementById('user-name').value,
            email: document.getElementById('user-email').value
        })
    });
}

async function openEditUser(btn) {
    const tr = btn.closest('tr');
    openModal({
        title: 'Edit User',
        fields: [
            { id: 'user-name', label: 'Name', type: 'text', value: tr.dataset.name },
            { id: 'user-email', label: 'Email', type: 'email', value: tr.dataset.email }
        ],
        submit: 'Save',
        onSave: () => apiRequest('/users/' + encodeURIComponent(tr.dataset.id), 'PUT', {
            name: document.getElementById('user-name').value,
            email: document.getElementById('user-email').value
        })
    });
}

async function openEditUserFromDetails(id, name, email) {
    openModal({
        title: 'Edit User',
        fields: [
            { id: 'user-name', label: 'Name', type: 'text', value: name },
            { id: 'user-email', label: 'Email', type: 'email', value: email }
        ],
        submit: 'Save',
        onSave: () => apiRequest('/users/' + encodeURIComponent(id), 'PUT', {
            name: document.getElementById('user-name').value,
            email: document.getElementById('user-email').value
        })
    });
}

async function deleteUser(btn) {
    const tr = btn.closest('tr');
    const id = tr.dataset.id;
    if (!(await confirmDialog(`Delete user #${id} (${tr.dataset.name})?`))) return;
    apiRequest('/users/' + encodeURIComponent(id), 'DELETE')
        .then(() => { toast('User deleted'); tr.remove(); })
        .catch(err => toast(err.message, 'err'));
}

async function deleteUserFromDetails(id) {
    if (!(await confirmDialog(`Delete user #${id}?`))) return;
    apiRequest('/users/' + encodeURIComponent(id), 'DELETE')
        .then(() => { toast('User deleted'); setTimeout(() => (location.href = BASE_PATH + '/users'), 400); })
        .catch(err => toast(err.message, 'err'));
}

/* ---------- File manager ---------- */
const uploadForm = document.getElementById('upload-form');
if (uploadForm) {
    uploadForm.addEventListener('submit', function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        const btn = document.getElementById('upload-btn');
        btn.disabled = true;
        btn.textContent = 'Uploading...';

        fetch(BASE_PATH + '/files/upload', { method: 'POST', headers: csrfHeaders(), body: fd })
            .then(res => res.json().catch(() => ({})))
            .then(data => {
                if (data.success) {
                    toast('Uploaded: ' + data.path);
                    setTimeout(() => location.reload(), 400);
                } else {
                    throw new Error(data.error || 'Upload failed');
                }
            })
            .catch(err => toast(err.message, 'err'))
            .finally(() => { btn.disabled = false; btn.textContent = 'Upload'; });
    });
}

async function deleteFileItem(path) {
    if (!(await confirmDialog(`Delete "${path}"?`))) return;
    const fd = new FormData();
    fd.append('path', path);
    fetch(BASE_PATH + '/files/delete', { method: 'POST', headers: csrfHeaders(), body: fd })
        .then(res => res.json().catch(() => ({})))
        .then(data => {
            if (data.success) {
                toast('Deleted: ' + path);
                setTimeout(() => location.reload(), 400);
            } else {
                throw new Error(data.error || 'Delete failed');
            }
        })
        .catch(err => toast(err.message, 'err'));
}

/* ---------- Misc ---------- */
window.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        const overlay = document.getElementById('modal-overlay');
        if (overlay && !overlay.classList.contains('hidden')) closeModal();
    }
});

/* Make wide data tables horizontally scrollable on small screens */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('table.data').forEach(t => {
        if (t.parentElement && t.parentElement.classList.contains('table-scroll')) return;
        const wrap = document.createElement('div');
        wrap.className = 'table-scroll';
        t.parentNode.insertBefore(wrap, t);
        wrap.appendChild(t);
    });
});

/* ---------- Hide / show sidebar ---------- */
(function () {
    const btn = document.getElementById('sideToggle');
    if (!btn) return;
    document.querySelectorAll('.sidebar .side-link').forEach(a => {
        const icon = a.querySelector('.side-icon');
        const label = Array.from(a.childNodes)
            .filter(n => n.nodeType === 3)
            .map(n => n.textContent)
            .join(' ')
            .replace(/\s+/g, ' ')
            .trim();
        if (icon && label) icon.setAttribute('data-tip', label);
    });
    const sync = () => {
        const collapsed = document.documentElement.classList.contains('side-collapsed');
        const label = collapsed ? 'Show sidebar' : 'Hide sidebar';
        btn.setAttribute('aria-label', label);
        btn.setAttribute('title', label);
        btn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
    };
    btn.addEventListener('click', () => {
        document.documentElement.classList.toggle('side-collapsed');
        try {
            localStorage.setItem('panelSideCollapsed', document.documentElement.classList.contains('side-collapsed') ? '1' : '0');
        } catch (e) {}
        sync();
    });
    sync();
})();
/* ---------- Aviro confirmation modal (replaces native (await confirmDialog())) ---------- */
let _confirmResolve = null;
async function confirmDialog(message) {
    return new Promise(resolve => {
        const overlay = document.getElementById('confirm-overlay');
        const msg = document.getElementById('confirm-msg');
        const ok = document.getElementById('confirm-ok');
        const cancel = document.getElementById('confirm-cancel');
        if (!overlay || !msg || !ok || !cancel) { resolve(window.confirm(message)); return; }
        msg.textContent = message;
        overlay.classList.remove('hidden');
        const cleanup = (val) => {
            overlay.classList.add('hidden');
            ok.removeEventListener('click', onOk);
            cancel.removeEventListener('click', onCancel);
            document.removeEventListener('keydown', onKey);
            _confirmResolve = null;
            resolve(val);
        };
        const onOk = () => cleanup(true);
        const onCancel = () => cleanup(false);
        const onKey = (e) => { if (e.key === 'Escape') cleanup(false); if (e.key === 'Enter') cleanup(true); };
        ok.addEventListener('click', onOk);
        cancel.addEventListener('click', onCancel);
        document.addEventListener('keydown', onKey);
        ok.focus();
        _confirmResolve = resolve;
    });
}
