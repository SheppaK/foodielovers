<?php if ($overview): ?>
<div class="stat-grid">
    <article class="stat"><span class="small muted">Gross sales</span><b><?= e(money($overview['revenue'])) ?></b></article>
    <article class="stat"><span class="small muted">Paid revenue</span><b><?= e(money($overview['paid'])) ?></b></article>
    <article class="stat"><span class="small muted">Orders</span><b><?= e((string) $overview['orders']) ?></b></article>
    <article class="stat"><span class="small muted">Pending</span><b><?= e((string) $overview['pending']) ?></b></article>
    <article class="stat"><span class="small muted">Delivered</span><b><?= e((string) $overview['completed']) ?></b></article>
    <article class="stat"><span class="small muted">Customers</span><b><?= e((string) $overview['customers']) ?></b></article>
    <article class="stat"><span class="small muted">Products</span><b><?= e((string) $overview['products']) ?></b></article>
</div>
<div class="split" style="margin-top:16px">
    <article class="card chart-card">
        <h2>Revenue, last 14 days</h2>
        <canvas data-chart="<?= json_attr($overview['series']) ?>" data-mode="revenue"></canvas>
    </article>
    <article class="card">
        <h2>Categories</h2>
        <div data-bars="<?= json_attr(array_map(static fn ($row) => ['name' => $row['name'], 'revenue' => (float) $row['revenue'], 'label' => money($row['revenue'])], $overview['categories'])) ?>"></div>
    </article>
</div>
<section class="section">
    <h2>Best sellers</h2>
    <div class="table-wrap"><table><thead><tr><th>Dish</th><th>Qty</th><th>Revenue</th></tr></thead><tbody>
        <?php foreach ($overview['best'] as $row): ?><tr><td><?= e($row['product_name']) ?></td><td><?= e((string) $row['qty']) ?></td><td><?= e(money($row['revenue'])) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php endif; ?>
<section class="section">
    <h2>Active orders</h2>
    <?php if (!$active): ?><div class="card empty"><p>No active orders.</p></div><?php endif; ?>
    <?php foreach ($active as $order): ?>
        <a class="card" style="display:block;margin-top:8px" href="<?= e(url('/admin/orders/' . $order['id'])) ?>"><?= e($order['order_number']) ?> · <?= e(status_label($order['status'])) ?> · <?= e(money($order['total'])) ?></a>
    <?php endforeach; ?>
</section>
