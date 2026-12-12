<section class="auth-card">
    <h1>Reset password</h1>
    <p class="muted">Enter the email on your account. If it matches, we send a one-hour link.</p>
    <form method="post" action="<?= e(url('/forgot-password')) ?>" style="margin-top:16px">
        <?= csrf_field() ?>
        <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required value="<?= e((string) old('email')) ?>"></div>
        <button class="btn btn-primary" type="submit">Send reset link</button>
    </form>
</section>
