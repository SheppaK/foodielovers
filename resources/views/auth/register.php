<section class="auth-card">
    <h1>Create your account</h1>
    <p class="muted">It takes a minute. We will email you a confirmation link.</p>
    <form method="post" action="<?= e(url('/register')) ?>" style="margin-top:16px">
        <?= csrf_field() ?>
        <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Company<input name="company" tabindex="-1" autocomplete="off"></label></div>
        <div class="field"><label for="first_name">First name</label><input id="first_name" name="first_name" required value="<?= e((string) old('first_name')) ?>"><?= field_error('first_name') ?></div>
        <div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" required value="<?= e((string) old('last_name')) ?>"><?= field_error('last_name') ?></div>
        <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required value="<?= e((string) old('email')) ?>"><?= field_error('email') ?></div>
        <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" required value="<?= e((string) old('phone')) ?>"><?= field_error('phone') ?></div>
        <div class="field"><label for="password">Password</label><div class="password-wrap"><input id="password" type="password" name="password" required><button type="button" data-toggle-password aria-label="Show password">Show</button></div><?= field_error('password') ?></div>
        <div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" required><?= field_error('password_confirmation') ?></div>
        <button class="btn btn-primary" type="submit">Create account</button>
    </form>
    <p class="muted" style="margin-top:12px">Already registered? <a href="<?= e(url('/login')) ?>">Sign in</a></p>
</section>
