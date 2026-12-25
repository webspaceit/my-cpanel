<?php
$mainDomain  = array_values(array_filter($domains, fn($d) => $d['type'] === 'main'));
$addonCount  = count($addons);
$subCount    = count($subdomains);
$aliasCount  = count($aliases);
$redirCount  = count($redirects);
?>

<div class="page-head">
    <h1>Domains</h1>
    <button class="btn btn-success" onclick="openAddDomain()">+ Add Domain</button>
</div>

<?php if (empty($hostingStatus['available'])): ?>
<div class="alert">
    Domains are saved in the panel, but the hosting engine is not installed, so vhosts, document roots and DNS zones are not created on disk. Run <code>sudo bash deploy/ubuntu/install.sh</code> on the VPS to enable automatic provisioning.
</div>
<?php endif; ?>

<!-- Stats -->
<div class="grid" style="margin-bottom:24px;">
    <div class="stat-card">
        <div class="stat-icon" style="background:var(--accent, #3b5648);">&#127760;</div>
        <div><div class="stat-value"><?php echo count($domains); ?></div><div class="stat-label">Total Domains</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#4f8a5f;">&#9670;</div>
        <div><div class="stat-value"><?php echo $subCount; ?></div><div class="stat-label">Subdomains</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#5f6b5a;">&#11835;</div>
        <div><div class="stat-value"><?php echo $addonCount; ?></div><div class="stat-label">Addon Domains</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#a86a3d;">&#8596;</div>
        <div><div class="stat-value"><?php echo $aliasCount; ?></div><div class="stat-label">Aliases</div></div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#a2484f;">&#8618;</div>
        <div><div class="stat-value"><?php echo $redirCount; ?></div><div class="stat-label">Redirects</div></div>
    </div>
</div>

<!-- Feature Tiles -->
<div class="panel" style="margin-bottom:24px;">
    <div class="panel-head">Domain</div>
    <div class="panel-body">
        <div class="dom-tiles">

            <button class="dom-tile" onclick="scrollToSection('sec-all')">
                <span class="dom-tile-icon">&#127760;&#9881;</span>
                <span class="dom-tile-label">Manage Domains</span>
            </button>

            <button class="dom-tile" onclick="openAddDomain()">
                <span class="dom-tile-icon">&#127760;&#43;</span>
                <span class="dom-tile-label">Add Domain</span>
            </button>

            <button class="dom-tile" onclick="openAddAddon()">
                <span class="dom-tile-icon">&#127760;&#128204;</span>
                <span class="dom-tile-label">Add Addon Domain</span>
            </button>

            <button class="dom-tile" onclick="openAddSubdomain()">
                <span class="dom-tile-icon">&#127760;&#183;</span>
                <span class="dom-tile-label">Subdomains</span>
            </button>

            <button class="dom-tile" onclick="openAddAlias()">
                <span class="dom-tile-icon">&#127760;&#8596;</span>
                <span class="dom-tile-label">Aliases</span>
            </button>

            <button class="dom-tile" onclick="openAddRedirect()">
                <span class="dom-tile-icon">&#127760;&#8618;</span>
                <span class="dom-tile-label">Redirects</span>
            </button>

            <a class="dom-tile" href="<?php echo $base; ?>/dns">
                <span class="dom-tile-icon">&#127760;&#128203;</span>
                <span class="dom-tile-label">DNS Zone Settings</span>
            </a>

            <button class="dom-tile" onclick="openNetworkTools()">
                <span class="dom-tile-icon">&#127760;&#128270;</span>
                <span class="dom-tile-label">Network Tools</span>
            </button>

            <a class="dom-tile" href="<?php echo $base; ?>/dns/dnssec">
                <span class="dom-tile-icon">&#128274;&#128203;</span>
                <span class="dom-tile-label">Manage DNSSEC</span>
            </a>

        </div>
    </div>
</div>

<!-- ============================================================
     All Domains
     ============================================================ -->
<div class="panel" id="sec-all" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#127760; Manage Domains</span>
        <button class="btn btn-success btn-sm" onclick="openAddDomain()">+ Add Domain</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($domains)): ?>
            <div class="empty-state">No domains registered.</div>
        <?php else: ?>
        <table class="data">
            <thead>
                <tr>
                    <th>Domain</th>
                    <th>Type</th>
                    <th>Document Root</th>
                    <th>Redirect</th>
                    <th>Status</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($domains as $d): ?>
                <tr data-id="<?php echo $d['id']; ?>" data-name="<?php echo htmlspecialchars($d['name']); ?>">
                    <td style="font-weight:600;">
                        <?php if ($d['type'] === 'subdomain'): ?>&#9670;&nbsp;<?php elseif ($d['type'] === 'addon'): ?>&#128204;&nbsp;<?php elseif ($d['type'] === 'parked'): ?>&#8596;&nbsp;<?php else: ?>&#11088;&nbsp;<?php endif; ?>
                        <?php echo htmlspecialchars($d['name']); ?>
                    </td>
                    <td>
                        <span class="badge <?php
                            echo match($d['type']) {
                                'main'      => 'badge-ok',
                                'subdomain' => 'badge-dir',
                                'addon'     => 'badge-file',
                                default     => 'badge-warn'
                            };
                        ?>"><?php echo ucfirst($d['type']); ?></span>
                    </td>
                    <td><code style="font-size:12px;"><?php echo htmlspecialchars($d['document_root']); ?></code></td>
                    <td style="font-size:13px;"><?php echo $d['redirect_url'] ? '<a href="'.htmlspecialchars($d['redirect_url']).'" target="_blank" rel="noopener">'.htmlspecialchars($d['redirect_url']).'</a>' : '&mdash;'; ?></td>
                    <td><span class="badge <?php echo $d['enabled'] ? 'badge-ok' : 'badge-warn'; ?>"><?php echo $d['enabled'] ? 'Active' : 'Disabled'; ?></span></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <?php if ($d['type'] !== 'main'): ?>
                            <button class="btn btn-secondary btn-sm" onclick="openEditDomain(this)">Edit</button>
                            <button class="btn btn-secondary btn-sm" onclick="toggleDomain(this,<?php echo $d['enabled'] ? 0 : 1; ?>)"><?php echo $d['enabled'] ? 'Disable' : 'Enable'; ?></button>
                            <button class="btn btn-danger btn-sm" onclick="deleteDomain(this)">Delete</button>
                        <?php else: ?>
                            <span style="color:var(--muted);font-size:13px;">Primary</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Subdomains
     ============================================================ -->
<div class="panel" id="sec-subdomains" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#9670; Subdomains</span>
        <button class="btn btn-success btn-sm" onclick="openAddSubdomain()">+ Create Subdomain</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($subdomains)): ?>
            <div class="empty-state">No subdomains configured.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Subdomain</th><th>Document Root</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($subdomains as $d): ?>
                <tr data-id="<?php echo $d['id']; ?>" data-name="<?php echo htmlspecialchars($d['name']); ?>">
                    <td style="font-weight:600;">&#9670;&nbsp;<?php echo htmlspecialchars($d['name']); ?></td>
                    <td><code style="font-size:12px;"><?php echo htmlspecialchars($d['document_root']); ?></code></td>
                    <td><span class="badge <?php echo $d['enabled'] ? 'badge-ok' : 'badge-warn'; ?>"><?php echo $d['enabled'] ? 'Active' : 'Disabled'; ?></span></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="openEditDocRoot(this)">Edit Root</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteDomain(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Addon Domains
     ============================================================ -->
<div class="panel" id="sec-addons" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#128204; Addon Domains</span>
        <button class="btn btn-success btn-sm" onclick="openAddAddon()">+ Add Addon Domain</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($addons)): ?>
            <div class="empty-state">No addon domains configured.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Domain</th><th>Document Root</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($addons as $d): ?>
                <tr data-id="<?php echo $d['id']; ?>" data-name="<?php echo htmlspecialchars($d['name']); ?>">
                    <td style="font-weight:600;">&#128204;&nbsp;<?php echo htmlspecialchars($d['name']); ?></td>
                    <td><code style="font-size:12px;"><?php echo htmlspecialchars($d['document_root']); ?></code></td>
                    <td><span class="badge <?php echo $d['enabled'] ? 'badge-ok' : 'badge-warn'; ?>"><?php echo $d['enabled'] ? 'Active' : 'Disabled'; ?></span></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="openEditDocRoot(this)">Edit Root</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteDomain(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Aliases (Parked Domains)
     ============================================================ -->
<div class="panel" id="sec-aliases" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#8596; Aliases (Parked Domains)</span>
        <button class="btn btn-success btn-sm" onclick="openAddAlias()">+ Add Alias</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($aliases)): ?>
            <div class="empty-state">No domain aliases configured.</div>
        <?php else: ?>
        <table class="data">
            <thead><tr><th>Alias Domain</th><th>Points To</th><th>Status</th><th style="text-align:right;">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($aliases as $d): ?>
                <tr data-id="<?php echo $d['id']; ?>" data-name="<?php echo htmlspecialchars($d['name']); ?>">
                    <td style="font-weight:600;">&#8596;&nbsp;<?php echo htmlspecialchars($d['name']); ?></td>
                    <td style="font-size:13px;"><?php echo $d['redirect_url'] ? htmlspecialchars($d['redirect_url']) : '<span style="color:var(--muted);">This server</span>'; ?></td>
                    <td><span class="badge <?php echo $d['enabled'] ? 'badge-ok' : 'badge-warn'; ?>"><?php echo $d['enabled'] ? 'Active' : 'Disabled'; ?></span></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-danger btn-sm" onclick="deleteDomain(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Redirects
     ============================================================ -->
<div class="panel" id="sec-redirects" style="margin-bottom:24px;">
    <div class="panel-head" style="display:flex;justify-content:space-between;align-items:center;">
        <span>&#8618; Redirects</span>
        <button class="btn btn-success btn-sm" onclick="openAddRedirect()">+ Add Redirect</button>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (empty($redirects)): ?>
            <div class="empty-state">No redirects configured.</div>
        <?php else: ?>
        <table class="data">
            <thead>
                <tr>
                    <th>Source</th>
                    <th>Destination</th>
                    <th>Type</th>
                    <th>www&nbsp;also?</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($redirects as $r): ?>
                <tr data-id="<?php echo $r['id']; ?>">
                    <td style="font-weight:600;"><?php echo htmlspecialchars($r['source_domain'] . $r['source_path']); ?></td>
                    <td><a href="<?php echo htmlspecialchars($r['destination']); ?>" target="_blank" rel="noopener" style="font-size:13px;"><?php echo htmlspecialchars($r['destination']); ?></a></td>
                    <td><span class="badge <?php echo $r['redirect_type'] === '301' ? 'badge-ok' : 'badge-warn'; ?>"><?php echo $r['redirect_type']; ?> <?php echo $r['redirect_type'] === '301' ? 'Permanent' : 'Temporary'; ?></span></td>
                    <td><?php echo $r['www_redirect'] ? '<span class="badge badge-ok">Yes</span>' : '&mdash;'; ?></td>
                    <td style="text-align:right;">
                        <button class="btn btn-danger btn-sm" onclick="deleteRedirect(this)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<!-- ============================================================
     Network Tools
     ============================================================ -->
<div class="panel" id="sec-network" style="margin-bottom:24px;">
    <div class="panel-head">&#128270; Network Tools</div>
    <div class="panel-body">
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:16px;">
            <div style="flex:1;min-width:200px;">
                <label for="nt-host" style="margin-top:0;">Hostname or IP Address</label>
                <input type="text" id="nt-host" placeholder="e.g. example.com or 8.8.8.8">
            </div>
            <div>
                <label style="margin-top:0;">Tool</label>
                <select id="nt-tool" style="width:auto;">
                    <option value="dns">DNS Lookup</option>
                    <option value="mx">MX Lookup</option>
                    <option value="spf">SPF Check</option>
                    <option value="ptr">PTR / Reverse DNS</option>
                    <option value="ping">Port Check (Ping)</option>
                    <option value="whois">WHOIS Lookup</option>
                </select>
            </div>
            <button class="btn btn-primary" onclick="runNetworkTool()" id="nt-btn">Run</button>
        </div>
        <div id="nt-result" style="display:none;">
            <div style="padding:10px 14px;background:#f7f8f2;border:1px solid var(--border);border-radius:6px 6px 0 0;font-weight:600;font-size:13px;" id="nt-result-title">Result</div>
            <pre id="nt-output" style="margin:0;padding:16px;font-size:13px;background:#f7f8f2;border:1px solid var(--border);border-top:none;border-radius:0 0 6px 6px;white-space:pre-wrap;word-break:break-all;max-height:340px;overflow-y:auto;"></pre>
        </div>
    </div>
</div>

<!-- ============================================================
     Tile CSS
     ============================================================ -->
<style>
.dom-tiles {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(118px, 1fr));
    gap: 10px;
}
.dom-tile {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 9px;
    padding: 15px 8px 13px;
    background: #fafbf5;
    border: 1px solid #e7eadf;
    border-radius: 14px;
    cursor: pointer;
    transition: box-shadow .15s, border-color .15s, transform .12s, background .15s;
    font-family: inherit;
    font-size: 13px;
    color: inherit;
    text-align: center;
    text-decoration: none;
}
.dom-tile:hover {
    border-color: var(--gold, #e3b04b);
    background: #fff;
    box-shadow: 0 8px 18px color-mix(in srgb, var(--accent-dark) 10%, transparent);
    transform: translateY(-2px);
}
.dom-tile-icon  { font-size: 21px; line-height: 1; height: 26px; display: grid; place-items: center; color: var(--accent, #3b5648); }
.dom-tile-label { font-size: 11.5px; font-weight: 600; line-height: 1.3; color: #3d473f; }
.sub-row { display: flex; align-items: stretch; min-width: 0; }
.sub-row input { flex: 1 1 120px; min-width: 90px; border-radius: 6px 0 0 6px; border-right: none; }
.sub-row select { flex: 0 1 190px; width: auto; max-width: 55%; min-width: 0; border-radius: 0 6px 6px 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
</style>

<!-- ============================================================
     JavaScript
     ============================================================ -->
<script>
function scrollToSection(id) {
    const el = document.getElementById(id);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

/* ---- Add Domain (generic / parked) ---- */
function openAddDomain() {
    const parentDomains = <?php echo json_encode(
        array_values(array_map(fn($d) => $d['name'],
            array_filter($domains, fn($d) => in_array($d['type'], ['main','addon']))
        ))
    ); ?>;

    openModal({
        title: 'Add Domain',
        fields: [
            { id: 'dom-name',     label: 'Domain Name',            type: 'text',   placeholder: 'e.g. example.com' },
            { id: 'dom-type',     label: 'Type',                   type: 'select', options: [
                { value: 'parked',    label: 'Parked / Alias Domain' },
                { value: 'addon',     label: 'Addon Domain'          },
                { value: 'subdomain', label: 'Subdomain'             }
            ]},
            { id: 'dom-root',     label: 'Document Root',          type: 'text',   placeholder: 'auto if blank', value: '/' },
            { id: 'dom-redirect', label: 'Redirect URL (optional)', type: 'text',   placeholder: 'https://...' }
        ],
        submit: 'Add Domain',
        onSave: () => {
            const type = document.getElementById('dom-type').value;
            let name   = document.getElementById('dom-name').value.trim();
            if (type === 'subdomain') {
                const parent = document.getElementById('dom-parent').value;
                /* parent is a prefix-less name; combine prefix + parent */
                if (parent && name) name = name.replace(/\.+$/, '') + '.' + parent;
            }
            apiRequest('/domains', 'POST', {
                name:          name,
                type:          type,
                document_root: document.getElementById('dom-root').value.trim(),
                redirect_url: document.getElementById('dom-redirect').value.trim(),
                auto_ssl:      document.getElementById('dom-ssl').checked ? 1 : 0,
                enabled: 1
            });
        }
    });

    /* Insert a parent-domain picker that appears only for Subdomain */
    const typeSel = document.getElementById('dom-type');
    const parentWrap = document.createElement('div');
    parentWrap.id = 'dom-parent-wrap';
    parentWrap.style.display = 'none';
    parentWrap.innerHTML = parentDomains.length
        ? `<label for="dom-parent">Parent Domain</label>` +
          `<select id="dom-parent">${parentDomains.map(d => `<option value="${d}">.${d}</option>`).join('')}</select>`
        : `<label for="dom-parent">Parent Domain</label>` +
          `<select id="dom-parent"><option value="">(no parent domain configured)</option></select>`;
    typeSel.insertAdjacentElement('afterend', parentWrap);

    /* Optional fields must not block submission when left empty */
    document.getElementById('dom-root').removeAttribute('required');
    document.getElementById('dom-redirect').removeAttribute('required');

    const sslWrap = document.createElement('div');
    sslWrap.className = 'fm-field';
    sslWrap.innerHTML = '<label style="display:flex;align-items:center;gap:8px;font-weight:400;cursor:pointer;margin:0;"><input type="checkbox" id="dom-ssl" checked style="width:auto;margin:0;accent-color:var(--accent, #3b5648);"> Issue SSL certificate (Let\'s Encrypt)</label>';
    document.getElementById('modal-fields').appendChild(sslWrap);

    const syncSub = () => {
        const isSub = typeSel.value === 'subdomain';
        parentWrap.style.display = isSub ? 'block' : 'none';
        const nameInput = document.getElementById('dom-name');
        if (isSub) {
            nameInput.placeholder = 'prefix, e.g. blog';
        } else {
            nameInput.placeholder = 'e.g. example.com';
        }
    };
    typeSel.addEventListener('change', syncSub);
    syncSub();
}

/* ---- Add Addon Domain ---- */
function openAddAddon() {
    openModal({
        title: 'Add Addon Domain',
        fields: [
            { id: 'addon-name', label: 'Domain Name',   type: 'text', placeholder: 'e.g. mysite.com'    },
            { id: 'addon-root', label: 'Document Root', type: 'text', placeholder: 'e.g. /mysite/public' }
        ],
        submit: 'Add Addon Domain',
        onSave: () => apiRequest('/domains', 'POST', {
            name:          document.getElementById('addon-name').value.trim(),
            type:          'addon',
            document_root: document.getElementById('addon-root').value.trim(),
            enabled: 1
        })
    });
}

/* ---- Add Subdomain (custom layout matching cPanel style) ---- */
function openAddSubdomain() {
    /* Collect parent domains from the page for the dropdown */
    const parentDomains = <?php echo json_encode(
        array_values(array_map(fn($d) => $d['name'],
            array_filter($domains, fn($d) => in_array($d['type'], ['main','addon']))
        ))
    ); ?>;

    const parentOpts = parentDomains.length
        ? parentDomains.map(d => `<option value="${d}">.${d}</option>`).join('')
        : `<option value="">— no parent domain —</option>`;

    /* Use openModal to register the submit handler, then replace fields content */
    openModal({
        title:  'Create Subdomain',
        fields: [],
        submit: 'Add Domain',
        wide:   true,
        onSave: addSubdomainSave
    });

    document.getElementById('modal-fields').innerHTML = `
        <div style="display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,.85fr);gap:20px;">

            <!-- Left column -->
            <div>
                <label for="sub-type" style="margin-top:0;">Domain Type</label>
                <select id="sub-type" onchange="toggleSubdomainRow()">
                    <option value="subdomain" selected>Subdomain</option>
                    <option value="addon">Addon Domain</option>
                    <option value="parked">Alias / Parked Domain</option>
                </select>

                <div id="sub-prefix-row" style="display:block;">
                    <label for="sub-prefix" style="margin-top:18px;">Subdomain</label>
                    <div class="sub-row">
                        <input type="text" id="sub-prefix"
                               placeholder="e.g. blog"
                               oninput="updateSubPath()">
                        <select id="sub-parent"
                                onchange="updateSubPath()">
                            ${parentOpts}
                        </select>
                    </div>
                </div>

                <label style="margin-top:18px;">Domain Path</label>
                <div style="display:flex;align-items:center;border:1px solid var(--border,#d7dce2);border-radius:6px;overflow:hidden;">
                    <span id="sub-path-prefix"
                          style="padding:9px 12px;background:#f7f8f2;color:var(--muted,#7a8590);font-size:13px;white-space:nowrap;border-right:1px solid var(--border,#d7dce2);">/home/cpanel/</span>
                    <input type="text" id="sub-path-suffix"
                           value="public_html/"
                           style="border:none;border-radius:0;flex:1;min-width:0;box-shadow:none;">
                </div>
            </div>

            <!-- Right column -->
            <div style="padding-top:4px;">
                <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-weight:400;margin-top:0;">
                    <input type="checkbox" id="sub-ssl" checked
                           style="width:auto;margin-top:3px;accent-color:var(--accent, #3b5648);">
                    <span>
                        <strong style="font-size:13px;">Issue SSL Certificate</strong><br>
                        <span style="color:var(--muted,#7a8590);font-size:12px;font-weight:400;">
                            Generate a self-signed SSL certificate for the new subdomain
                        </span>
                    </span>
                </label>
            </div>

        </div>`;

    document.getElementById('sub-prefix').focus();
}

function updateSubPath() {
    const prefix = (document.getElementById('sub-prefix').value.trim() || 'sub').toLowerCase();
    const suffix = document.getElementById('sub-path-suffix');
    if (suffix) suffix.value = prefix + '/public_html/';
}

function toggleSubdomainRow() {
    const type = document.getElementById('sub-type').value;
    const row  = document.getElementById('sub-prefix-row');
    const lbl  = document.querySelector('label[for="sub-prefix"]');
    if (!row) return;

    if (type === 'subdomain') {
        row.style.display = 'block';
        /* restore split input label */
        if (lbl) lbl.textContent = 'Subdomain';
        /* swap the prefix field back to placeholder mode */
        const pfxInput = document.getElementById('sub-prefix');
        if (pfxInput) pfxInput.placeholder = 'e.g. blog';
    } else {
        row.style.display = 'none';
        /* for addon/parked we need a plain domain name field — repurpose sub-prefix */
        row.style.display = 'block';
        /* replace split row with a single full-width input */
        row.innerHTML = `
            <label for="sub-prefix" style="margin-top:18px;">Domain Name</label>
            <input type="text" id="sub-prefix"
                   placeholder="e.g. mysite.com"
                   style="width:100%;"
                   oninput="updateSubPath()">`;
    }
}

async function addSubdomainSave() {
    const prefix   = (document.getElementById('sub-prefix').value || '').trim();
    const parentEl = document.getElementById('sub-parent');
    const parent   = parentEl ? parentEl.value : '';
    const type     = document.getElementById('sub-type').value;
    const pathPfx  = document.getElementById('sub-path-prefix').textContent.trim();
    const pathSfx  = (document.getElementById('sub-path-suffix').value || '').trim();
    const ssl      = document.getElementById('sub-ssl') && document.getElementById('sub-ssl').checked;

    /* For subdomain: combine prefix + parent. For addon/parked: use the typed domain name directly. */
    const fullName = (type === 'subdomain' && parent && prefix)
        ? prefix + '.' + parent
        : prefix;

    if (!fullName) throw new Error('Please enter a domain name.');

    /* 1. Create the domain */
    await apiRequest('/domains', 'POST', {
        name:          fullName,
        type:          type,
        document_root: pathPfx + pathSfx,
        enabled:       1
    });

    /* 2. Optionally generate a self-signed SSL cert */
    if (ssl) {
        try {
            await apiRequest('/ssl', 'POST', { domain: fullName });
        } catch (e) {
            /* Non-fatal — domain was created successfully */
            toast('Domain created. SSL cert failed: ' + e.message, 'err');
            return 'close';
        }
    }
    /* let genericSubmit handle the success toast + reload */
}

/* ---- Add Alias (parked) ---- */
async function openAddAlias() {
    openModal({
        title: 'Add Domain Alias',
        fields: [
            { id: 'alias-name',     label: 'Alias Domain',           type: 'text', placeholder: 'e.g. myolddomain.com' },
            { id: 'alias-redirect', label: 'Redirect URL (optional)', type: 'text', placeholder: 'https://example.com'  }
        ],
        submit: 'Add Alias',
        onSave: () => apiRequest('/domains', 'POST', {
            name:         document.getElementById('alias-name').value.trim(),
            type:         'parked',
            redirect_url: document.getElementById('alias-redirect').value.trim(),
            enabled: 1
        })
    });
}

/* ---- Edit domain ---- */
async function openEditDomain(btn) {
    const tr   = btn.closest('tr');
    const id   = tr.dataset.id;
    const name = tr.dataset.name;
    const docRoot = tr.querySelector('code') ? tr.querySelector('code').textContent.trim() : '/';
    openModal({
        title: 'Edit — ' + name,
        fields: [
            { id: 'edit-root',     label: 'Document Root',  type: 'text', value: docRoot    },
            { id: 'edit-redirect', label: 'Redirect URL',   type: 'text', value: ''          }
        ],
        submit: 'Save',
        onSave: () => apiRequest('/domains/' + id, 'PUT', {
            document_root: document.getElementById('edit-root').value.trim(),
            redirect_url:  document.getElementById('edit-redirect').value.trim()
        })
    });
}

async function openEditDocRoot(btn) {
    const tr      = btn.closest('tr');
    const id      = tr.dataset.id;
    const name    = tr.dataset.name;
    const docRoot = tr.querySelector('code') ? tr.querySelector('code').textContent.trim() : '/';
    openModal({
        title: 'Edit Document Root — ' + name,
        fields: [{ id: 'edr-root', label: 'Document Root', type: 'text', value: docRoot }],
        submit: 'Save',
        onSave: () => apiRequest('/domains/' + id, 'PUT', {
            document_root: document.getElementById('edr-root').value.trim()
        })
    });
}

/* ---- Toggle / Delete domain ---- */
async function toggleDomain(btn, enabled) {
    const tr = btn.closest('tr');
    apiRequest('/domains/' + tr.dataset.id, 'PUT', { enabled })
        .then(() => { toast(enabled ? 'Domain enabled' : 'Domain disabled'); setTimeout(() => location.reload(), 350); })
        .catch(e => toast(e.message, 'err'));
}

async function deleteDomain(btn) {
    const tr   = btn.closest('tr');
    const name = tr.dataset.name;
    if (!(await confirmDialog('Delete domain "' + name + '"? This cannot be undone.'))) return;
    apiRequest('/domains/' + tr.dataset.id, 'DELETE')
        .then(() => { toast('Domain deleted'); tr.remove(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Redirects ---- */
async function openAddRedirect() {
    openModal({
        title: 'Add Redirect',
        fields: [
            { id: 'rdr-domain', label: 'Source Domain',            type: 'text',   placeholder: 'example.com'        },
            { id: 'rdr-path',   label: 'Source Path',              type: 'text',   value: '/', placeholder: '/'      },
            { id: 'rdr-dest',   label: 'Destination URL',          type: 'text',   placeholder: 'https://example.org' },
            { id: 'rdr-type',   label: 'Redirect Type',            type: 'select', options: [
                { value: '301', label: '301 — Permanent' },
                { value: '302', label: '302 — Temporary' }
            ]},
            { id: 'rdr-www',    label: 'Also redirect www.domain?', type: 'select', options: [
                { value: '0', label: 'No'  },
                { value: '1', label: 'Yes' }
            ]}
        ],
        submit: 'Add Redirect',
        onSave: () => apiRequest('/redirects', 'POST', {
            source_domain: document.getElementById('rdr-domain').value.trim(),
            source_path:   document.getElementById('rdr-path').value.trim(),
            destination:   document.getElementById('rdr-dest').value.trim(),
            redirect_type: document.getElementById('rdr-type').value,
            www_redirect:  document.getElementById('rdr-www').value
        })
    });
}

async function deleteRedirect(btn) {
    const tr = btn.closest('tr');
    if (!(await confirmDialog('Delete this redirect?'))) return;
    apiRequest('/redirects/' + tr.dataset.id, 'DELETE')
        .then(() => { toast('Redirect deleted'); tr.remove(); })
        .catch(e => toast(e.message, 'err'));
}

/* ---- Network Tools ---- */
function runNetworkTool() {
    const host = document.getElementById('nt-host').value.trim();
    const tool = document.getElementById('nt-tool').value;
    if (!host) { toast('Enter a hostname or IP address', 'err'); return; }

    const resultBox = document.getElementById('nt-result');
    const outputEl  = document.getElementById('nt-output');
    const titleEl   = document.getElementById('nt-result-title');
    const btn       = document.getElementById('nt-btn');
    const labels    = { dns: 'DNS Lookup', mx: 'MX Lookup', spf: 'SPF Check',
                        ptr: 'PTR / Reverse DNS', ping: 'Port Check', whois: 'WHOIS Lookup' };

    resultBox.style.display = 'block';
    outputEl.textContent    = 'Running ' + (labels[tool] || tool) + ' for ' + host + '…';
    titleEl.textContent     = (labels[tool] || tool) + ' — ' + host;
    btn.disabled            = true;
    btn.textContent         = 'Running…';

    fetch(window.BASE_URL + '/api/network-tool?tool=' + encodeURIComponent(tool) + '&host=' + encodeURIComponent(host))
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                outputEl.textContent = data.output;
            } else {
                outputEl.textContent = 'Error: ' + (data.error || 'Unknown error');
            }
        })
        .catch(err => {
            outputEl.textContent = 'Request failed: ' + err.message;
        })
        .finally(() => {
            btn.disabled    = false;
            btn.textContent = 'Run';
        });
}

/* Allow Enter key in the host input */
document.getElementById('nt-host').addEventListener('keydown', e => {
    if (e.key === 'Enter') runNetworkTool();
});
</script>
