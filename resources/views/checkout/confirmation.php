<div class="stepper"><span>Cart</span><span>Details</span><span>Payment</span><span class="is-on">Confirmation</span></div>
<section class="card" style="margin-top:12px">
    <p class="kicker">Order <?= e($order['order_number']) ?></p>
    <h1><?= e(status_label($order['status'])) ?></h1>
    <p class="muted">A copy was sent to <?= e($order['email']) ?>. Keep this reference if you need to ask about the order.</p>
    <?php \App\Core\View::partial('components/timeline', ['order' => $order, 'history' => $history]); ?>
    <h2>Items</h2>
    <?php foreach ($items as $item): ?>
        <div class="money-line"><span><?= e($item['quantity'] . ' × ' . $item['product_name']) ?></span><span><?= e(money($item['line_total'])) ?></span></div>
        <?php foreach ($item['options'] as $option): ?><p class="small muted"><?= e($option['option_name'] . ': ' . $option['value_name']) ?></p><?php endforeach; ?>
    <?php endforeach; ?>
    <hr class="sep">
    <div class="money-line"><span>Subtotal</span><span><?= e(money($order['subtotal'])) ?></span></div>
    <div class="money-line"><span>Delivery</span><span><?= e(money($order['delivery_fee'])) ?></span></div>
    <div class="money-line"><span>Discount</span><span>-<?= e(money($order['discount'])) ?></span></div>
    <div class="money-line total"><span>Total</span><span><?= e(money($order['total'])) ?></span></div>
    <p>Payment: <?= e(payment_methods()[$order['payment_method']] ?? $order['payment_method']) ?> · <?= e(payment_statuses()[$payment['status'] ?? 'pending'] ?? '') ?></p>
    <?php
        $gatewayNote = [];
        if (is_array($payment)) {
            $gatewayNote = json_decode((string) ($payment['gateway_payload'] ?? ''), true) ?: [];
        }
    ?>
    <?php
        $promptSent = is_array($payment)
            && ($payment['status'] ?? '') === 'pending'
            && strtolower((string) ($gatewayNote['remote_status'] ?? '')) !== 'failed'
            && (($gatewayNote['token'] ?? '') !== '' || ($gatewayNote['transactionId'] ?? '') !== '');
    ?>
    <?php if (($gatewayNote['message'] ?? '') !== '' && !$promptSent): ?>
        <p class="muted">KC Pay: <?= e((string) $gatewayNote['message']) ?>. No prompt was sent to the phone.</p>
    <?php endif; ?>
    <?php if (($order['payment_method'] ?? '') === 'mobile_money' && $promptSent): ?>
        <p class="muted">Approve the mobile-money prompt<?= ($gatewayNote['phone'] ?? '') !== '' ? ' on ' . e((string) $gatewayNote['phone']) : '' ?>, then check again.</p>
        <form method="post" action="<?= e(url('/order/' . $order['order_number'] . '/kcpay-status')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e((string) ($order['tracking_token'] ?? '')) ?>">
            <button class="btn btn-primary" type="submit">Check payment</button>
        </form>
    <?php endif; ?>
    <?php if (($order['payment_method'] ?? '') === 'flutterwave' && ($payment['status'] ?? '') === 'pending' && !empty($payLink)): ?>
        <a class="btn btn-primary" href="<?= e($payLink) ?>">Continue to payment</a>
    <?php endif; ?>
</section>
