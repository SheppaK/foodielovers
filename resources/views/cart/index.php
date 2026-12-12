<h1>Your cart</h1>
<?php if (!$cart['items']): ?>
    <div class="card empty" style="margin-top:16px"><i class="fa-solid fa-bag-shopping"></i><h2>The bag is empty</h2><p class="muted">The menu is the fun part.</p><a class="btn btn-primary" href="<?= e(url('/menu')) ?>">Browse food</a></div>
<?php else: ?>
<div class="split" style="margin-top:16px">
    <div>
        <?php foreach ($cart['warnings'] as $warning): ?><div class="notice error"><?= e($warning) ?></div><?php endforeach; ?>
        <?php foreach ($cart['items'] as $item): ?>
            <article class="cart-item">
                <img src="<?= e($item['image_url']) ?>" alt="">
                <div>
                    <div class="product-row">
                        <h2 style="font-size:1rem"><a href="<?= e(url('/product/' . $item['slug'])) ?>"><?= e($item['name']) ?></a></h2>
                        <strong><?= !empty($item['included']) ? e(money($item['line_total'])) : '—' ?></strong>
                    </div>
                    <?php foreach ($item['options'] as $option): ?>
                        <p class="small muted"><?= e($option['option_name'] ?? $option['name'] ?? '') ?>: <?= e($option['value_name'] ?? '') ?></p>
                    <?php endforeach; ?>
                    <?php if (!empty($item['special_instructions'])): ?><p class="small muted">Note: <?= e($item['special_instructions']) ?></p><?php endif; ?>
                    <?php if (!empty($item['warning'])): ?><p class="field-error"><?= e($item['warning']) ?></p><?php endif; ?>
                    <div class="actions" style="margin-top:8px">
                        <form method="post" action="<?= e(url('/cart/update')) ?>" class="qty" data-qty>
                            <?= csrf_field() ?>
                            <input type="hidden" name="item_id" value="<?= e((string) $item['id']) ?>">
                            <button type="button" data-dir="-1" aria-label="Decrease">−</button>
                            <input name="quantity" type="number" min="0" max="20" value="<?= e((string) $item['quantity']) ?>">
                            <button type="button" data-dir="1" aria-label="Increase">+</button>
                            <button class="btn btn-dark" type="submit">Update</button>
                        </form>
                        <form method="post" action="<?= e(url('/cart/remove')) ?>" data-confirm="Remove this item?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="item_id" value="<?= e((string) $item['id']) ?>">
                            <button class="btn btn-danger" type="submit">Remove</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <aside class="summary">
        <h2>Summary</h2>
        <form method="post" action="<?= e(url('/cart/order-type')) ?>" class="choice-row" style="margin:12px 0">
            <?= csrf_field() ?>
            <button class="btn <?= $cart['order_type'] === 'delivery' ? 'btn-primary' : 'btn-dark' ?>" name="order_type" value="delivery" type="submit">Delivery</button>
            <button class="btn <?= $cart['order_type'] === 'collection' ? 'btn-primary' : 'btn-dark' ?>" name="order_type" value="collection" type="submit">Collection</button>
        </form>
        <div class="money-line"><span>Subtotal</span><span><?= e(money($cart['subtotal'])) ?></span></div>
        <div class="money-line"><span>Delivery</span><span><?= e(money($cart['delivery_fee'])) ?></span></div>
        <div class="money-line"><span>Discount</span><span>-<?= e(money($cart['discount'])) ?></span></div>
        <div class="money-line total"><span>Total</span><span><?= e(money($cart['total'])) ?></span></div>
        <form method="post" action="<?= e(url('/cart/coupon')) ?>" style="margin-top:12px">
            <?= csrf_field() ?>
            <div class="field"><label for="code">Coupon</label><input id="code" name="code" placeholder="SPICY20" value="<?= e((string) ($cart['cart']['coupon_code'] ?? '')) ?>"></div>
            <div class="actions">
                <button class="btn btn-dark" type="submit">Apply</button>
            </div>
        </form>
        <?php if (!empty($cart['cart']['coupon_code'])): ?>
            <form method="post" action="<?= e(url('/cart/coupon/remove')) ?>"><?= csrf_field() ?><button class="btn btn-ghost" type="submit">Remove coupon</button></form>
        <?php endif; ?>
        <a class="btn btn-primary" style="width:100%;margin-top:12px" href="<?= e(url('/checkout')) ?>">Checkout</a>
        <p class="small muted" style="margin-top:8px">Prices are checked again on the server before the order is saved.</p>
    </aside>
</div>
<?php endif; ?>
