<?php \App\Core\View::partial('components/account-nav'); ?>
<form class="card" method="post" action="<?= e(url('/account/settings')) ?>">
    <?= csrf_field() ?>
    <h1>Settings</h1>
    <label class="check"><input type="checkbox" name="notify_email" value="1" <?= (int) $user['notify_email'] === 1 ? 'checked' : '' ?>> Email me about orders and account changes</label>
    <p class="small muted" style="margin:10px 0">In-app notifications stay on either way.</p>
    <button class="btn btn-primary" type="submit">Save settings</button>
</form>
