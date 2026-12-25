<?php
$s = $settings ?? ['mode' => 'block', 'countries' => []];
$countries = $countries ?? [];
$selected = $s['countries'] ?? [];
?>
<div class="page-head">
    <h1>&#9993; Filter incoming email by country</h1>
</div>
<div class="panel">
    <div class="panel-head">Country filter</div>
    <div class="panel-body">
        <form id="countryForm">
            <div class="form-row"><label>Mode</label>
                <select name="mode">
                    <option value="block" <?php echo (($s['mode'] ?? 'block') === 'block') ? 'selected' : ''; ?>>Block Selected</option>
                    <option value="allow" <?php echo (($s['mode'] ?? '') === 'allow') ? 'selected' : ''; ?>>Allow Selected</option>
                </select></div>
            <table class="data table-compact">
                <thead><tr><th>Country</th><th>Allowed</th></tr></thead>
                <tbody>
                <?php foreach ($countries as $c): ?>
                    <tr><td><?php echo e($c); ?></td>
                        <td><input type="checkbox" name="countries[]" value="<?php echo e($c); ?>" <?php echo in_array($c, $selected, true) ? 'checked' : ''; ?>></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top:12px;">
                <button type="button" class="btn btn-primary" onclick="saveCountry()">Save</button>
            </div>
        </form>
    </div>
</div>
<script>
function base() { return document.body.getAttribute('data-base') || ''; }
function csrfToken() { return document.querySelector('meta[name="csrf"]').getAttribute('content'); }
function saveCountry() {
    var form = document.getElementById('countryForm');
    var countries = [];
    form.querySelectorAll('input[name="countries[]"]:checked').forEach(function (c) { countries.push(c.value); });
    var payload = { mode: form.mode.value, countries: countries };
    fetch(base() + '/api/mail/filter-countries', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF': csrfToken() }, body: JSON.stringify(payload) })
        .then(function (r) { return r.json(); }).then(function (d) {
            if (d.success) toast('Saved', 'ok'); else toast(d.error || 'Failed', 'err');
        });
}
</script>