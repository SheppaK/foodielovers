<section class="auth-card" style="width:min(680px,100%)">
    <h1>Install Foodie Lovers</h1>
    <p class="muted">This creates the database, loads the menu, and makes the first super administrator. It does not reuse a built-in password.</p>
    <?php if (!empty($error)): ?><div class="notice error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('/install')) ?>">
        <?= csrf_field() ?>
        <h2>Database</h2>
        <p class="small muted">On Hostinger, create the MySQL database in hPanel first. The host is <strong>localhost</strong>. Use the database name, username, and password from that screen. This installer will not create the database there.</p>
        <div class="field"><label>Host</label><input name="db_host" value="<?= e((string) old('db_host', 'localhost')) ?>"></div>
        <div class="field"><label>Port</label><input name="db_port" value="<?= e((string) old('db_port', '3306')) ?>"></div>
        <div class="field"><label>Database name</label><input name="db_name" required value="<?= e((string) old('db_name', 'foodie_lovers')) ?>"></div>
        <div class="field"><label>Username</label><input name="db_user" value="<?= e((string) old('db_user', 'root')) ?>"></div>
        <div class="field"><label>Password</label><input name="db_pass" type="password" value=""></div>
        <h2>Super administrator</h2>
        <div class="field"><label>First name</label><input name="admin_first" required value="<?= e((string) old('admin_first')) ?>"></div>
        <div class="field"><label>Last name</label><input name="admin_last" required value="<?= e((string) old('admin_last')) ?>"></div>
        <div class="field"><label>Email</label><input name="admin_email" type="email" required value="<?= e((string) old('admin_email')) ?>"></div>
        <div class="field"><label>Phone</label><input name="admin_phone" required value="<?= e((string) old('admin_phone')) ?>"></div>
        <div class="field"><label>Password</label><input name="admin_password" type="password" required></div>
        <div class="field"><label>Confirm password</label><input name="admin_password_confirmation" type="password" required></div>
        <h2>Store</h2>
        <div class="field"><label>Business name</label><input name="business_name" value="<?= e((string) old('business_name', 'Foodie Lovers')) ?>"></div>
        <div class="field"><label>Public URL</label><input name="app_url" value="<?= e((string) old('app_url', $suggestedUrl ?? 'http://localhost/foodieLovers')) ?>"></div>
        <label class="check"><input type="checkbox" name="seed_demo" value="1" checked> Load demo menu, staff, and sample orders</label>
        <p class="small muted">Demo accounts use a password shown once on the next screen. Change or remove them before a public launch. Mail defaults to the log driver so XAMPP can run without SMTP.</p>
        <button class="btn btn-primary" type="submit">Install</button>
    </form>
</section>
