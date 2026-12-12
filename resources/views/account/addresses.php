<?php \App\Core\View::partial('components/account-nav'); ?>
<div class="split">
    <div>
        <h1>Addresses</h1>
        <?php foreach ($addresses as $address): ?>
            <article class="card" style="margin-top:10px">
                <strong><?= e($address['label']) ?></strong> <?php if ((int) $address['is_default']): ?><span class="badge green">Default</span><?php endif; ?>
                <p><?= e($address['recipient_name']) ?> · <?= e($address['phone']) ?></p>
                <p class="muted"><?= e($address['address_line'] . ', ' . $address['city']) ?></p>
                <div class="actions">
                    <?php if (!(int) $address['is_default']): ?>
                        <form method="post" action="<?= e(url('/account/addresses/' . $address['id'] . '/default')) ?>"><?= csrf_field() ?><button class="btn btn-dark" type="submit">Make default</button></form>
                    <?php endif; ?>
                    <form method="post" action="<?= e(url('/account/addresses/' . $address['id'] . '/delete')) ?>" data-confirm="Delete this address?"><?= csrf_field() ?><button class="btn btn-danger" type="submit">Delete</button></form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <form class="card" method="post" action="<?= e(url('/account/addresses')) ?>">
        <?= csrf_field() ?>
        <h2>Add address</h2>
        <div class="field"><label>Label</label><input name="label" required value="<?= e((string) old('label', 'Home')) ?>"></div>
        <div class="field"><label>Recipient</label><input name="recipient_name" required value="<?= e((string) old('recipient_name')) ?>"></div>
        <div class="field"><label>Phone</label><input name="phone" required value="<?= e((string) old('phone')) ?>"></div>
        <div class="field"><label>Address</label><input name="address_line" required value="<?= e((string) old('address_line')) ?>"></div>
        <div class="field"><label>City</label><input name="city" required value="<?= e((string) old('city')) ?>"></div>
        <div class="field"><label>Area</label><input name="area" value="<?= e((string) old('area')) ?>"></div>
        <label class="check"><input type="checkbox" name="is_default" value="1"> Default</label>
        <button class="btn btn-primary" type="submit">Save address</button>
    </form>
</div>
