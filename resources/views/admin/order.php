<p class="kicker"><?= e($order['order_number']) ?></p>
<h2 style="margin-bottom:8px"><?= e(status_label($order['status'])) ?> · <?= e(money($order['total'])) ?></h2>
<p><?= e($order['first_name'] . ' ' . $order['last_name']) ?> · <?= e($order['email']) ?> · <?= e($order['phone']) ?></p>
<p class="muted"><?= e(ucfirst($order['order_type'])) ?><?php if ($order['address_line']): ?> · <?= e($order['address_line'] . ', ' . $order['city']) ?><?php endif; ?></p>
<?php \App\Core\View::partial('components/timeline', ['order' => $order, 'history' => $history]); ?>
<?php foreach ($items as $item): ?>
    <div class="money-line"><span><?= e($item['quantity'] . ' × ' . $item['product_name']) ?></span><span><?= e(money($item['line_total'])) ?></span></div>
    <?php foreach ($item['options'] as $option): ?><p class="small muted"><?= e($option['option_name'] . ': ' . $option['value_name']) ?> (<?= e(money($option['price_delta'])) ?>)</p><?php endforeach; ?>
<?php endforeach; ?>
<div class="actions" style="margin-top:12px">
    <?php if (hasPermission('receipts.print')): ?><a class="btn btn-dark" href="<?= e(url('/admin/orders/' . $order['id'] . '/receipt')) ?>">Print receipt</a><?php endif; ?>
</div>
<?php if ($transitions): ?>
<form class="card" style="margin-top:12px" method="post" action="<?= e(url('/admin/orders/' . $order['id'] . '/status')) ?>">
    <?= csrf_field() ?>
    <h2>Update status</h2>
    <div class="field"><label>Next status</label><select name="status"><?php foreach ($transitions as $status): ?><option value="<?= e($status) ?>"><?= e(status_label($status)) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Note</label><input name="note"></div>
    <button class="btn btn-primary" type="submit">Update</button>
</form>
<?php endif; ?>
<?php if ($drivers && $order['order_type'] === 'delivery'): ?>
<form class="card" style="margin-top:12px" method="post" action="<?= e(url('/admin/orders/' . $order['id'] . '/assign')) ?>">
    <?= csrf_field() ?>
    <h2>Assign delivery</h2>
    <div class="field"><label>Driver</label><select name="driver_id"><?php foreach ($drivers as $driver): ?><option value="<?= e((string) $driver['id']) ?>" <?= (int) ($assignment['driver_id'] ?? 0) === (int) $driver['id'] ? 'selected' : '' ?>><?= e($driver['first_name'] . ' ' . $driver['last_name']) ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-dark" type="submit">Assign</button>
</form>
<?php endif; ?>
<?php if ($payment && (hasPermission('payments.confirm') || hasPermission('payments.refund'))): ?>
<form class="card" style="margin-top:12px" method="post" action="<?= e(url('/admin/orders/' . $order['id'] . '/payment')) ?>">
    <?= csrf_field() ?>
    <h2>Payment · <?= e(payment_statuses()[$payment['status']] ?? $payment['status']) ?></h2>
    <div class="field"><label>Status</label><select name="status"><option value="paid">Paid</option><option value="failed">Failed</option><option value="refunded">Refunded</option><option value="partially_refunded">Partially refunded</option></select></div>
    <div class="field"><label>Reference</label><input name="reference" placeholder="Receipt or gateway id"></div>
    <button class="btn btn-primary" type="submit">Save payment</button>
</form>
<?php endif; ?>
