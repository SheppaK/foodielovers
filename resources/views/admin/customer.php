<section class="card">
    <h2><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></h2>
    <p><?= e($customer['email']) ?> · <?= e($customer['phone'] ?? '') ?></p>
    <p class="muted">Roles: <?= e(implode(', ', $customer['roles'])) ?> · <?= e($customer['status']) ?></p>
    <?php if (hasPermission('users.suspend') && (int) $customer['id'] !== (int) (\App\Core\Auth::id())): ?>
        <form method="post" action="<?= e(url('/admin/customers/' . $customer['id'] . '/status')) ?>"><?= csrf_field() ?>
            <input type="hidden" name="status" value="<?= $customer['status'] === 'active' ? 'suspended' : 'active' ?>">
            <button class="btn btn-dark" type="submit"><?= $customer['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></button>
        </form>
    <?php endif; ?>
</section>
<h2 style="margin-top:16px">Orders</h2>
<?php foreach ($orders as $order): ?><p><a href="<?= e(url('/admin/orders/' . $order['id'])) ?>"><?= e($order['order_number']) ?></a> · <?= e(status_label($order['status'])) ?> · <?= e(money($order['total'])) ?></p><?php endforeach; ?>
