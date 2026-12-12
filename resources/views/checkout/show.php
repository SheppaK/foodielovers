<div class="stepper" aria-label="Checkout progress"><span>Cart</span><span class="is-on">Details</span><span>Payment</span><span>Confirmation</span></div>
<h1>Checkout</h1>
<form class="split" style="margin-top:16px" method="post" action="<?= e(url('/checkout')) ?>">
    <?= csrf_field() ?>
    <div class="card">
        <h2>Contact</h2>
        <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div class="field"><label for="first_name">First name</label><input id="first_name" name="first_name" required value="<?= e((string) old('first_name', $user['first_name'] ?? '')) ?>"><?= field_error('first_name') ?></div>
            <div class="field"><label for="last_name">Last name</label><input id="last_name" name="last_name" required value="<?= e((string) old('last_name', $user['last_name'] ?? '')) ?>"><?= field_error('last_name') ?></div>
        </div>
        <div class="field"><label for="email">Email</label><input id="email" type="email" name="email" required value="<?= e((string) old('email', $user['email'] ?? '')) ?>"><?= field_error('email') ?></div>
        <div class="field"><label for="phone">Phone</label><input id="phone" name="phone" required value="<?= e((string) old('phone', $user['phone'] ?? '')) ?>"><?= field_error('phone') ?></div>
        <h2 style="margin:8px 0">Order type</h2>
        <div class="choice-row">
            <label class="choice"><input type="radio" name="order_type" value="delivery" <?= ($cart['order_type'] ?? 'delivery') === 'delivery' ? 'checked' : '' ?>><span>Delivery</span></label>
            <label class="choice"><input type="radio" name="order_type" value="collection" <?= ($cart['order_type'] ?? '') === 'collection' ? 'checked' : '' ?>><span>Collection</span></label>
        </div>
        <?php if ($addresses): ?>
            <div class="field" style="margin-top:12px"><label for="address_id">Saved address</label>
                <select id="address_id" name="address_id">
                    <option value="">Enter a new address</option>
                    <?php foreach ($addresses as $address): ?>
                        <option value="<?= e((string) $address['id']) ?>"><?= e($address['label'] . ' · ' . $address['address_line']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="field"><label for="address_line">Delivery address</label><input id="address_line" name="address_line" value="<?= e((string) old('address_line', $defaultAddress['address_line'] ?? '')) ?>"></div>
        <div class="row" style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <div class="field"><label for="city">City</label><input id="city" name="city" value="<?= e((string) old('city', $defaultAddress['city'] ?? '')) ?>"></div>
            <div class="field"><label for="area">Area</label><input id="area" name="area" value="<?= e((string) old('area', $defaultAddress['area'] ?? '')) ?>"></div>
        </div>
        <label class="check"><input type="checkbox" name="save_address" value="1"> Save this address</label>
        <div class="field"><label for="delivery_instructions">Delivery instructions</label><textarea id="delivery_instructions" name="delivery_instructions" maxlength="500"><?= e((string) old('delivery_instructions')) ?></textarea></div>
        <div class="field"><label for="preferred_time">Preferred time</label>
            <select id="preferred_time" name="preferred_time">
                <?php foreach ($slots as $slot): ?><option value="<?= e($slot['value']) ?>"><?= e($slot['label']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <h2>Payment</h2>
        <?php foreach ($methods as $key => $label): ?>
            <label class="pay-option choice"><input type="radio" name="payment_method" value="<?= e($key) ?>" <?= $key === array_key_first($methods) ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
        <?php endforeach; ?>
        <?php if (isset($methods['mobile_money'])): ?>
            <div id="momo-fields" hidden>
                <div class="field"><label for="momo_network">Network</label>
                    <select id="momo_network" name="momo_network">
                        <option value="mtn">MTN</option>
                        <option value="airtel">Airtel</option>
                        <option value="zamtel">Zamtel</option>
                    </select>
                </div>
                <div class="field"><label for="momo_phone">Mobile money number</label><input id="momo_phone" name="momo_phone" inputmode="tel" placeholder="0971234567" value="<?= e((string) old('momo_phone', $user['phone'] ?? '')) ?>"></div>
                <p class="small muted">You will get a prompt on this phone. Approve it to pay in kwacha.</p>
            </div>
        <?php endif; ?>
        <div class="field"><label for="notes">Order note</label><textarea id="notes" name="notes" maxlength="500"></textarea></div>
        <button class="btn btn-primary" type="submit">Place order</button>
    </div>
    <aside class="summary">
        <h2>Order summary</h2>
        <?php foreach ($cart['items'] as $item): if (empty($item['included'])) continue; ?>
            <div class="money-line"><span><?= e($item['quantity'] . ' × ' . $item['name']) ?></span><span><?= e(money($item['line_total'])) ?></span></div>
        <?php endforeach; ?>
        <hr class="sep">
        <div class="money-line"><span>Subtotal</span><span><?= e(money($cart['subtotal'])) ?></span></div>
        <div class="money-line"><span>Delivery</span><span><?= e(money($cart['delivery_fee'])) ?></span></div>
        <div class="money-line"><span>Discount</span><span>-<?= e(money($cart['discount'])) ?></span></div>
        <div class="money-line total"><span>Total</span><span><?= e(money($cart['total'])) ?></span></div>
        <p class="small muted">The total is calculated again when you place the order. Minimum order <?= e(money(setting('min_order_value', '0'))) ?>.</p>
    </aside>
</form>
