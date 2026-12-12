<section class="card">
    <h1><?= e(setting('business_name', 'Foodie Lovers')) ?></h1>
    <p><?= e(setting('business_address', '')) ?></p>
    <p><?= e(setting('contact_phone', '')) ?></p>
    <h2>Receipt <?= e($order['order_number']) ?></h2>
    <p><?= e(format_date($order['created_at'])) ?></p>
    <p><?= e($order['first_name'] . ' ' . $order['last_name']) ?> · <?= e($order['phone']) ?></p>
    <?php foreach ($items as $item): ?>
        <div class="money-line"><span><?= e($item['quantity'] . ' × ' . $item['product_name']) ?></span><span><?= e(money($item['line_total'])) ?></span></div>
    <?php endforeach; ?>
    <div class="money-line"><span>Delivery</span><span><?= e(money($order['delivery_fee'])) ?></span></div>
    <div class="money-line"><span>Discount</span><span>-<?= e(money($order['discount'])) ?></span></div>
    <div class="money-line total"><span>Total</span><span><?= e(money($order['total'])) ?></span></div>
    <p>Payment <?= e(payment_statuses()[$payment['status'] ?? 'pending'] ?? '') ?> via <?= e(payment_methods()[$order['payment_method']] ?? $order['payment_method']) ?></p>
    <button class="btn btn-primary no-print" type="button" onclick="window.print()">Print</button>
</section>
