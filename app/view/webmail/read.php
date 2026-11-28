<div class="wm-toolbar">
    <a class="btn btn-secondary" href="<?php echo $base; ?>/webmail/inbox?folder=<?php echo urlencode($folder); ?>">&larr; Back to <?php echo htmlspecialchars($folder); ?></a>
    <a class="btn btn-primary" href="<?php echo $base; ?>/webmail/compose?to=<?php echo urlencode($message['from']); ?>">Reply</a>
    <form method="post" action="<?php echo $base; ?>/webmail/delete" onsubmit="return confirm('Delete this message?')" style="margin:0;">
        <input type="hidden" name="folder" value="<?php echo htmlspecialchars($folder); ?>">
        <input type="hidden" name="uid" value="<?php echo $message['uid']; ?>">
        <button type="submit" class="btn btn-danger">Delete</button>
    </form>
    <?php if (isset($flash)): ?>
        <span class="wm-flash <?php echo $flash['type']; ?>" style="margin:0 0 0 10px;"><?php echo htmlspecialchars($flash['msg']); ?></span>
    <?php endif; ?>
</div>

<div class="wm-message">
    <div class="wm-message-head">
        <div class="wm-message-subject"><?php echo htmlspecialchars($message['subject']); ?></div>
        <div class="wm-message-meta">
            <span><span class="key">From:</span> <?php echo htmlspecialchars($message['from']); ?></span>
            <span><span class="key">To:</span> <?php echo htmlspecialchars($message['to'] ?? 'me'); ?></span>
            <span><span class="key">Date:</span> <?php echo htmlspecialchars($message['date']); ?></span>
        </div>
    </div>
    <div class="wm-message-body"><?php echo htmlspecialchars($message['body'] ?? ''); ?></div>
</div>