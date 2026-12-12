<section class="auth-card">
    <h1>Foodie Lovers is ready</h1>
    <p>Super administrator: <strong><?= e($result['admin_email']) ?></strong></p>
    <p class="muted">The password is the one you just chose. It is not stored in the source code.</p>
    <?php if (!empty($result['demo'])): ?>
        <div class="notice">
            <p>Demo password for the sample accounts: <strong><?= e($result['demo_password']) ?></strong></p>
            <p class="small">alex.rivera@foodielovers.test · mina.owens@foodielovers.test · jordan.blake@foodielovers.test · sam.patel@foodielovers.test · riley.chen@foodielovers.test · taylor.brooks@foodielovers.test</p>
        </div>
    <?php endif; ?>
    <a class="btn btn-primary" href="<?= e(url('/')) ?>">Open the store</a>
</section>
