<section class="section-head">
    <div>
        <p class="kicker"><?= e($headingKicker ?? 'The menu') ?></p>
        <h1><?= e($heading ?? 'Order something good') ?></h1>
    </div>
</section>
<form class="filters" method="get" action="<?= e(url($formAction ?? '/menu')) ?>">
    <div class="field">
        <label for="q">Search</label>
        <input id="q" name="q" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="Burger, mango, wings">
    </div>
    <div class="row">
        <div class="field">
            <label for="category">Category</label>
            <select id="category" name="category">
                <option value="">All foods</option>
                <?php foreach ($categories as $category): ?>
                    <option value="<?= e($category['slug']) ?>" <?= ($filters['category'] ?? '') === $category['slug'] ? 'selected' : '' ?>><?= e($category['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="sort">Sort</label>
            <select id="sort" name="sort">
                <?php foreach (['popular' => 'Popularity', 'rating' => 'Rating', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low', 'newest' => 'Newest'] as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= ($filters['sort'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="row">
        <div class="field"><label for="min">Min price</label><input id="min" name="min" inputmode="decimal" value="<?= e((string) ($filters['min'] ?? '')) ?>"></div>
        <div class="field"><label for="max">Max price</label><input id="max" name="max" inputmode="decimal" value="<?= e((string) ($filters['max'] ?? '')) ?>"></div>
    </div>
    <div class="row">
        <div class="field">
            <label for="rating">Rating</label>
            <select id="rating" name="rating">
                <option value="">Any</option>
                <?php foreach ([4, 3] as $score): ?>
                    <option value="<?= e((string) $score) ?>" <?= (string) ($filters['rating'] ?? '') === (string) $score ? 'selected' : '' ?>><?= e((string) $score) ?>+ stars</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="available">Availability</label>
            <select id="available" name="available">
                <option value="">Show all</option>
                <option value="1" <?= !empty($filters['available']) ? 'selected' : '' ?>>Available now</option>
            </select>
        </div>
    </div>
    <button class="btn btn-primary" type="submit">Apply</button>
</form>
<p class="small muted" style="margin-bottom:12px"><?= e((string) $result['total']) ?> dishes</p>
<?php if (!$result['products']): ?>
    <div class="card empty"><i class="fa-solid fa-plate-wheat"></i><h2>Nothing matches</h2><p class="muted">Try another category or clear the search.</p></div>
<?php else: ?>
    <div class="product-grid">
        <?php foreach ($result['products'] as $product): \App\Core\View::partial('components/product-card', ['product' => $product]); endforeach; ?>
    </div>
    <?php \App\Core\View::partial('components/pagination', ['page' => $result['page'], 'pages' => $result['pages']]); ?>
<?php endif; ?>
