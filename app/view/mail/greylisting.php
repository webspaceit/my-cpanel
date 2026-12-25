<?php $s = $settings ?? ['enabled' => false]; ?>
<div class="page-head">
    <h1>&#9993; Greylisting</h1>
</div>
<div class="panel">
    <div class="panel-head">Greylisting</div>
    <div class="panel-body">
        <form id="greyForm">
            <div class="form-row"><label>Greylisting</label>
                <label><input type="checkbox" name="enabled" <?php echo !empty($s['enabled']) ? 'checked' : ''; ?>> Enable</label></div>
            <div style="margin-top:12px;">
                <button type="button" class="btn btn-primary" onclick="saveGrey()">Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
function saveGrey() {
    var enabled = document.querySelector('input[name="enabled"]').checked;
    fetch(base() + '/api/mail/greylisting', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify({ enabled: enabled }) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) toast('Saved', 'ok'); else toast(d.error || 'Failed', 'err');
        });
}
</script>