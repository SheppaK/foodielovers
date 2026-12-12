<section class="auth-card">
    <h1>Welcome back</h1>
    <p class="muted">Sign in to order, track, and keep your favourites.</p>
    <form method="post" action="<?= e(url('/login')) ?>" style="margin-top:16px">
        <?= csrf_field() ?>
        <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required value="<?= e((string) old('email')) ?>"><?= field_error('email') ?></div>
        <div class="field"><label for="password">Password</label><div class="password-wrap"><input id="password" type="password" name="password" required><button type="button" data-toggle-password aria-label="Show password">Show</button></div><?= field_error('password') ?></div>
        <label class="check"><input type="checkbox" name="remember" value="1"> Remember me on this device</label>
        <button class="btn btn-primary" style="width:100%;margin-top:14px" type="submit">Sign in</button>
    </form>
    <p style="margin-top:14px"><a href="<?= e(url('/forgot-password')) ?>">Forgot password</a></p>
    <p class="muted">New here? <a href="<?= e(url('/register')) ?>">Create an account</a></p>
</section>
