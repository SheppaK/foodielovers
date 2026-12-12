<div class="section-head">
    <form method="get"><input name="q" value="<?= e($q) ?>" placeholder="Search dishes" aria-label="Search products"></form>
    <?php if (hasPermission('products.create')): ?><a class="btn btn-primary" href="<?= e(url('/admin/products/create')) ?>">Add product</a><?php endif; ?>
</div>
<div class="table-wrap"><table>
    <thead><tr><th>Dish</th><th>Price</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($products as $product): ?>
        <tr>
            <td><?= e($product['name']) ?><br><span class="small muted"><?= e($product['category_name']) ?></span></td>
            <td><?= e(money($product['price'])) ?></td>
            <td><?= (int) $product['is_available'] === 1 ? 'Available' : 'Hidden' ?></td>
            <td class="actions">
                <?php if (hasPermission('products.update')): ?><a class="btn btn-dark" href="<?= e(url('/admin/products/' . $product['id'] . '/edit')) ?>">Edit</a><?php endif; ?>
                <?php if (hasPermission('availability.manage') || hasPermission('products.update')): ?>
                    <form method="post" action="<?= e(url('/admin/products/' . $product['id'] . '/toggle')) ?>"><?= csrf_field() ?><button class="btn btn-ghost" type="submit">Toggle</button></form>
                <?php endif; ?>
                <?php if (hasPermission('products.delete')): ?>
                    <form method="post" action="<?= e(url('/admin/products/' . $product['id'] . '/delete')) ?>" data-confirm="Archive this product?"><?= csrf_field() ?><button class="btn btn-danger" type="submit">Archive</button></form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
