<?php if (hasPermission('orders.create')): ?><p><a class="btn btn-primary" href="<?= e(url('/admin/orders/create')) ?>">Counter order</a></p><?php endif; ?>
<form class="filters" method="get">
    <div class="field"><label>Search</label><input name="q" value="<?= e($filters['q'] ?? '') ?>"></div>
    <div class="field"><label>Status</label><select name="status"><option value="">Any</option><?php foreach (order_statuses() as $key => $label): ?><option value="<?= e($key) ?>" <?= ($filters['status'] ?? '') === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($filters['from'] ?? '') ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($filters['to'] ?? '') ?>"></div>
    <button class="btn btn-primary" type="submit">Filter</button>
</form>
<div class="table-wrap"><table><thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Total</th><th>Payment</th></tr></thead><tbody>
<?php foreach ($orders as $order): ?>
    <tr>
        <td><a href="<?= e(url('/admin/orders/' . $order['id'])) ?>"><?= e($order['order_number']) ?></a><br><span class="small muted"><?= e(format_date($order['created_at'])) ?></span></td>
        <td><?= e($order['first_name'] . ' ' . $order['last_name']) ?><br><span class="small muted"><?= e($order['phone']) ?></span></td>
        <td><?= e(status_label($order['status'])) ?></td>
        <td><?= e(money($order['total'])) ?></td>
        <td><?= e($order['payment_status'] ?? '') ?></td>
    </tr>
<?php endforeach; ?>
</tbody></table></div>
