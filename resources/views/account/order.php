<?php \App\Core\View::partial('components/account-nav'); ?>
<section class="card">
    <p class="kicker"><?= e($order['order_number']) ?></p>
    <h1><?= e(status_label($order['status'])) ?></h1>
    <p class="muted"><?= e(format_date($order['created_at'])) ?> · <?= e(ucfirst($order['order_type'])) ?> · <?= e($order['preferred_time']) ?></p>
    <?php if ($order['address_line']): ?><p><?= e($order['address_line'] . ', ' . $order['city']) ?></p><?php endif; ?>
    <?php \App\Core\View::partial('components/timeline', ['order' => $order, 'history' => $history]); ?>
    <?php foreach ($items as $item): ?>
        <div class="money-line"><span><?= e($item['quantity'] . ' × ' . $item['product_name']) ?></span><span><?= e(money($item['line_total'])) ?></span></div>
        <?php if ($order['status'] === 'delivered' && $item['product_id'] && !in_array((int) $item['product_id'], $reviewed, true)): ?>
            <form method="post" action="<?= e(url('/reviews')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= e((string) $item['product_id']) ?>">
                <div class="field"><label>Rating</label><select name="rating"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= $i ?></option><?php endfor; ?></select></div>
                <div class="field"><label>Review</label><textarea name="comment" required minlength="8"></textarea></div>
                <button class="btn btn-dark" type="submit">Review <?= e($item['product_name']) ?></button>
            </form>
        <?php endif; ?>
    <?php endforeach; ?>
    <div class="money-line total"><span>Total</span><span><?= e(money($order['total'])) ?></span></div>
    <p class="small muted">Payment <?= e(payment_statuses()[$payment['status'] ?? 'pending'] ?? '') ?></p>
</section>
