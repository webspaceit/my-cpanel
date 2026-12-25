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
    const box = overlay.querySelector('.modal');
    if (box) box.classList.toggle('modal-wide', !!opts.wide);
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

/* ---------- Themed dropdowns for selects and datalist inputs ---------- */
(function () {
    if (!document.body) return;
    if (window.matchMedia && window.matchMedia('(hover: none)').matches) return;

    let menu = null;
    let owner = null;
    let items = [];
    let active = -1;
    const dlOptions = new WeakMap();
    const CHECK_SVG = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';

    function ensureMenu() {
        if (menu) return menu;
        menu = document.createElement('div');
        menu.className = 'cs-menu hidden';
        menu.setAttribute('role', 'listbox');
        document.body.appendChild(menu);
        menu.addEventListener('mousedown', function (e) {
            e.preventDefault();
            const it = e.target.closest ? e.target.closest('.cs-menu-item') : null;
            if (it) pick(parseInt(it.dataset.idx, 10));
        });
        menu.addEventListener('mousemove', function (e) {
            const it = e.target.closest ? e.target.closest('.cs-menu-item') : null;
            if (it) setActive(parseInt(it.dataset.idx, 10), false);
        });
        return menu;
    }

    function closeMenu(refocus) {
        const o = owner;
        owner = null;
        items = [];
        active = -1;
        if (menu && !menu.classList.contains('hidden')) {
            menu.classList.add('hidden');
            menu.innerHTML = '';
        }
        document.removeEventListener('mousedown', outsideClick, true);
        document.removeEventListener('focusin', onFocusIn, true);
        window.removeEventListener('scroll', onScroll, true);
        window.removeEventListener('resize', onScroll);
        if (refocus && o && o.el && document.contains(o.el)) {
            try { o.el.focus({ preventScroll: true }); } catch (e) { o.el.focus(); }
        }
    }

    function outsideClick(e) {
        if (!owner) return;
        if (menu && menu.contains(e.target)) return;
        if (e.target === owner.el) return;
        closeMenu(false);
    }

    function onFocusIn(e) {
        if (!owner) return;
        if (e.target === owner.el) return;
        if (menu && menu.contains(e.target)) return;
        closeMenu(false);
    }

    function onScroll(e) {
        if (!owner) return;
        const t = e.target;
        if (t && t.nodeType && t !== document && menu && menu.contains(t)) return;
        closeMenu(false);
    }

    function setActive(idx, scroll) {
        if (!menu || !items.length) return;
        const n = items.length;
        idx = ((idx % n) + n) % n;
        active = idx;
        Array.from(menu.children).forEach(function (el, i) {
            el.classList.toggle('cs-active', i === active);
        });
        if (scroll !== false) {
            const el = menu.children[active];
            if (el && el.scrollIntoView) el.scrollIntoView({ block: 'nearest' });
        }
    }

    function getSelectItems(el) {
        return Array.from(el.options).map(function (op, i) {
            return {
                index: i,
                value: op.value,
                label: String(op.textContent || op.label || op.value).replace(/\s+/g, ' ').trim(),
                selected: op.selected && !op.disabled,
                disabled: op.disabled
            };
        });
    }

    function openSelect(el) {
        if (el.disabled) return;
        closeMenu(false);
        const list = getSelectItems(el);
        if (!list.length) return;
        let sel = list.findIndex(function (i) { return i.selected; });
        if (sel < 0) sel = list.findIndex(function (i) { return !i.disabled; });
        showMenu({ kind: 'select', el: el }, list, sel);
    }

    function openDatalist(el) {
        if (el.disabled || el.readOnly) return;
        const all = dlOptions.get(el) || [];
        const q = String(el.value || '').trim().toLowerCase();
        const list = all.filter(function (o) {
            return !q || o.label.toLowerCase().indexOf(q) !== -1 || o.value.toLowerCase().indexOf(q) !== -1;
        });
        if (!list.length) { closeMenu(false); return; }
        let sel = list.findIndex(function (o) { return o.value === el.value; });
        showMenu({ kind: 'datalist', el: el }, list, sel >= 0 ? sel : 0);
    }

    function showMenu(o, list, startIdx) {
        owner = o;
        items = list;
        const m = ensureMenu();
        m.innerHTML = '';
        list.forEach(function (it, i) {
            const d = document.createElement('div');
            d.className = 'cs-menu-item' + (it.selected ? ' cs-selected' : '') + (it.disabled ? ' cs-disabled' : '');
            d.dataset.idx = i;
            d.setAttribute('role', 'option');
            const lbl = document.createElement('span');
            lbl.className = 'cs-menu-label';
            lbl.textContent = it.label;
            d.appendChild(lbl);
            if (it.selected) {
                const chk = document.createElement('span');
                chk.className = 'cs-menu-check';
                chk.innerHTML = CHECK_SVG;
                d.appendChild(chk);
            }
            m.appendChild(d);
        });

        const r = o.el.getBoundingClientRect();
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const width = Math.max(Math.round(r.width), 200);
        m.style.width = width + 'px';
        m.style.left = Math.max(8, Math.min(Math.round(r.left), vw - width - 8)) + 'px';
        m.style.top = '0px';
        m.style.maxHeight = 'none';
        m.classList.remove('hidden');

        const natural = m.scrollHeight;
        const below = vh - r.bottom - 12;
        const above = r.top - 12;
        const maxH = Math.max(120, Math.min(320, Math.max(below, above)));
        const h = Math.min(natural, maxH);
        let top;
        if (below >= Math.min(natural, 150) || below >= above) top = r.bottom + 6;
        else top = r.top - 6 - h;
        top = Math.max(8, Math.min(top, vh - 8 - h));
        m.style.top = Math.round(top) + 'px';
        m.style.maxHeight = Math.round(h + 2) + 'px';
        m.style.overflowY = natural > maxH + 1 ? 'auto' : 'hidden';

        if (startIdx >= 0) setActive(startIdx, true); else active = -1;

        document.addEventListener('mousedown', outsideClick, true);
        document.addEventListener('focusin', onFocusIn, true);
        window.addEventListener('scroll', onScroll, true);
        window.addEventListener('resize', onScroll);
    }

    function pick(idx) {
        const o = owner;
        if (!o) return;
        const it = items[idx];
        if (!it || it.disabled) return;
        const el = o.el;
        const kind = o.kind;
        closeMenu(false);
        if (kind === 'select') {
            if (el.selectedIndex !== it.index) {
                el.selectedIndex = it.index;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }
        } else if (el.value !== it.value) {
            el.value = it.value;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
        if (document.contains(el)) {
            try { el.focus({ preventScroll: true }); } catch (e) { el.focus(); }
        }
    }

    function enhanceSelect(el) {
        if (el.dataset.csNice || el.multiple || el.size > 1) return;
        el.dataset.csNice = '1';
        el.classList.add('cs-select');
        el.addEventListener('mousedown', function (e) {
            if (e.button !== 0 || el.disabled) return;
            e.preventDefault();
            if (owner && owner.el === el) closeMenu(true);
            else openSelect(el);
        });
        el.addEventListener('click', function (e) {
            if (el.disabled) return;
            e.preventDefault();
            if (!(owner && owner.el === el)) openSelect(el);
        });
        el.addEventListener('keydown', function (e) {
            if (owner && owner.el === el) return;
            const k = e.key;
            if (k === 'Enter' || k === ' ' || k === 'ArrowDown' || k === 'ArrowUp' || k === 'F4' || (e.altKey && k === 'ArrowDown')) {
                if (el.disabled) return;
                e.preventDefault();
                openSelect(el);
            }
        });
    }

    function enhanceDatalist(el) {
        if (el.dataset.csNice) return;
        const listId = el.getAttribute('list');
        const dl = listId ? document.getElementById(listId) : null;
        if (!dl) return;
        el.dataset.csNice = '1';
        const opts = [];
        dl.querySelectorAll('option').forEach(function (o) {
            const v = String(o.value != null ? o.value : '').trim();
            if (!v) return;
            opts.push({ value: v, label: String(o.label || v).trim() || v });
        });
        dlOptions.set(el, opts);
        el.removeAttribute('list');
        el.setAttribute('autocomplete', 'off');
        el.classList.add('cs-datalist');
        el.addEventListener('focus', function () {
            if (!(owner && owner.el === el)) openDatalist(el);
        });
        el.addEventListener('click', function () {
            if (!(owner && owner.el === el)) openDatalist(el);
        });
        el.addEventListener('input', function () {
            if (owner && owner.el === el) openDatalist(el);
        });
        el.addEventListener('keydown', function (e) {
            if (owner && owner.el === el) return;
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                openDatalist(el);
            }
        });
    }

    function enhanceAll(root) {
        if (!root) return;
        if (root.nodeType === 1) {
            if (root.matches && root.matches('select')) enhanceSelect(root);
            if (root.matches && root.matches('input[list]')) enhanceDatalist(root);
        }
        if (root.querySelectorAll) {
            root.querySelectorAll('select').forEach(enhanceSelect);
            root.querySelectorAll('input[list]').forEach(enhanceDatalist);
        }
    }

    document.addEventListener('keydown', function (e) {
        if (!owner) return;
        const k = e.key;
        if (k === 'Escape') {
            e.preventDefault();
            e.stopPropagation();
            closeMenu(true);
            return;
        }
        if (k === 'Tab') { closeMenu(false); return; }
        if (k === 'ArrowDown') {
            e.preventDefault();
            e.stopPropagation();
            setActive(active + 1);
            return;
        }
        if (k === 'ArrowUp') {
            e.preventDefault();
            e.stopPropagation();
            setActive(active - 1);
            return;
        }
        if (owner.kind === 'select' && (k === 'Home' || k === 'End')) {
            e.preventDefault();
            e.stopPropagation();
            setActive(k === 'Home' ? 0 : items.length - 1);
            return;
        }
        if (k === 'Enter' || k === ' ') {
            if (owner.kind === 'select' || active >= 0) {
                e.preventDefault();
                e.stopPropagation();
                pick(active);
            }
        }
    }, true);

    function start() {
        enhanceAll(document);
        const mo = new MutationObserver(function (muts) {
            muts.forEach(function (mu) {
                mu.addedNodes.forEach(function (n) {
                    if (n.nodeType === 1) enhanceAll(n);
                });
            });
        });
        mo.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
    else start();
})();
