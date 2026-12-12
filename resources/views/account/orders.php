<?php \App\Core\View::partial('components/account-nav'); ?>
<h1>Orders</h1>
<?php if (!$orders): ?><div class="card empty"><p>You have not ordered yet.</p><a class="btn btn-primary" href="<?= e(url('/menu')) ?>">Browse the menu</a></div><?php endif; ?>
<?php foreach ($orders as $order): ?>
    <a class="card" style="display:block;margin-top:10px" href="<?= e(url('/account/orders/' . $order['order_number'])) ?>">
        <strong><?= e($order['order_number']) ?></strong> <span class="badge"><?= e(status_label($order['status'])) ?></span>
        <p class="small muted"><?= e(format_date($order['created_at'])) ?> · <?= e(ucfirst($order['order_type'])) ?> · <?= e(money($order['total'])) ?></p>
    </a>
<?php endforeach; ?>
