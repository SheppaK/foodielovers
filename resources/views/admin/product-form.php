<form class="card" method="post" action="<?= e(url($product ? '/admin/products/' . $product['id'] : '/admin/products')) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="field"><label>Name</label><input name="name" required value="<?= e((string) old('name', $product['name'] ?? '')) ?>"></div>
    <div class="field"><label>Slug</label><input name="slug" value="<?= e((string) old('slug', $product['slug'] ?? '')) ?>" placeholder="Leave blank to generate"></div>
    <div class="field"><label>Category</label><select name="category_id"><?php foreach ($categories as $category): ?><option value="<?= e((string) $category['id']) ?>" <?= (int) old('category_id', $product['category_id'] ?? 0) === (int) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label>Short description</label><input name="short_description" required value="<?= e((string) old('short_description', $product['short_description'] ?? '')) ?>"></div>
    <div class="field"><label>Description</label><textarea name="description" required><?= e((string) old('description', $product['description'] ?? '')) ?></textarea></div>
    <div class="field"><label>Price</label><input name="price" required value="<?= e((string) old('price', $product['price'] ?? '')) ?>"></div>
    <div class="field"><label>Compare price</label><input name="compare_price" value="<?= e((string) old('compare_price', $product['compare_price'] ?? '')) ?>"></div>
    <div class="field"><label>Prep minutes</label><input name="prep_time_minutes" value="<?= e((string) old('prep_time_minutes', $product['prep_time_minutes'] ?? 15)) ?>"></div>
    <div class="field"><label>Spice 0-3</label><input name="spice_level" value="<?= e((string) old('spice_level', $product['spice_level'] ?? 0)) ?>"></div>
    <div class="field"><label>Stock (blank = made to order)</label><input name="stock_qty" value="<?= e((string) old('stock_qty', $product['stock_qty'] ?? '')) ?>"></div>
    <div class="field"><label>Photo</label><input type="file" name="image" accept="image/jpeg,image/png,image/webp"></div>
    <?php foreach (['is_available' => 'Available', 'is_featured' => 'Featured', 'is_popular' => 'Popular', 'is_best_seller' => 'Best seller', 'is_new' => 'New'] as $field => $label): ?>
        <label class="check"><input type="checkbox" name="<?= e($field) ?>" value="1" <?= (int) ($product[$field] ?? ($field === 'is_available' ? 1 : 0)) === 1 ? 'checked' : '' ?>> <?= e($label) ?></label>
    <?php endforeach; ?>
    <div class="field"><label>Options</label><textarea name="options_text" rows="12"><?= e($optionsText) ?></textarea></div>
    <p class="small muted">One block per option. First line is Name|select|1 or Name|toggle|0. Following lines are Choice|price|default. Separate blocks with a line that contains only ---.</p>
    <button class="btn btn-primary" type="submit">Save product</button>
</form>
