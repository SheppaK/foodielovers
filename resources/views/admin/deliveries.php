<?php foreach ($orders as $order): ?>
    <article class="card" style="margin-bottom:10px">
        <strong><?= e($order['order_number']) ?></strong> <span class="badge"><?= e(status_label($order['status'])) ?></span>
        <p><?= e($order['address_line'] . ', ' . $order['city']) ?></p>
        <p><?= e($order['first_name'] . ' ' . $order['last_name']) ?> · <a href="tel:<?= e($order['phone']) ?>"><?= e($order['phone']) ?></a></p>
        <?php if (hasPermission('delivery.update') && !in_array($order['status'], ['delivered', 'cancelled'], true)): ?>
            <form method="post" action="<?= e(url('/admin/deliveries/' . $order['id'] . '/status')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="status" value="<?= $order['status'] === 'out_for_delivery' ? 'delivered' : 'out_for_delivery' ?>">
                <button class="btn btn-primary" type="submit"><?= $order['status'] === 'out_for_delivery' ? 'Mark delivered' : 'Mark out for delivery' ?></button>
            </form>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
<?php if (!$orders): ?><div class="card empty"><p>No deliveries assigned.</p></div><?php endif; ?>
