<form class="filters" method="get">
    <div class="field"><label>Range</label><select name="preset"><?php foreach (['today' => 'Today', 'week' => 'This week', 'month' => 'This month', 'year' => 'This year', 'custom' => 'Custom'] as $key => $label): ?><option value="<?= e($key) ?>" <?= $preset === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>From</label><input type="date" name="from" value="<?= e($from) ?>"></div>
    <div class="field"><label>To</label><input type="date" name="to" value="<?= e($to) ?>"></div>
    <button class="btn btn-primary" type="submit">Run</button>
</form>
<div class="stat-grid">
    <article class="stat"><span class="small muted">Orders</span><b><?= e((string) ($report['summary']['orders'] ?? 0)) ?></b></article>
    <article class="stat"><span class="small muted">Revenue</span><b><?= e(money($report['summary']['revenue'] ?? 0)) ?></b></article>
    <article class="stat"><span class="small muted">Discounts</span><b><?= e(money($report['summary']['discounts'] ?? 0)) ?></b></article>
    <article class="stat"><span class="small muted">Avg fulfilment mins</span><b><?= e(number_format((float) ($report['fulfilment']['avg_minutes'] ?? 0), 0)) ?></b></article>
</div>
<p class="actions" style="margin-top:12px">
    <a class="btn btn-dark" href="<?= e(url('/admin/reports/export?type=sales&preset=' . urlencode($preset) . '&from=' . urlencode($from) . '&to=' . urlencode($to))) ?>">Export sales</a>
    <a class="btn btn-dark" href="<?= e(url('/admin/reports/export?type=products&preset=' . urlencode($preset))) ?>">Export products</a>
    <a class="btn btn-dark" href="<?= e(url('/admin/reports/export?type=customers&preset=' . urlencode($preset))) ?>">Export customers</a>
</p>
<h2 style="margin-top:16px">Products</h2>
<div class="table-wrap"><table><thead><tr><th>Dish</th><th>Qty</th><th>Revenue</th></tr></thead><tbody>
<?php foreach ($report['products'] as $row): ?><tr><td><?= e($row['product_name']) ?></td><td><?= e((string) $row['qty']) ?></td><td><?= e(money($row['revenue'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div>
