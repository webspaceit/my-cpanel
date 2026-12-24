<div class="page-head">
    <div>
        <h1>Resolver Configuration</h1>
    </div>
</div>

<div class="panel" style="max-width:980px;">
    <div class="panel-body">
        <div class="alert alert-warn" style="margin-bottom:20px;display:block;background:#fff6d6;border:1px solid #f0d58a;color:#6b5312;font-size:13px;">
            &#9432; Its very important that these nameservers are correct, or your server will not function properly. If you dont know what to put in the boxes below then close this window and contact your server provider
        </div>

        <div style="max-width:620px;">
            <div style="display:flex;align-items:center;gap:16px;margin-bottom:14px;">
                <label for="res-primary" style="width:190px;margin:0;font-weight:600;font-size:13px;">Primary Resolver</label>
                <input type="text" id="res-primary" class="form-control" value="<?php echo e($cfg['primary'] ?? ''); ?>" placeholder="e.g. 8.8.8.8">
            </div>
            <div style="display:flex;align-items:center;gap:16px;margin-bottom:14px;">
                <label for="res-secondary" style="width:190px;margin:0;font-weight:600;font-size:13px;">Secondary Resolver</label>
                <input type="text" id="res-secondary" class="form-control" value="<?php echo e($cfg['secondary'] ?? ''); ?>" placeholder="e.g. 8.8.4.4">
            </div>
            <div style="display:flex;align-items:center;gap:16px;margin-bottom:20px;">
                <label for="res-tertiary" style="width:190px;margin:0;font-weight:600;font-size:13px;">Tertiary Resolver (Optional)</label>
                <input type="text" id="res-tertiary" class="form-control" value="<?php echo e($cfg['tertiary'] ?? ''); ?>" placeholder="optional">
            </div>
            <div style="padding-left:206px;">
                <button type="button" class="btn btn-primary" id="res-submit" onclick="resolverSave()">Submit</button>
            </div>
        </div>
    </div>
</div>

<script>
async function resolverSave() {
    var btn = document.getElementById('res-submit');
    btn.disabled = true;
    try {
        var r = await apiRequest('/network/resolver', 'POST', {
            primary:   document.getElementById('res-primary').value.trim(),
            secondary: document.getElementById('res-secondary').value.trim(),
            tertiary:  document.getElementById('res-tertiary').value.trim()
        });
        toast(r.message || 'Resolver configuration saved');
    } catch (e) {
        toast(e.message, 'err');
    }
    btn.disabled = false;
}
</script>
