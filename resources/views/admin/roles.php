<?php foreach ($roles as $role): ?>
<form class="card" style="margin-bottom:12px" method="post" action="<?= e(url('/admin/roles')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e((string) $role['id']) ?>">
    <h2><?= e($role['name']) ?></h2>
    <p class="small muted"><?= e($role['slug']) ?> <?= (int) $role['is_system'] ? '· system' : '' ?></p>
    <?php if (hasPermission('roles.manage') && $role['slug'] !== 'super_admin'): ?>
        <div class="field"><label>Name</label><input name="name" value="<?= e($role['name']) ?>"></div>
        <div class="field"><label>Description</label><input name="description" value="<?= e((string) $role['description']) ?>"></div>
    <?php else: ?>
        <input type="hidden" name="name" value="<?= e($role['name']) ?>">
    <?php endif; ?>
    <div class="choice-row">
        <?php foreach ($permissions as $permission): ?>
            <label class="check"><input type="checkbox" name="permissions[]" value="<?= e((string) $permission['id']) ?>" <?= in_array((int) $permission['id'], $role['permission_ids'], true) ? 'checked' : '' ?> <?= $role['slug'] === 'super_admin' ? 'disabled' : '' ?>> <?= e($permission['group_name'] . ' · ' . $permission['name']) ?></label>
        <?php endforeach; ?>
    </div>
    <?php if (hasPermission('roles.manage')): ?><button class="btn btn-primary" type="submit">Save role</button><?php endif; ?>
</form>
<?php if (hasPermission('roles.manage') && !(int) $role['is_system']): ?>
<form method="post" action="<?= e(url('/admin/roles/' . $role['id'] . '/delete')) ?>" data-confirm="Delete this role?"><?= csrf_field() ?><button class="btn btn-danger" type="submit">Delete role</button></form>
<?php endif; ?>
<?php endforeach; ?>
<?php if (hasPermission('roles.manage')): ?>
<form class="card" method="post" action="<?= e(url('/admin/roles')) ?>"><?= csrf_field() ?>
    <h2>New role</h2>
    <div class="field"><label>Name</label><input name="name" required></div>
    <div class="field"><label>Description</label><input name="description"></div>
    <button class="btn btn-dark" type="submit">Create role</button>
</form>
<?php endif; ?>
