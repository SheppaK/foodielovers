<?php \App\Core\View::partial('components/account-nav'); ?>
<section class="card">
    <p class="greeting">Hi, <?= e($user['first_name']) ?></p>
    <h1>Your account</h1>
    <?php if (empty($user['email_verified_at'])): ?>
        <div class="notice error">
            <p>Verify your email before checkout.</p>
            <form method="post" action="<?= e(url('/email/resend')) ?>"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Resend link</button></form>
        </div>
    <?php endif; ?>
    <p class="muted"><?= e($user['email']) ?> · <?= e($user['phone'] ?? '') ?></p>
    <form method="post" action="<?= e(url('/logout')) ?>" style="margin-top:12px"><?= csrf_field() ?><button class="btn btn-ghost" type="submit">Sign out</button></form>
</section>
<section class="section">
    <div class="section-head"><h2>Recent orders</h2><a href="<?= e(url('/account/orders')) ?>">View all</a></div>
    <?php if (!$orders): ?><div class="card empty"><p>No orders yet.</p></div><?php else: ?>
        <?php foreach ($orders as $order): ?>
            <a class="card" style="display:block;margin-bottom:10px" href="<?= e(url('/account/orders/' . $order['order_number'])) ?>">
                <strong><?= e($order['order_number']) ?></strong>
                <span class="badge"><?= e(status_label($order['status'])) ?></span>
                <p class="small muted"><?= e(format_date($order['created_at'])) ?> · <?= e(money($order['total'])) ?></p>
            </a>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
