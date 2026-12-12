<?php \App\Core\View::partial('components/account-nav'); ?>
<form class="card" method="post" action="<?= e(url('/account/password')) ?>">
    <?= csrf_field() ?>
    <h1>Password</h1>
    <div class="field"><label for="current_password">Current password</label><input id="current_password" type="password" name="current_password" required></div>
    <div class="field"><label for="password">New password</label><input id="password" type="password" name="password" required><?= field_error('password') ?></div>
    <div class="field"><label for="password_confirmation">Confirm new password</label><input id="password_confirmation" type="password" name="password_confirmation" required></div>
    <button class="btn btn-primary" type="submit">Update password</button>
</form>
