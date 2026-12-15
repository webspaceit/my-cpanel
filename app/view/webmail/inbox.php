<div class="wm-toolbar">
    <h1 style="font-size:19px; font-weight:700; margin:0;"><?php echo htmlspecialchars($folder); ?></h1>
</div>

<?php if (isset($flash) || (isset($error) && $error)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    <?php if (isset($flash)): ?>toast(<?php echo json_encode($flash['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, '<?php echo $flash['type'] === 'err' ? 'err' : 'ok'; ?>');
    <?php endif; ?>
    <?php if (isset($error) && $error): ?>toast(<?php echo json_encode($error, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, 'err');<?php endif; ?>
});
</script>
<?php endif; ?>

<?php if (empty($messages)): ?>
    <div class="empty-state">
        <div style="font-size:44px; margin-bottom:12px;">&#128236;</div>
        This folder is empty.
    </div>
<?php else: ?>
    <table class="wm-table">
        <thead>
            <tr>
                <th style="width:30px;"></th>
                <th style="width:30%;">From</th>
                <th>Subject</th>
                <th style="text-align:right;">Date</th>
                <th style="width:70px; text-align:right;">&nbsp;</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($messages as $msg): ?>
            <tr class="<?php echo empty($msg['seen']) ? 'wm-unread' : ''; ?>">
                <td><?php echo empty($msg['seen']) ? '<span class="wm-dot"></span>' : ''; ?></td>
                <td class="from"><?php echo htmlspecialchars($msg['from']); ?></td>
                <td class="subj">
                    <a class="wm-subject" href="<?php echo $base; ?>/webmail/read?folder=<?php echo urlencode($folder); ?>&amp;uid=<?php echo $msg['uid']; ?>">
                        <?php echo htmlspecialchars($msg['subject']); ?>
                    </a>
                </td>
                <td style="text-align:right; color:var(--muted); white-space:nowrap;"><?php echo htmlspecialchars($msg['date']); ?></td>
                <td style="text-align:right;">
                    <form method="post" action="<?php echo $base; ?>/webmail/delete" onsubmit="return confirm('Delete this message?')" style="margin:0;">
                        <input type="hidden" name="folder" value="<?php echo htmlspecialchars($folder); ?>">
                        <input type="hidden" name="uid" value="<?php echo $msg['uid']; ?>">
                        <button class="btn btn-danger btn-sm">&#128465;</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>