<div class="table-wrap"><table><thead><tr><th>Code</th><th>Offer</th><th>Active</th><th></th></tr></thead><tbody>
<?php foreach ($coupons as $coupon): ?>
<tr>
    <td><?= e($coupon['code']) ?></td>
    <td><?= e($coupon['type'] === 'percent' ? rtrim(rtrim($coupon['value'], '0'), '.') . '%' : money($coupon['value'])) ?> off <?= e($coupon['applies_to']) ?></td>
    <td><?= (int) $coupon['is_active'] ? 'Yes' : 'No' ?></td>
    <td class="actions">
        <a class="btn btn-dark" href="<?= e(url('/admin/promotions?edit=' . $coupon['id'])) ?>">Edit</a>
        <form method="post" action="<?= e(url('/admin/promotions/' . $coupon['id'] . '/delete')) ?>"><?= csrf_field() ?><button class="btn btn-danger" type="submit">Disable</button></form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<form class="card" style="margin-top:16px" method="post" action="<?= e(url('/admin/promotions')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e((string) ($edit['id'] ?? '')) ?>">
    <h2><?= $edit ? 'Edit promotion' : 'New promotion' ?></h2>
    <div class="field"><label>Code</label><input name="code" required value="<?= e($edit['code'] ?? '') ?>"></div>
    <div class="field"><label>Description</label><input name="description" value="<?= e($edit['description'] ?? '') ?>"></div>
    <div class="field"><label>Type</label><select name="type"><option value="percent">Percent</option><option value="fixed" <?= ($edit['type'] ?? '') === 'fixed' ? 'selected' : '' ?>>Fixed</option></select></div>
    <div class="field"><label>Applies to</label><select name="applies_to"><option value="order">Order</option><option value="delivery" <?= ($edit['applies_to'] ?? '') === 'delivery' ? 'selected' : '' ?>>Delivery</option></select></div>
    <div class="field"><label>Value</label><input name="value" required value="<?= e((string) ($edit['value'] ?? '')) ?>"></div>
    <div class="field"><label>Minimum order</label><input name="min_order" value="<?= e((string) ($edit['min_order'] ?? '0')) ?>"></div>
    <div class="field"><label>Usage limit</label><input name="usage_limit" value="<?= e((string) ($edit['usage_limit'] ?? '')) ?>"></div>
    <div class="field"><label>Per customer</label><input name="per_user_limit" value="<?= e((string) ($edit['per_user_limit'] ?? 1)) ?>"></div>
    <div class="field"><label>Starts</label><input name="starts_at" value="<?= e((string) ($edit['starts_at'] ?? '')) ?>" placeholder="YYYY-MM-DD HH:MM:SS"></div>
    <div class="field"><label>Expires</label><input name="expires_at" value="<?= e((string) ($edit['expires_at'] ?? '')) ?>"></div>
    <label class="check"><input type="checkbox" name="is_active" value="1" <?= !isset($edit['is_active']) || (int) $edit['is_active'] === 1 ? 'checked' : '' ?>> Active</label>
    <button class="btn btn-primary" type="submit">Save promotion</button>
</form>
