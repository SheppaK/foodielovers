<section class="auth-card">
    <h1>Choose a new password</h1>
    <form method="post" action="<?= e(url('/reset-password')) ?>" style="margin-top:16px">
        <?= csrf_field() ?>
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <div class="field"><label for="password">New password</label><input id="password" type="password" name="password" required><?= field_error('password') ?></div>
        <div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" required></div>
        <button class="btn btn-primary" type="submit">Update password</button>
    </form>
</section>
