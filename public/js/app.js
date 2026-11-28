const BASE_PATH = document.body.dataset.base || '';
window.BASE_URL = BASE_PATH;
const API = BASE_PATH + '/api';
const CSRF = (document.querySelector('meta[name="csrf"]') || {}).content || '';

function csrfHeaders() {
    return CSRF ? { 'X-CSRF': CSRF } : {};
}

function toast(message, type = 'ok') {
    const el = document.getElementById('toast');
    if (!el) return alert(message);
    el.textContent = message;
    el.className = 'toast ' + type;
    el.classList.remove('hidden');
    clearTimeout(toast._t);
    toast._t = setTimeout(() => el.classList.add('hidden'), 3000);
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

function openModal(opts) {
    const fields = document.getElementById('modal-fields');
    document.getElementById('modal-title').textContent = opts.title || '';
    document.getElementById('modal-submit').textContent = opts.submit || 'Save';
    modalOnSave = opts.onSave || null;

    fields.innerHTML = (opts.fields || []).map(f => {
        const val = f.value != null ? f.value : '';
        const ph = f.placeholder ? ` placeholder="${f.placeholder}"` : '';
        const step = f.type === 'number' ? ' step="1"' : '';
        if (f.type === 'select') {
            const optsHtml = (f.options || []).map(o =>
                `<option value="${o.value}" ${String(val) === String(o.value) ? 'selected' : ''}>${o.label}</option>`
            ).join('');
            return `<label for="${f.id}">${f.label || f.id}</label><select id="${f.id}">${optsHtml}</select>`;
        }
        if (f.type === 'textarea') {
            return `<label for="${f.id}">${f.label || f.id}</label><textarea id="${f.id}" rows="${f.rows || 6}" required>${val}</textarea>`;
        }
        return `
            <label for="${f.id}">${f.label || f.id}</label>
            <input type="${f.type || 'text'}" id="${f.id}" value="${val}"${ph}${step} required>
        `;
    }).join('');

    const overlay = document.getElementById('modal-overlay');
    overlay.classList.remove('hidden');
    const first = fields.querySelector('input');
    if (first) first.focus();
}

function closeModal() {
    const overlay = document.getElementById('modal-overlay');
    if (overlay) overlay.classList.add('hidden');
    modalOnSave = null;
}

function genericSubmit(e) {
    e.preventDefault();
    if (!modalOnSave) return false;
    return Promise.resolve()
        .then(modalOnSave)
        .then(result => {
            if (result === 'close') { closeModal(); return; }
            toast('Saved');
            closeModal();
            setTimeout(() => location.reload(), 350);
        })
        .catch(err => toast(err.message, 'err'));
}

/* ---------- User Management ---------- */
function openCreateUser() {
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

function openEditUser(btn) {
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

function openEditUserFromDetails(id, name, email) {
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

function deleteUser(btn) {
    const tr = btn.closest('tr');
    const id = tr.dataset.id;
    if (!confirm(`Delete user #${id} (${tr.dataset.name})?`)) return;
    apiRequest('/users/' + encodeURIComponent(id), 'DELETE')
        .then(() => { toast('User deleted'); tr.remove(); })
        .catch(err => toast(err.message, 'err'));
}

function deleteUserFromDetails(id) {
    if (!confirm(`Delete user #${id}?`)) return;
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

function deleteFileItem(path) {
    if (!confirm(`Delete "${path}"?`)) return;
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