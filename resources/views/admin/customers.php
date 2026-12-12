<form method="get" class="filters"><div class="field"><label>Search</label><input name="q" value="<?= e($q) ?>"></div><button class="btn btn-primary" type="submit">Search</button></form>
<div class="table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Status</th></tr></thead><tbody>
<?php foreach ($customers as $customer): ?>
<tr><td><a href="<?= e(url('/admin/customers/' . $customer['id'])) ?>"><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></a></td><td><?= e($customer['email']) ?></td><td><?= e($customer['status']) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
