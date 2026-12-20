<?php
$senderEmail = trim((string)($_SESSION['panel_user']['email'] ?? ''));
if ($senderEmail === '') $senderEmail = trim((string)($_SESSION['panel_user']['username'] ?? 'root')) . '@' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
?>
<div class="page-head">
    <div>
        <h1>&#9993; Send Email To All Resellers</h1>
    </div>
</div>

<div class="panel">
    <div class="panel-head" style="background:var(--section-bg,#2c4235);color:#fff;"><strong>Send Email To All Resellers</strong></div>
    <div class="panel-body">
        <div class="form-row">
            <label style="font-weight:600;">Sender Email</label>
            <input type="email" id="em-sender" class="form-control" value="<?php echo htmlspecialchars($senderEmail); ?>">
        </div>
        <div class="form-row">
            <label style="font-weight:600;">Subject</label>
            <input type="text" id="em-subject" class="form-control" required>
        </div>
        <div class="form-row">
            <label style="font-weight:600;">Message Body</label>
            <textarea id="em-body" class="form-control" rows="7" required></textarea>
        </div>
        <div style="display:flex;justify-content:center;margin-top:16px;">
            <button type="button" class="btn btn-primary" onclick="sendEmailAll()">Send Email</button>
        </div>
    </div>
</div>

<script>
async function sendEmailAll() {
    var subject = document.getElementById('em-subject').value.trim();
    var body = document.getElementById('em-body').value.trim();
    if (!subject || !body) { alert('Subject and message body are required'); return; }
    if (!(await confirmDialog('Send this email to all resellers?'))) return;
    try {
        var j = await rApi('/api/resellers/email-all', 'POST', {
            sender: document.getElementById('em-sender').value.trim(),
            subject: subject,
            content: body
        });
        alert('Email sent to ' + j.sent + ' of ' + j.total + ' resellers.');
        document.getElementById('em-subject').value = '';
        document.getElementById('em-body').value = '';
    } catch (e) { alert(e.message); }
}
</script>
