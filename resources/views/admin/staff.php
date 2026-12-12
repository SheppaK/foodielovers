<div class="table-wrap"><table><thead><tr><th>Name</th><th>Roles</th><th>Status</th><th></th></tr></thead><tbody>
<?php foreach ($staff as $person): ?>
<tr>
    <td><?= e($person['first_name'] . ' ' . $person['last_name']) ?><br><span class="small muted"><?= e($person['email']) ?></span></td>
    <td><?= e($person['role_names']) ?></td>
    <td><?= e($person['status']) ?></td>
    <td>
        <?php if (hasPermission('users.update')): ?>
        <form method="post" action="<?= e(url('/admin/staff/' . $person['id'] . '/roles')) ?>"><?= csrf_field() ?>
            <?php foreach ($roles as $role): if ($role['slug'] === 'super_admin' && !\App\Core\Auth::hasRole('super_admin')) continue; ?>
                <label class="check"><input type="checkbox" name="roles[]" value="<?= e((string) $role['id']) ?>"> <?= e($role['name']) ?></label>
            <?php endforeach; ?>
            <button class="btn btn-dark" type="submit">Save roles</button>
        </form>
        <?php endif; ?>
        <?php if (hasPermission('users.suspend')): ?>
        <form method="post" action="<?= e(url('/admin/customers/' . $person['id'] . '/status')) ?>"><?= csrf_field() ?>
            <input type="hidden" name="status" value="<?= $person['status'] === 'active' ? 'suspended' : 'active' ?>">
            <button class="btn btn-ghost" type="submit"><?= $person['status'] === 'active' ? 'Suspend' : 'Reactivate' ?></button>
        </form>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if (hasPermission('users.create')): ?>
<form class="card" style="margin-top:16px" method="post" action="<?= e(url('/admin/staff')) ?>">
    <?= csrf_field() ?>
    <h2>New staff account</h2>
    <div class="field"><label>First name</label><input name="first_name" required></div>
    <div class="field"><label>Last name</label><input name="last_name" required></div>
    <div class="field"><label>Email</label><input type="email" name="email" required></div>
    <div class="field"><label>Phone</label><input name="phone" required></div>
    <div class="field"><label>Temporary password</label><input type="password" name="password" required></div>
    <?php foreach ($roles as $role): if ($role['slug'] === 'customer') continue; if ($role['slug'] === 'super_admin' && !\App\Core\Auth::hasRole('super_admin')) continue; ?>
        <label class="check"><input type="checkbox" name="roles[]" value="<?= e((string) $role['id']) ?>"> <?= e($role['name']) ?></label>
    <?php endforeach; ?>
    <button class="btn btn-primary" type="submit">Create staff</button>
</form>
<?php endif; ?>
