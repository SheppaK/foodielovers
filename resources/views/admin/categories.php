<div class="split">
    <div class="table-wrap"><table><thead><tr><th>Name</th><th>Order</th><th>Active</th><th></th></tr></thead><tbody>
        <?php foreach ($categories as $category): ?>
            <tr>
                <td><?= e($category['name']) ?></td>
                <td><?= e((string) $category['sort_order']) ?></td>
                <td><?= (int) $category['is_active'] ? 'Yes' : 'No' ?></td>
                <td class="actions">
                    <a class="btn btn-dark" href="<?= e(url('/admin/categories?edit=' . $category['id'])) ?>">Edit</a>
                    <form method="post" action="<?= e(url('/admin/categories/' . $category['id'] . '/delete')) ?>" data-confirm="Delete this category?"><?= csrf_field() ?><button class="btn btn-danger" type="submit">Delete</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody></table></div>
    <form class="card" method="post" action="<?= e(url('/admin/categories')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string) ($edit['id'] ?? '')) ?>">
        <h2><?= $edit ? 'Edit category' : 'New category' ?></h2>
        <div class="field"><label>Name</label><input name="name" required value="<?= e($edit['name'] ?? '') ?>"></div>
        <div class="field"><label>Description</label><input name="description" value="<?= e($edit['description'] ?? '') ?>"></div>
        <div class="field"><label>Icon class</label><input name="icon" value="<?= e($edit['icon'] ?? 'fa-solid fa-utensils') ?>"></div>
        <div class="field"><label>Sort order</label><input name="sort_order" value="<?= e((string) ($edit['sort_order'] ?? 0)) ?>"></div>
        <div class="field"><label>Image</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
        <label class="check"><input type="checkbox" name="is_active" value="1" <?= !isset($edit['is_active']) || (int) $edit['is_active'] === 1 ? 'checked' : '' ?>> Active</label>
        <button class="btn btn-primary" type="submit">Save</button>
    </form>
</div>
