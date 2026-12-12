<form method="post" action="<?= e(url('/admin/orders')) ?>">
    <?= csrf_field() ?>
    <div class="split">
        <div class="card">
            <h2>Dishes</h2>
            <?php foreach ($products as $product): if ((int) $product['is_available'] !== 1) continue; ?>
                <label class="money-line"><span><?= e($product['name']) ?> · <?= e(money($product['price'])) ?></span><input style="width:70px" type="number" min="0" max="20" name="qty[<?= e((string) $product['id']) ?>]" value="0"></label>
            <?php endforeach; ?>
        </div>
        <div class="card">
            <h2>Customer</h2>
            <div class="field"><label>First name</label><input name="first_name" required></div>
            <div class="field"><label>Last name</label><input name="last_name" required></div>
            <div class="field"><label>Email</label><input type="email" name="email" required></div>
            <div class="field"><label>Phone</label><input name="phone" required></div>
            <div class="field"><label>Type</label><select name="order_type"><option value="collection">Collection</option><option value="delivery">Delivery</option></select></div>
            <div class="field"><label>Address</label><input name="address_line"></div>
            <div class="field"><label>City</label><input name="city"></div>
            <div class="field"><label>Payment</label><select name="payment_method"><?php foreach ($methods as $key => $label): ?><option value="<?= e($key) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
            <?php if (hasPermission('payments.confirm')): ?><label class="check"><input type="checkbox" name="mark_paid" value="1"> Mark paid now (cash received)</label><?php endif; ?>
            <button class="btn btn-primary" type="submit">Create order</button>
        </div>
    </div>
</form>
