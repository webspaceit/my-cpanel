<div class="wm-toolbar">
    <h1 style="font-size:19px; font-weight:700; margin:0;">Compose</h1>
</div>

<?php if (isset($flash)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    toast(<?php echo json_encode($flash['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>, '<?php echo $flash['type'] === 'err' ? 'err' : 'ok'; ?>');
});
</script>
<?php endif; ?>

<form class="wm-compose" method="post" action="<?php echo $base; ?>/webmail/compose">
    <div class="row">
        <div>
            <label for="to">To</label>
            <input type="text" id="to" name="to" value="<?php echo htmlspecialchars($replyTo); ?>" placeholder="user@example.com" required>
        </div>
        <div>
            <label for="cc">Cc</label>
            <input type="text" id="cc" name="cc" placeholder="user@example.com">
        </div>
    </div>
    <div>
        <label for="subject">Subject</label>
        <input type="text" id="subject" name="subject" placeholder="Subject">
    </div>
    <div>
        <label for="body">Message</label>
        <textarea id="body" name="body"></textarea>
    </div>
    <div style="margin-top:18px; display:flex; gap:10px; align-items:center;">
        <button type="submit" class="btn btn-success">Send</button>
        <a class="btn btn-secondary" href="<?php echo $base; ?>/webmail/inbox">Cancel</a>
        <span style="color:var(--muted); font-size:13px; margin-left:auto;">From: <?php echo htmlspecialchars($from); ?></span>
    </div>
</form>