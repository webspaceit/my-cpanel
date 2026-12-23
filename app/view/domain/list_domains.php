<?php
$domains  = $domains ?? [];
$listIcon = $listIcon ?? '&#127760;';
$addLabel  = $addLabel ?? '';
$addHref   = $addHref ?? '';
$addAction = $addAction ?? '';
$userName  = $_SESSION['panel_user']['username'] ?? 'root';
?>
<div class="page-head">
    <div>
        <h1><?php echo $listIcon; ?> <?php echo htmlspecialchars($pageTitle); ?></h1>
    </div>
    <?php if ($addAction !== ''): ?>
    <button class="btn btn-success" onclick="<?php echo htmlspecialchars($addAction); ?>()"><?php echo htmlspecialchars($addLabel); ?></button>
    <?php elseif ($addLabel !== ''): ?>
    <a class="btn btn-success" href="<?php echo $base . htmlspecialchars($addHref); ?>"><?php echo htmlspecialchars($addLabel); ?></a>
    <?php endif; ?>
</div>

<div class="panel">
    <div class="panel-body" style="padding:0;">
        <table class="data">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Domain Name</th>
                    <th>User Name</th>
                    <th>Owner</th>
                    <th>IP Address</th>
                    <th>Path</th>
                    <th>Type</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($domains)): ?>
                <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:20px;">No Record Found</td></tr>
                <?php endif; ?>
                <?php foreach ($domains as $i => $d): ?>
                <tr data-id="<?php echo (int)$d['id']; ?>" data-name="<?php echo htmlspecialchars($d['name']); ?>">
                    <td><?php echo $i + 1; ?></td>
                    <td style="font-weight:600;"><?php echo htmlspecialchars($d['name']); ?></td>
                    <td><?php echo htmlspecialchars($userName); ?></td>
                    <td>root</td>
                    <td><?php echo htmlspecialchars($d['ip'] ?: ($_SERVER['SERVER_ADDR'] ?? '127.0.0.1')); ?></td>
                    <td><code style="font-size:12px;"><?php echo htmlspecialchars($d['document_root']); ?></code></td>
                    <td><span class="badge <?php echo $d['type'] === 'main' ? 'badge-ok' : ($d['type'] === 'subdomain' ? 'badge-dir' : ($d['type'] === 'addon' ? 'badge-file' : 'badge-warn')); ?>"><?php echo htmlspecialchars(ucfirst($d['type'])); ?></span></td>
                    <td style="text-align:right;">
                        <?php if ($d['type'] !== 'main'): ?>
                        <button class="btn btn-danger btn-sm" onclick="domSectionDelete(this)">Delete</button>
                        <?php else: ?>
                        <span style="color:var(--muted);font-size:13px;">Primary</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function openAddAddonDomain() {
    openModal({
        title: 'Add Addon Domain',
        fields: [
            { id: 'addon-name', label: 'Domain Name',   type: 'text', placeholder: 'e.g. mysite.com'    },
            { id: 'addon-root', label: 'Document Root', type: 'text', placeholder: 'auto if blank'    }
        ],
        submit: 'Add Addon Domain',
        onSave: () => apiRequest('/domains', 'POST', {
            name:          document.getElementById('addon-name').value.trim(),
            type:          'addon',
            document_root: document.getElementById('addon-root').value.trim(),
            auto_ssl:      document.getElementById('addon-ssl').checked ? 1 : 0,
            enabled: 1
        })
    });
    document.getElementById('addon-root').removeAttribute('required');

    const sslWrap = document.createElement('div');
    sslWrap.className = 'fm-field';
    sslWrap.innerHTML = '<label style="display:flex;align-items:center;gap:8px;font-weight:400;cursor:pointer;margin:0;"><input type="checkbox" id="addon-ssl" checked style="width:auto;margin:0;accent-color:var(--accent, #3b5648);"> Issue SSL certificate (Let\'s Encrypt)</label>';
    document.getElementById('modal-fields').appendChild(sslWrap);
}

async function domSectionDelete(btn) {
    var tr = btn.closest('tr');
    var name = tr.dataset.name;
    if (!(await confirmDialog('Delete domain "' + name + '"? This cannot be undone.'))) return;
    try {
        await apiRequest('/domains/' + tr.dataset.id, 'DELETE');
        toast('Domain deleted');
        tr.remove();
    } catch (e) { toast(e.message, 'err'); }
}
</script>
