<?php
$news = $news ?? [];
$tabs = [
    'global_enduser'    => ['label' => 'Global Enduser News', 'desc' => 'This text will be shown on the dashboard of all user(s). This is also displayed to reseller(s) in their enduser panel'],
    'global_reseller'   => ['label' => 'Global Reseller News', 'desc' => 'This text will be shown on the dashboard of all reseller(s).'],
    'reseller_customer' => ['label' => 'Reseller Customer News', 'desc' => 'This text will be shown on the dashboard of customers of all reseller(s).'],
    'owner'             => ['label' => 'Owner News', 'desc' => 'This text will be shown on the dashboard of the server owner(s).'],
];
$alerts = ['None', 'Information', 'Warning', 'Danger'];
$first = true;
?>
<div class="page-head">
    <h1>&#128240; News</h1>
</div>

<div class="panel">
    <div class="panel-body">
        <div class="tabs" style="margin-top:0;">
            <?php foreach ($tabs as $key => $t): ?>
            <a href="#" class="<?php echo $first ? 'active' : ''; ?>" id="news-tab-<?php echo e($key); ?>" onclick="return showNewsTab('<?php echo e($key); ?>', this)"><?php echo e($t['label']); ?></a>
            <?php $first = false; endforeach; ?>
        </div>
    </div>
</div>

<?php $first = true; foreach ($tabs as $key => $t): $cur = $news[$key] ?? ['text' => '', 'alert' => 'None', 'updated' => '']; ?>
<div class="panel news-pane" id="news-pane-<?php echo e($key); ?>" style="<?php echo $first ? '' : 'display:none;'; ?>">
    <div class="panel-body">
        <p style="font-size:13px;margin-bottom:16px;"><?php echo e($t['desc']); ?></p>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
            <label style="margin:0;font-weight:600;white-space:nowrap;">Select alert type :-</label>
            <select id="news-alert-<?php echo e($key); ?>" style="flex:1;max-width:520px;">
                <?php foreach ($alerts as $a): ?>
                <option value="<?php echo e($a); ?>" <?php echo ($cur['alert'] ?? 'None') === $a ? 'selected' : ''; ?>><?php echo e($a); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <textarea id="news-text-<?php echo e($key); ?>" rows="9" style="width:100%;" placeholder="Write the news text here..."><?php echo e($cur['text'] ?? ''); ?></textarea>
        <div style="text-align:center;margin-top:16px;">
            <button class="btn btn-primary" onclick="saveNews('<?php echo e($key); ?>', this)">Save News</button>
        </div>
        <?php if (!empty($cur['updated'])): ?>
        <p class="muted" style="font-size:12px;text-align:center;margin-top:10px;">Last updated : <?php echo e(date('F j, Y, g:i a', strtotime($cur['updated']))); ?></p>
        <?php endif; ?>
    </div>
</div>
<?php $first = false; endforeach; ?>

<script>
function showNewsTab(tab, el) {
    document.querySelectorAll('.news-pane').forEach(function (p) { p.style.display = 'none'; });
    document.querySelectorAll('[id^="news-tab-"]').forEach(function (a) { a.classList.remove('active'); });
    var pane = document.getElementById('news-pane-' + tab);
    if (pane) pane.style.display = '';
    if (el) el.classList.add('active');
    return false;
}
function saveNews(tab, btn) {
    btn.disabled = true;
    apiRequest('/api/server/news', 'POST', {
        tab: tab,
        alert: document.getElementById('news-alert-' + tab).value,
        text: document.getElementById('news-text-' + tab).value
    }).then(r => { toast(r.message || 'News saved'); setTimeout(() => location.reload(), 500); })
      .catch(e => { toast(e.message, 'err'); btn.disabled = false; });
}
</script>
