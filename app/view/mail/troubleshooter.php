<?php $result = $result ?? ''; ?>
<div class="page-head">
    <h1>&#9993; Email Troubleshooter</h1>
</div>
<div class="panel">
    <div class="panel-head">Troubleshoot email delivery</div>
    <div class="panel-body">
        <form method="GET" action="">
            <div class="form-row"><label>Email address</label>
                <input type="email" name="email" value="<?php echo e($_GET['email'] ?? ''); ?>" placeholder="user@example.com"></div>
            <div style="margin-top:12px;">
                <button type="submit" class="btn btn-primary">Submit</button>
            </div>
        </form>
        <?php if ($result !== ''): ?>
        <div class="alert" style="margin-top:12px;"><?php echo $result; ?></div>
        <?php endif; ?>
    </div>
</div>