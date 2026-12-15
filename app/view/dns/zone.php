<div class="page-head">
    <div>
        <h1>&#127760; <?php echo e($zone['domain']); ?></h1>
        <p style="color:var(--muted);font-size:13px;margin-top:4px;">DNS zone records. Serial <?php echo (int)$zone['serial']; ?> &mdash; cached by DNS resolvers until TTL expires.</p>
    </div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-secondary" href="<?php echo $base; ?>/dns">&#8592; Zones</a>
        <a class="btn btn-secondary" href="<?php echo $base; ?>/dns/zonefile?id=<?php echo (int) $zone['id']; ?>">Zone File</a>
        <button class="btn btn-primary" onclick="openRecordModal()">+ Add Record</button>
    </div>
</div>

<div class="panel">
    <div class="panel-head">
        <span>&#128203; DNS Records</span>
        <span class="badge badge-ok"><?php echo count($records); ?> record<?php echo count($records) !== 1 ? 's' : ''; ?></span>
    </div>
    <div class="panel-body" style="padding:0;">
        <?php if (!$records): ?>
            <div class="empty-state">No records.</div>
        <?php else: ?>
        <table class="data">
            <thead>
                <tr>
                    <th>Type</th>
                    <th>Name</th>
                    <th>Value</th>
                    <th>TTL</th>
                    <th>Priority</th>
                    <th style="text-align:right;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($records as $r): ?>
                <tr>
                    <td><span class="badge badge-file"><?php echo e($r['type']); ?></span></td>
                    <td><strong><?php echo e($r['name']); ?></strong></td>
                    <td class="mono" style="word-break:break-all;"><?php echo e($r['value']); ?></td>
                    <td><?php echo e($r['ttl']); ?></td>
                    <td><?php echo $r['priority'] !== null ? (int)$r['priority'] : '&mdash;'; ?></td>
                    <td style="text-align:right;white-space:nowrap;">
                        <button class="btn btn-secondary btn-sm" onclick="openRecordModal(<?php echo e(json_encode($r)); ?>)">Edit</button>
                        <button class="btn btn-danger btn-sm" onclick="deleteRecord(<?php echo (int)$r['id']; ?>)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<script>
const ZONE_ID = <?php echo (int)$zone['id']; ?>;
const RECORD_TYPES = (<?php echo json_encode($types); ?>).map(t => ({ value: t, label: t }));

async function openRecordModal(rec) {
    rec = rec || {};
    openModal({
        title: rec.id ? 'Edit Record' : 'Add Record',
        fields: [
            { id: 'rec-type', label: 'Type', type: 'select', options: RECORD_TYPES, value: rec.type || 'A' },
            { id: 'rec-name', label: 'Name (use @ for root)', value: rec.name || '@' },
            { id: 'rec-value', label: 'Value (IP, hostname or text)', value: rec.value || '' },
            { id: 'rec-ttl', label: 'TTL (seconds)', type: 'number', value: rec.ttl || 3600 },
            { id: 'rec-priority', label: 'Priority (MX / SRV only)', type: 'number', value: rec.priority != null ? rec.priority : 10 },
        ],
        submit: 'Save Record',
        onSave: () => {
            const recType = document.getElementById('rec-type').value;
            const payload = {
                zone_id: ZONE_ID,
                type: recType,
                name: document.getElementById('rec-name').value,
                value: document.getElementById('rec-value').value,
                ttl: document.getElementById('rec-ttl').value,
                priority: (recType === 'MX' || recType === 'SRV')
                    ? Number(document.getElementById('rec-priority').value || 10)
                    : null
            };
            return rec.id
                ? apiRequest('/dns/records/' + rec.id, 'PUT', payload)
                : apiRequest('/dns/records', 'POST', payload);
        }
    });
}

async function deleteRecord(id) {
    if (!(await confirmDialog('Delete this record?'))) return;
    apiRequest('/dns/records/' + id, 'DELETE', {}).then(() => {
        toast('Record deleted');
        setTimeout(() => location.reload(), 600);
    }).catch(err => toast(err.message, 'err'));
}
</script>